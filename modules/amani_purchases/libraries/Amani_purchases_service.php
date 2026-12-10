<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Amani_purchases_service
{
    private $db;
    private $prefix;
    private $actor;
    private $currency;
    private $stockActive;

    public function __construct($params)
    {
        $this->stockActive=$params['stock_active']??true;
        $this->db=$params['db']; $this->prefix=$params['prefix'];
        $this->actor=self::id($params['staff_id']);
        $this->currency=self::text($params['currency'],10,true);
        if (!preg_match('/^[A-Za-z0-9_]*$/D',$this->prefix)) { throw new InvalidArgumentException('invalid_input'); }
    }

    private function table($name) { return '`'.$this->prefix.'amani_purchases_'.$name.'`'; }
    private function now() { return date('Y-m-d H:i:s'); }
    private function query($sql,$args=[])
    {
        $result=$this->db->query($sql,$args);
        if ($result===false) { throw new RuntimeException('database_error'); }
        return $result;
    }
    private function transaction($fn)
    {
        $debug=$this->db->db_debug; $this->db->db_debug=false;
        try {
            if (!$this->db->trans_begin()) { throw new RuntimeException('database_error'); }
            $result=$fn();
            if (!$this->db->trans_status() || !$this->db->trans_commit()) { throw new RuntimeException('database_error'); }
            return $result;
        } catch(Throwable $e) { $this->db->trans_rollback(); throw $e; }
        finally { $this->db->db_debug=$debug; }
    }
    public static function id($value)
    {
        if (!is_scalar($value) || !preg_match('/^[1-9][0-9]{0,9}$/D',(string)$value) || (float)$value>2147483647) { throw new DomainException('invalid_input'); }
        return (int)$value;
    }
    private static function text($value,$max,$required=false)
    {
        if (!is_scalar($value)) { throw new DomainException('invalid_input'); }
        $value=trim((string)$value);
        if (strlen($value)>$max || ($required && $value==='')) { throw new DomainException('invalid_input'); }
        return $value;
    }
    public static function number($value,$zero=true,$decimals=4)
    {
        if (!is_scalar($value) || is_bool($value)) { throw new DomainException('invalid_number'); }
        $value=str_replace(',','.',trim((string)$value));
        $pattern='/^\d{1,9}'.($decimals>0?'(?:\.\d{1,'.$decimals.'})?':'').'$/D';
        if (!preg_match($pattern,$value) || (float)$value>100000000 || (!$zero && (float)$value<=0)) { throw new DomainException('invalid_number'); }
        return round((float)$value,$decimals);
    }
    private function date($value,$future=true)
    {
        $value=self::text($value,10,true); $date=DateTime::createFromFormat('!Y-m-d',$value);
        if (!$date || $date->format('Y-m-d')!==$value || (!$future && $value>date('Y-m-d'))) { throw new DomainException('invalid_date'); }
        return $value;
    }
    private function key($key)
    {
        if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D',$key)) { throw new DomainException('invalid_input'); }
        return $key;
    }
    private function sameCurrency($doc)
    {
        if ($doc['currency']!==$this->currency) { throw new DomainException('currency_changed'); }
    }
    private function audit($entity,$id,$action,$detail='')
    {
        $this->query('INSERT INTO '.$this->table('audit').' (entity,entity_id,action,detail,staff_id,created_at) VALUES (?,?,?,?,?,?)',[$entity,$id,$action,$detail,$this->actor,$this->now()]);
    }
    private function staff($id)
    {
        $staff=$this->query('SELECT staffid,firstname,lastname FROM `'.$this->prefix.'staff` WHERE staffid=? AND active=1',[$id])->row_array();
        if (!$staff) { throw new DomainException('invalid_approver'); }
        return $staff;
    }
    public function staffList() { return $this->query('SELECT staffid,firstname,lastname FROM `'.$this->prefix.'staff` WHERE active=1 ORDER BY firstname,lastname')->result_array(); }
    public function items() { return $this->query('SELECT id,description,unit FROM `'.$this->prefix.'items` ORDER BY description')->result_array(); }
    public function suppliers() { return $this->query('SELECT * FROM '.$this->table('suppliers').' ORDER BY name')->result_array(); }
    public function policies() { return $this->query('SELECT * FROM '.$this->table('policies').' WHERE currency=? ORDER BY kind,min_total',[$this->currency])->result_array(); }

    public function saveSupplier($data,$id=0)
    {
        $code=strtoupper(self::text($data['code']??'',30,true));
        if (!preg_match('/^[A-Z0-9_-]+$/D',$code)) { throw new DomainException('invalid_input'); }
        $fields=[$code,self::text($data['name']??'',191,true),self::text($data['contact']??'',191),self::text($data['email']??'',191),self::text($data['phone']??'',50),self::text($data['tax_number']??'',100),self::text($data['address']??'',4000)];
        if ($fields[3]!=='' && !filter_var($fields[3],FILTER_VALIDATE_EMAIL)) { throw new DomainException('invalid_email'); }
        $days=self::number($data['payment_days']??'30',true,0);
        if ($days>365) { throw new DomainException('invalid_input'); }
        $fields[]=$days; $fields[]=empty($data['active'])?0:1;
        return $this->transaction(function() use($fields,$id) {
            if ($id) {
                $id=self::id($id);
                if (!$this->query('SELECT id FROM '.$this->table('suppliers').' WHERE id=? FOR UPDATE',[$id])->row_array()) { throw new DomainException('not_found'); }
                $this->query('UPDATE '.$this->table('suppliers').' SET code=?,name=?,contact=?,email=?,phone=?,tax_number=?,address=?,payment_days=?,active=?,updated_at=? WHERE id=?',array_merge($fields,[$this->now(),$id]));
            } else {
                $this->query('INSERT INTO '.$this->table('suppliers').' (code,name,contact,email,phone,tax_number,address,payment_days,active,created_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',array_merge($fields,[$this->actor,$this->now(),$this->now()]));
                $id=$this->db->insert_id();
            }
            $this->audit('supplier',$id,'save',json_encode($fields,JSON_UNESCAPED_UNICODE));
            return $id;
        });
    }

    public function savePolicy($data)
    {
        $kind=$data['kind']??'';
        if (!in_array($kind,['request','order'],true)) { throw new DomainException('invalid_input'); }
        $minimum=self::number($data['min_total']??'',true,2);
        $ids=$data['approvers']??[];
        if (!is_array($ids)) { throw new DomainException('invalid_approver'); }
        $ids=array_values(array_filter($ids,static function($id){return $id!=='';}));
        $ids=array_map([self::class,'id'],$ids);
        if (count($ids)<1 || count($ids)>5 || count(array_unique($ids))!==count($ids)) { throw new DomainException('invalid_approver'); }
        foreach($ids as $id) { $this->staff($id); }
        return $this->transaction(function() use($kind,$minimum,$ids) {
            $this->query('INSERT INTO '.$this->table('policies').' (kind,min_total,approvers,currency) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE approvers=VALUES(approvers)',[$kind,$minimum,json_encode($ids),$this->currency]);
            $this->audit('policy',0,'save',json_encode([$kind,$minimum,$ids,$this->currency]));
        });
    }

    private function lineData($lines)
    {
        if (!is_array($lines) || count($lines)<1 || count($lines)>100) { throw new DomainException('invalid_lines'); }
        $result=[]; $seen=[];
        foreach($lines as $line) {
            if (!is_array($line)) { throw new DomainException('invalid_lines'); }
            $item=self::id($line['item_id']??0);
            if (isset($seen[$item])) { throw new DomainException('invalid_lines'); }
            $seen[$item]=true;
            $product=$this->query('SELECT description,unit FROM `'.$this->prefix.'items` WHERE id=?',[$item])->row_array();
            if (!$product) { throw new DomainException('invalid_item'); }
            $qty=self::number($line['quantity']??'',false); $price=self::number($line['unit_price']??''); $rate=self::number($line['tax_rate']??0);
            if ($rate>100) { throw new DomainException('invalid_number'); }
            $net=round($qty*$price,2); $tax=round($net*$rate/100,2);
            if ($net+$tax>100000000) { throw new DomainException('invalid_number'); }
            $result[]=['item_id'=>$item,'item_name'=>$product['description'],'unit'=>$product['unit']??'','quantity'=>$qty,'unit_price'=>$price,'tax_rate'=>$rate,'net'=>$net,'tax'=>$tax,'total'=>round($net+$tax,2)];
        }
        return $result;
    }

    public function createDocument($data)
    {
        $kind=$data['kind']??'';
        if (!in_array($kind,['request','order'],true)) { throw new DomainException('invalid_input'); }
        $key=$this->key($data['request_key']??'');
        $title=self::text($data['title']??'',191,true); $department=self::text($data['department']??'',100,true);
        $needed=$this->date($data['needed_by']??''); $notes=self::text($data['notes']??'',4000,true);
        return $this->transaction(function() use($data,$kind,$key,$title,$department,$needed,$notes) {
            $existing=$this->query('SELECT id,created_by FROM '.$this->table('documents').' WHERE request_key=?',[$key])->row_array();
            if ($existing) {
                if ((int)$existing['created_by']!==$this->actor) { throw new DomainException('not_owner'); }
                return $existing['id'];
            }
            $source=null; $supplier=null; $snapshot=null;
            $lines=$this->lineData($data['lines']??[]);
            if ($kind==='order') {
                $source=self::id($data['source_id']??0);
                $request=$this->lockedDocument($source);
                if ($request['kind']!=='request' || $request['status']!=='approved') { throw new DomainException('request_not_approved'); }
                $this->sameCurrency($request);
                if ($this->query('SELECT id FROM '.$this->table('documents')." WHERE source_id=? AND status<>'cancelled'",[$source])->row_array()) { throw new DomainException('already_ordered'); }
                $original=$this->query('SELECT item_id,quantity FROM '.$this->table('lines').' WHERE document_id=?',[$source])->result_array();
                $map=array_column($original,'quantity','item_id');
                if (count($map)!==count($lines)) { throw new DomainException('request_mismatch'); }
                foreach($lines as $line) {
                    if (!isset($map[$line['item_id']]) || abs((float)$map[$line['item_id']]-$line['quantity'])>0.00001) { throw new DomainException('request_mismatch'); }
                }
                $supplier=self::id($data['supplier_id']??0);
                $row=$this->query('SELECT * FROM '.$this->table('suppliers').' WHERE id=? AND active=1 FOR UPDATE',[$supplier])->row_array();
                if (!$row) { throw new DomainException('invalid_supplier'); }
                $snapshot=json_encode($row,JSON_UNESCAPED_UNICODE);
            }
            $net=round(array_sum(array_column($lines,'net')),2); $tax=round(array_sum(array_column($lines,'tax')),2); $total=round($net+$tax,2);
            if ($total>100000000) { throw new DomainException('invalid_number'); }
            $this->query('INSERT INTO '.$this->table('documents').' (kind,request_key,source_id,supplier_id,supplier_snapshot,title,department,needed_by,notes,currency,net,tax,total,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[$kind,$key,$source,$supplier,$snapshot,$title,$department,$needed,$notes,$this->currency,$net,$tax,$total,$this->actor,$this->now()]);
            $id=$this->db->insert_id();
            foreach($lines as $line) {
                $this->query('INSERT INTO '.$this->table('lines').' (document_id,item_id,item_name,unit,quantity,unit_price,tax_rate,net,tax,total) VALUES (?,?,?,?,?,?,?,?,?,?)',array_merge([$id],array_values($line)));
            }
            $this->audit('document',$id,'create',$kind);
            return $id;
        });
    }

    private function lockedDocument($id)
    {
        $doc=$this->query('SELECT * FROM '.$this->table('documents').' WHERE id=? FOR UPDATE',[self::id($id)])->row_array();
        if (!$doc) { throw new DomainException('not_found'); }
        return $doc;
    }

    public function submit($id)
    {
        return $this->transaction(function() use($id) {
            $doc=$this->lockedDocument($id); $this->sameCurrency($doc);
            if ((int)$doc['created_by']!==$this->actor) { throw new DomainException('not_owner'); }
            if ($doc['status']!=='draft') { throw new DomainException('invalid_status'); }
            if ($doc['kind']==='order' && !$this->query('SELECT id FROM '.$this->table('suppliers').' WHERE id=? AND active=1',[$doc['supplier_id']])->row_array()) { throw new DomainException('invalid_supplier'); }
            $policy=$this->query('SELECT * FROM '.$this->table('policies').' WHERE kind=? AND currency=? AND min_total<=? ORDER BY min_total DESC LIMIT 1',[$doc['kind'],$doc['currency'],$doc['total']])->row_array();
            if (!$policy) { throw new DomainException('no_policy'); }
            $ids=json_decode($policy['approvers'],true);
            if (in_array($this->actor,$ids,true)) { throw new DomainException('self_approval'); }
            foreach($ids as $step=>$staffId) {
                $staff=$this->staff($staffId);
                $this->query('INSERT INTO '.$this->table('approvals').' (document_id,step,staff_id,staff_name) VALUES (?,?,?,?)',[$id,$step+1,$staffId,trim($staff['firstname'].' '.$staff['lastname'])]);
            }
            $this->query('UPDATE '.$this->table('documents')." SET status='pending',submitted_at=? WHERE id=?",[$this->now(),$id]);
            $this->audit('document',$id,'submit',json_encode(['policy'=>$policy['id'],'approvers'=>$ids,'total'=>$doc['total']]));
        });
    }

    public function decide($id,$decision,$comment)
    {
        if (!in_array($decision,['approved','rejected'],true)) { throw new DomainException('invalid_input'); }
        $comment=self::text($comment,2000,$decision==='rejected');
        return $this->transaction(function() use($id,$decision,$comment) {
            $doc=$this->lockedDocument($id); $this->sameCurrency($doc);
            if ($doc['status']!=='pending') { throw new DomainException('invalid_status'); }
            if ((int)$doc['created_by']===$this->actor) { throw new DomainException('self_approval'); }
            $step=$this->query('SELECT * FROM '.$this->table('approvals')." WHERE document_id=? AND status='waiting' ORDER BY step LIMIT 1 FOR UPDATE",[$id])->row_array();
            if (!$step || (int)$step['staff_id']!==$this->actor) { throw new DomainException('not_current_approver'); }
            $this->staff($this->actor);
            $this->query('UPDATE '.$this->table('approvals').' SET status=?,comment=?,decided_at=? WHERE id=?',[$decision,$comment,$this->now(),$step['id']]);
            $remaining=$this->query('SELECT id FROM '.$this->table('approvals')." WHERE document_id=? AND status='waiting' LIMIT 1",[$id])->row_array();
            if ($decision==='rejected' || !$remaining) {
                $this->query('UPDATE '.$this->table('documents').' SET status=?,approved_at=? WHERE id=?',[$decision,$decision==='approved'?$this->now():null,$id]);
            }
            $this->audit('document',$id,$decision,$comment);
        });
    }

    public function cancel($id,$reason)
    {
        $reason=self::text($reason,2000,true);
        return $this->transaction(function() use($id,$reason) {
            $doc=$this->lockedDocument($id);
            if ((int)$doc['created_by']!==$this->actor) { throw new DomainException('not_owner'); }
            if (!in_array($doc['status'],['draft','rejected'],true)) { throw new DomainException('invalid_status'); }
            $this->query('UPDATE '.$this->table('documents')." SET status='cancelled' WHERE id=?",[$id]);
            $this->audit('document',$id,'cancel',$reason);
        });
    }

    public function revise($id,$data)
    {
        // Revision is explicit: immutable prior decisions are retained in audit, the circuit restarts.
        $notes=self::text($data['notes']??'',4000,true); $needed=$this->date($data['needed_by']??'');
        return $this->transaction(function() use($id,$data,$notes,$needed) {
            $doc=$this->lockedDocument($id); $this->sameCurrency($doc);
            if ((int)$doc['created_by']!==$this->actor) { throw new DomainException('not_owner'); }
            if (!in_array($doc['status'],['draft','rejected'],true)) { throw new DomainException('invalid_status'); }
            $lines=$this->lineData($data['lines']??[]);
            if ($doc['kind']==='order') {
                $sourceLines=$this->query('SELECT item_id,quantity FROM '.$this->table('lines').' WHERE document_id=?',[$doc['source_id']])->result_array();
                $map=array_column($sourceLines,'quantity','item_id');
                if (count($map)!==count($lines)) { throw new DomainException('request_mismatch'); }
                foreach($lines as $l) { if (!isset($map[$l['item_id']]) || abs((float)$map[$l['item_id']]-$l['quantity'])>0.00001) { throw new DomainException('request_mismatch'); } }
            }
            $net=round(array_sum(array_column($lines,'net')),2);$tax=round(array_sum(array_column($lines,'tax')),2);
            if ($net+$tax>100000000) { throw new DomainException('invalid_number'); }
            $old=$this->document($id);
            $this->audit('document',$id,'revision_before',json_encode($old,JSON_UNESCAPED_UNICODE));
            $this->query('DELETE FROM '.$this->table('approvals').' WHERE document_id=?',[$id]);
            $this->query('DELETE FROM '.$this->table('lines').' WHERE document_id=?',[$id]);
            foreach($lines as $l) { $this->query('INSERT INTO '.$this->table('lines').' (document_id,item_id,item_name,unit,quantity,unit_price,tax_rate,net,tax,total) VALUES (?,?,?,?,?,?,?,?,?,?)',array_merge([$id],array_values($l))); }
            $this->query('UPDATE '.$this->table('documents')." SET status='draft',notes=?,needed_by=?,net=?,tax=?,total=?,submitted_at=NULL,approved_at=NULL WHERE id=?",[$notes,$needed,$net,$tax,round($net+$tax,2),$id]);
            $this->audit('document',$id,'revise');
        });
    }

    public function document($id)
    {
        $doc=$this->query('SELECT * FROM '.$this->table('documents').' WHERE id=?',[self::id($id)])->row_array();
        if (!$doc) { throw new DomainException('not_found'); }
        $doc['lines']=$this->query('SELECT * FROM '.$this->table('lines').' WHERE document_id=? ORDER BY id',[$id])->result_array();
        $doc['approvals']=$this->query('SELECT * FROM '.$this->table('approvals').' WHERE document_id=? ORDER BY step',[$id])->result_array();
        $doc['receipts']=$this->query('SELECT * FROM '.$this->table('receipts').' WHERE order_id=? ORDER BY id DESC',[$id])->result_array();
        $doc['invoices']=$this->query('SELECT * FROM '.$this->table('invoices').' WHERE order_id=? ORDER BY id DESC',[$id])->result_array();
        $doc['linked_order']=$this->query('SELECT id,status FROM '.$this->table('documents')." WHERE source_id=? AND status<>'cancelled' ORDER BY id DESC LIMIT 1",[$id])->row_array();
        return $doc;
    }

    public function documents($kind,$page=1,$mine=false)
    {
        if (!in_array($kind,['request','order'],true)) { throw new DomainException('invalid_input'); }
        $sql='SELECT d.* FROM '.$this->table('documents').' d WHERE d.kind=?';$args=[$kind];
        if ($mine) {
            $sql.=" AND d.status='pending' AND EXISTS (SELECT 1 FROM ".$this->table('approvals')." a WHERE a.document_id=d.id AND a.staff_id=? AND a.status='waiting' AND NOT EXISTS (SELECT 1 FROM ".$this->table('approvals')." prior WHERE prior.document_id=d.id AND prior.step<a.step AND prior.status='waiting'))";
            $args[]=$this->actor;
        }
        return $this->query($sql.' ORDER BY d.id DESC LIMIT 51 OFFSET '.((max(1,(int)$page)-1)*50),$args)->result_array();
    }

    public function stockReady()
    {
        if (!$this->stockActive) { return false; }
        $path=__DIR__.'/../../amani_stock/libraries/Amani_stock_service.php';
        if (!is_file($path) || !$this->db->table_exists($this->prefix.'amani_stock_documents')) { return false; }
        require_once $path;
        return defined('Amani_stock_service::EXTERNAL_TRANSACTION_API');
    }
    public function warehouses()
    {
        if (!$this->stockReady()) { return []; }
        return $this->query('SELECT id,name FROM `'.$this->prefix.'amani_stock_warehouses` WHERE active=1 ORDER BY name')->result_array();
    }

    public function receive($id,$data)
    {
        if (!$this->stockReady()) { throw new DomainException('stock_upgrade'); }
        $key=$this->key($data['request_key']??''); $warehouse=self::id($data['warehouse_id']??0);
        $date=$this->date($data['receipt_date']??'',false);$reference=self::text($data['reference']??'',150,true);$notes=self::text($data['notes']??'',4000,true);
        return $this->transaction(function() use($id,$data,$key,$warehouse,$date,$reference,$notes) {
            $doc=$this->lockedDocument($id);$this->sameCurrency($doc);
            $existing=$this->query('SELECT id,order_id FROM '.$this->table('receipts').' WHERE request_key=?',[$key])->row_array();
            if ($existing) { if ((int)$existing['order_id']!==(int)$id) { throw new DomainException('invalid_input'); } return $existing['id']; }
            if ($doc['kind']!=='order' || $doc['status']!=='approved') { throw new DomainException('order_not_approved'); }
            $selected=$this->selectedLines($id,$data['quantities']??[],'received_qty');
            $stockLines=[];
            foreach($selected as $line) { $stockLines[]=['item_id'=>$line['item_id'],'quantity'=>$line['selected_qty'],'unit_cost'=>$line['unit_price']]; }
            $stock=new Amani_stock_service(['db'=>$this->db,'prefix'=>$this->prefix,'staff_id'=>$this->actor,'transaction_owner'=>false]);
            $stockId=$stock->createDocument(['kind'=>'receipt','warehouse_id'=>$warehouse,'document_date'=>$date,'reference'=>'BC-'.sprintf('%06d',$id).' / '.$reference,'notes'=>$notes,'request_key'=>bin2hex(random_bytes(16)),'lines'=>$stockLines]);
            $stock->post($stockId);
            $this->query('INSERT INTO '.$this->table('receipts').' (order_id,request_key,stock_document_id,warehouse_id,receipt_date,reference,notes,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,?)',[$id,$key,$stockId,$warehouse,$date,$reference,$notes,$this->actor,$this->now()]);
            $receipt=$this->db->insert_id();
            foreach($selected as $line) {
                $this->query('INSERT INTO '.$this->table('receipt_lines').' (receipt_id,order_line_id,quantity) VALUES (?,?,?)',[$receipt,$line['id'],$line['selected_qty']]);
                $this->query('UPDATE '.$this->table('lines').' SET received_qty=received_qty+? WHERE id=?',[$line['selected_qty'],$line['id']]);
            }
            $this->audit('receipt',$receipt,'receive','stock_document='.$stockId);
            return $receipt;
        });
    }

    private function selectedLines($id,$quantities,$mode)
    {
        if (!is_array($quantities) || count($quantities)<1 || count($quantities)>100) { throw new DomainException('invalid_lines'); }
        $lines=$this->query('SELECT * FROM '.$this->table('lines').' WHERE document_id=? ORDER BY id FOR UPDATE',[$id])->result_array();
        $map=array_column($lines,null,'id');$selected=[];
        foreach($quantities as $lineId=>$value) {
            if ($value==='') { continue; }
            $lineId=self::id($lineId);$qty=self::number($value,false);
            if (!isset($map[$lineId])) { throw new DomainException('invalid_lines'); }
            $line=$map[$lineId];
            $available=$mode==='received_qty' ? round($line['quantity']-$line['received_qty'],4) : round($line['received_qty']-$line['billed_qty'],4);
            if ($qty>$available) { throw new DomainException($mode==='received_qty'?'over_receipt':'over_invoice'); }
            $line['selected_qty']=$qty;$selected[]=$line;
        }
        if (!$selected) { throw new DomainException('invalid_lines'); }
        return $selected;
    }

    public function addInvoice($id,$data)
    {
        $number=self::text($data['invoice_number']??'',100,true);$date=$this->date($data['invoice_date']??'',false);$due=$this->date($data['due_date']??'');
        if ($due<$date) { throw new DomainException('invalid_date'); }
        $notes=self::text($data['notes']??'',4000);
        $declared=self::number($data['total']??'',true,2);
        return $this->transaction(function() use($id,$data,$number,$date,$due,$notes,$declared) {
            $doc=$this->lockedDocument($id);$this->sameCurrency($doc);
            if ($doc['kind']!=='order' || $doc['status']!=='approved') { throw new DomainException('order_not_approved'); }
            if ($this->query('SELECT id FROM '.$this->table('invoices').' WHERE supplier_id=? AND invoice_number=?',[$doc['supplier_id'],$number])->row_array()) { throw new DomainException('duplicate_invoice'); }
            $lines=$this->selectedLines($id,$data['quantities']??[],'billed_qty');
            $net=0;$tax=0;
            foreach($lines as &$line) {
                // Cumulative rounding makes split invoices reconcile exactly with the approved order.
                $newNet=round(($line['billed_qty']+$line['selected_qty'])*$line['unit_price'],2);
                $oldNet=round($line['billed_qty']*$line['unit_price'],2);
                $line['invoice_net']=round($newNet-$oldNet,2);
                $line['invoice_tax']=round(round($newNet*$line['tax_rate']/100,2)-round($oldNet*$line['tax_rate']/100,2),2);
                $net+=$line['invoice_net'];$tax+=$line['invoice_tax'];
            } unset($line);
            $net=round($net,2);$tax=round($tax,2);$total=round($net+$tax,2);
            if (abs($declared-$total)>0.001) { throw new DomainException('invoice_mismatch'); }
            $this->query('INSERT INTO '.$this->table('invoices').' (order_id,supplier_id,invoice_number,invoice_date,due_date,currency,net,tax,total,notes,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',[$id,$doc['supplier_id'],$number,$date,$due,$doc['currency'],$net,$tax,$total,$notes,$this->actor,$this->now()]);
            $invoice=$this->db->insert_id();
            foreach($lines as $line) {
                $this->query('INSERT INTO '.$this->table('invoice_lines').' (invoice_id,order_line_id,quantity,unit_price,net,tax,total) VALUES (?,?,?,?,?,?,?)',[$invoice,$line['id'],$line['selected_qty'],$line['unit_price'],$line['invoice_net'],$line['invoice_tax'],round($line['invoice_net']+$line['invoice_tax'],2)]);
                $this->query('UPDATE '.$this->table('lines').' SET billed_qty=billed_qty+? WHERE id=?',[$line['selected_qty'],$line['id']]);
            }
            $this->audit('invoice',$invoice,'match','order='.$id);
            return $invoice;
        });
    }

    public function recordPayment($id,$data)
    {
        $key=$this->key($data['request_key']??'');$amount=self::number($data['amount']??'',false,2);
        $date=$this->date($data['payment_date']??'',false);$method=$data['method']??'';
        if (!in_array($method,['bank','cash','mobile','cheque'],true)) { throw new DomainException('invalid_input'); }
        $reference=self::text($data['reference']??'',191,true);$notes=self::text($data['notes']??'',4000);
        return $this->transaction(function() use($id,$key,$amount,$date,$method,$reference,$notes) {
            $invoice=$this->query('SELECT * FROM '.$this->table('invoices').' WHERE id=? FOR UPDATE',[self::id($id)])->row_array();
            if (!$invoice) { throw new DomainException('not_found'); }
            $this->sameCurrency($invoice);
            $existing=$this->query('SELECT id,invoice_id FROM '.$this->table('payments').' WHERE request_key=?',[$key])->row_array();
            if ($existing) { if ((int)$existing['invoice_id']!==(int)$id) { throw new DomainException('invalid_input'); } return $existing['id']; }
            if ($date<$invoice['invoice_date']) { throw new DomainException('invalid_date'); }
            if ($this->query('SELECT id FROM '.$this->table('payments').' WHERE invoice_id=? AND method=? AND reference=?',[$id,$method,$reference])->row_array()) { throw new DomainException('duplicate_payment'); }
            if ($amount>round($invoice['total']-$invoice['paid'],2)) { throw new DomainException('overpayment'); }
            $this->query('INSERT INTO '.$this->table('payments').' (invoice_id,request_key,amount,payment_date,method,reference,notes,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,?)',[$id,$key,$amount,$date,$method,$reference,$notes,$this->actor,$this->now()]);
            $payment=$this->db->insert_id();
            $this->query('UPDATE '.$this->table('invoices').' SET paid=paid+? WHERE id=?',[$amount,$id]);
            $this->audit('payment',$payment,'record','invoice='.$id);
            return $payment;
        });
    }

    public function invoice($id)
    {
        $invoice=$this->query('SELECT i.*,d.supplier_snapshot FROM '.$this->table('invoices').' i JOIN '.$this->table('documents').' d ON d.id=i.order_id WHERE i.id=?',[self::id($id)])->row_array();
        if (!$invoice) { throw new DomainException('not_found'); }
        $snapshot=json_decode($invoice['supplier_snapshot'],true);
        $invoice['supplier_name']=$snapshot['name'];
        $invoice['lines']=$this->query('SELECT il.*,l.item_name,l.unit FROM '.$this->table('invoice_lines').' il JOIN '.$this->table('lines').' l ON l.id=il.order_line_id WHERE invoice_id=?',[$id])->result_array();
        $invoice['payments']=$this->query('SELECT * FROM '.$this->table('payments').' WHERE invoice_id=? ORDER BY id',[$id])->result_array();
        return $invoice;
    }
    public function invoices($page=1)
    {
        return $this->query('SELECT i.*,s.name supplier_name FROM '.$this->table('invoices').' i JOIN '.$this->table('suppliers').' s ON s.id=i.supplier_id ORDER BY i.id DESC LIMIT 51 OFFSET '.((max(1,(int)$page)-1)*50))->result_array();
    }
    public function stats()
    {
        return ['pending'=>$this->query('SELECT COUNT(*) n FROM '.$this->table('documents')." WHERE status='pending'")->row_array()['n'],
            'open_orders'=>$this->query('SELECT COUNT(DISTINCT d.id) n FROM '.$this->table('documents')." d JOIN ".$this->table('lines')." l ON l.document_id=d.id WHERE d.kind='order' AND d.status='approved' AND l.received_qty<l.quantity")->row_array()['n'],
            'unpaid'=>$this->query('SELECT COALESCE(SUM(total-paid),0) n FROM '.$this->table('invoices').' WHERE currency=?',[$this->currency])->row_array()['n'],
            'overdue'=>$this->query('SELECT COUNT(*) n FROM '.$this->table('invoices').' WHERE due_date<? AND paid<total',[date('Y-m-d')])->row_array()['n']];
    }
    public function auditRows() { return $this->query('SELECT * FROM '.$this->table('audit').' ORDER BY id DESC LIMIT 200')->result_array(); }
}
