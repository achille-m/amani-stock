<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** Domain and persistence layer. SQL bindings work with CodeIgniter 3 and the integration-test adapter. */
class Amani_stock_service
{
    const EXTERNAL_TRANSACTION_API = 1;
    private $transactionOwner;
    private $db;
    private $prefix;
    private $actor;

    public function __construct($params)
    {
        $this->transactionOwner = $params['transaction_owner'] ?? true;
        $this->db = $params['db'];
        $this->prefix = $params['prefix'];
        $this->actor = (int) $params['staff_id'];
        if (!preg_match('/^[a-zA-Z0-9_]*$/D', $this->prefix) || $this->actor < 1) {
            throw new InvalidArgumentException('invalid_input');
        }
    }

    private function table($name) { return '`' . $this->prefix . 'amani_stock_' . $name . '`'; }
    private function now() { return date('Y-m-d H:i:s'); }
    private function query($sql, $args = [])
    {
        $result = $this->db->query($sql, $args);
        if ($result === false) { throw new RuntimeException('database_error'); }
        return $result;
    }

    private function transaction($callback)
    {
        // A coordinator on the same connection owns commit/rollback for linked business operations.
        if (!$this->transactionOwner) { return $callback(); }
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        if (!$this->db->trans_begin()) {
            $this->db->db_debug = $debug;
            throw new RuntimeException('database_error');
        }
        try {
            $result = $callback();
            if (!$this->db->trans_status() || !$this->db->trans_commit()) { throw new RuntimeException('database_error'); }
            return $result;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    public static function number($value, $allowZero = true)
    {
        if (!is_scalar($value) || is_bool($value)) { throw new InvalidArgumentException('invalid_number'); }
        $value = str_replace(',', '.', trim((string) $value));
        if (!preg_match('/^\d{1,9}(?:\.\d{1,4})?$/D', $value)) { throw new InvalidArgumentException('invalid_number'); }
        $number = (float) $value;
        if ($number > 100000000 || (!$allowZero && $number <= 0)) { throw new InvalidArgumentException('invalid_number'); }
        return round($number, 4);
    }

    private function text($value, $max, $required = false)
    {
        if (!is_scalar($value)) { throw new InvalidArgumentException('invalid_input'); }
        $value = trim((string) $value);
        if (strlen($value) > $max || ($required && $value === '')) { throw new InvalidArgumentException('invalid_input'); }
        return $value;
    }

    private function audit($entity, $id, $action, $detail = '')
    {
        $this->query('INSERT INTO ' . $this->table('audit') . ' (entity,entity_id,action,detail,staff_id,created_at) VALUES (?,?,?,?,?,?)', [$entity,$id,$action,$detail,$this->actor,$this->now()]);
    }

    public function warehouses()
    {
        return $this->query('SELECT * FROM ' . $this->table('warehouses') . ' ORDER BY name')->result_array();
    }

    public function items()
    {
        return $this->query('SELECT id,description,unit FROM `' . $this->prefix . 'items` ORDER BY description')->result_array();
    }

    public function saveWarehouse($data, $id = 0)
    {
        $code = strtoupper($this->text($data['code'] ?? '',30,true));
        if (!preg_match('/^[A-Z0-9_-]+$/D',$code)) { throw new InvalidArgumentException('invalid_code'); }
        $name = $this->text($data['name'] ?? '',191,true);
        $address = $this->text($data['address'] ?? '',4000);
        $active = !empty($data['active']) ? 1 : 0;
        return $this->transaction(function () use ($code,$name,$address,$active,$id) {
            if ($id) {
                $this->lockWarehouses([$id], false);
                if (!$active) {
                    $stock = $this->query('SELECT COUNT(*) AS n FROM ' . $this->table('balances') . ' WHERE warehouse_id=? AND quantity<>0',[$id])->row_array();
                    $drafts = $this->query('SELECT COUNT(*) AS n FROM ' . $this->table('documents') . " WHERE status='draft' AND (warehouse_id=? OR target_id=?)",[$id,$id])->row_array();
                    if ($stock['n'] || $drafts['n']) { throw new DomainException('warehouse_in_use'); }
                }
            }
            $duplicate = $this->query('SELECT id FROM ' . $this->table('warehouses') . ' WHERE code=? AND id<>?',[$code,$id])->row_array();
            if ($duplicate) { throw new DomainException('duplicate_code'); }
            if ($id) {
                $this->query('UPDATE ' . $this->table('warehouses') . ' SET code=?,name=?,address=?,active=?,updated_at=? WHERE id=?',[$code,$name,$address,$active,$this->now(),$id]);
            } else {
                $this->query('INSERT INTO ' . $this->table('warehouses') . ' (code,name,address,active,created_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?)',[$code,$name,$address,$active,$this->actor,$this->now(),$this->now()]);
                $id = $this->db->insert_id();
            }
            $this->audit('warehouse',$id,'save',json_encode([$code,$name,$address,$active], JSON_UNESCAPED_UNICODE));
            return $id;
        });
    }

    private function lockWarehouses($ids, $active = true)
    {
        $ids = array_values(array_unique(array_map('intval',$ids)));
        sort($ids, SORT_NUMERIC);
        foreach ($ids as $id) {
            $row = $this->query('SELECT * FROM ' . $this->table('warehouses') . ' WHERE id=? FOR UPDATE',[$id])->row_array();
            if (!$row || ($active && !$row['active'])) { throw new DomainException('invalid_warehouse'); }
        }
    }

    private function balance($warehouse, $item)
    {
        $this->query('INSERT IGNORE INTO ' . $this->table('balances') . ' (warehouse_id,item_id) VALUES (?,?)',[$warehouse,$item]);
        return $this->query('SELECT * FROM ' . $this->table('balances') . ' WHERE warehouse_id=? AND item_id=? FOR UPDATE',[$warehouse,$item])->row_array();
    }

    public function createDocument($data)
    {
        $kind = $data['kind'] ?? '';
        if (!in_array($kind,['receipt','issue','transfer','inventory'],true)) { throw new InvalidArgumentException('invalid_input'); }
        $warehouse = (int) ($data['warehouse_id'] ?? 0);
        $target = $kind === 'transfer' ? (int) ($data['target_id'] ?? 0) : null;
        if ($warehouse < 1 || ($kind === 'transfer' && ($target < 1 || $warehouse === $target))) { throw new DomainException('invalid_warehouse'); }
        $date = $this->text($data['document_date'] ?? '',10,true);
        $parsed = DateTime::createFromFormat('!Y-m-d',$date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date > date('Y-m-d')) { throw new DomainException('invalid_date'); }
        $reference = $this->text($data['reference'] ?? '',191);
        $notes = $this->text($data['notes'] ?? '',4000,true);
        $key = $data['request_key'] ?? '';
        if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D',$key)) { throw new InvalidArgumentException('invalid_input'); }
        $lines = $data['lines'] ?? [];
        if (!is_array($lines) || count($lines) < 1 || count($lines) > 100) { throw new DomainException('invalid_lines'); }
        return $this->transaction(function () use ($kind,$warehouse,$target,$date,$reference,$notes,$key,$lines) {
            // Serialize stock and configuration changes per warehouse, with a stable lock order.
            $this->lockWarehouses($target ? [$warehouse,$target] : [$warehouse]);
            $existing = $this->query('SELECT id,created_by FROM ' . $this->table('documents') . ' WHERE request_key=?',[$key])->row_array();
            if ($existing) {
                if ((int)$existing['created_by'] !== $this->actor) { throw new DomainException('invalid_input'); }
                return $existing['id'];
            }
            $this->query('INSERT INTO ' . $this->table('documents') . ' (request_key,kind,warehouse_id,target_id,document_date,reference,notes,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,?)',[$key,$kind,$warehouse,$target,$date,$reference,$notes,$this->actor,$this->now()]);
            $id = $this->db->insert_id();
            $seen = [];
            foreach ($lines as $line) {
                if (!is_array($line)) { throw new DomainException('invalid_lines'); }
                $itemId = (int) ($line['item_id'] ?? 0);
                if ($itemId < 1 || isset($seen[$itemId])) { throw new DomainException('invalid_lines'); }
                $seen[$itemId] = true;
                $item = $this->query('SELECT id,description,unit FROM `' . $this->prefix . 'items` WHERE id=?',[$itemId])->row_array();
                if (!$item) { throw new DomainException('invalid_item'); }
                $qty = self::number($line['quantity'] ?? '',$kind === 'inventory');
                $cost = $kind === 'receipt' ? self::number($line['unit_cost'] ?? '') : 0;
                $balance = $this->balance($warehouse,$itemId);
                // Inventory version and quantity must be the values displayed before counting.
                if ($kind === 'inventory') {
                    if (!isset($line['expected_version']) || !ctype_digit((string)$line['expected_version']) || (int)$line['expected_version'] !== (int)$balance['version']) { throw new DomainException('stale_inventory'); }
                    if (abs(self::number($line['expected_quantity'] ?? '') - (float)$balance['quantity']) > 0.00001) { throw new DomainException('stale_inventory'); }
                    $cost = self::number($line['unit_cost'] ?? $balance['average_cost']);
                    // A count cannot change the cost of an existing stock balance.
                    if ((float)$balance['quantity'] > 0) { $cost = (float)$balance['average_cost']; }
                }
                $this->query('INSERT INTO ' . $this->table('lines') . ' (document_id,item_id,item_name,unit,quantity,unit_cost,expected_quantity,expected_version) VALUES (?,?,?,?,?,?,?,?)',[$id,$itemId,$item['description'],$item['unit'] ?? '',$qty,$cost,$balance['quantity'],$balance['version']]);
            }
            $this->audit('document',$id,'create',$kind);
            return $id;
        });
    }

    public function document($id)
    {
        $doc = $this->query('SELECT d.*,w.name warehouse_name,t.name target_name FROM ' . $this->table('documents') . ' d JOIN ' . $this->table('warehouses') . ' w ON w.id=d.warehouse_id LEFT JOIN ' . $this->table('warehouses') . ' t ON t.id=d.target_id WHERE d.id=?',[(int)$id])->row_array();
        if (!$doc) { throw new DomainException('not_found'); }
        $doc['lines'] = $this->query('SELECT * FROM ' . $this->table('lines') . ' WHERE document_id=? ORDER BY item_id',[$id])->result_array();
        $doc['movements'] = $this->query('SELECT m.*,w.name warehouse_name FROM ' . $this->table('movements') . ' m JOIN ' . $this->table('warehouses') . ' w ON w.id=m.warehouse_id WHERE document_id=? ORDER BY m.id',[$id])->result_array();
        return $doc;
    }

    public function post($id)
    {
        return $this->transaction(function () use ($id) {
            $doc = $this->query('SELECT * FROM ' . $this->table('documents') . ' WHERE id=? FOR UPDATE',[(int)$id])->row_array();
            if (!$doc) { throw new DomainException('not_found'); }
            if ($doc['status'] === 'posted') { return $id; }
            if ($doc['status'] !== 'draft') { throw new DomainException('invalid_status'); }
            $this->lockWarehouses($doc['target_id'] ? [$doc['warehouse_id'],$doc['target_id']] : [$doc['warehouse_id']]);
            $lines = $this->query('SELECT * FROM ' . $this->table('lines') . ' WHERE document_id=? ORDER BY item_id',[$id])->result_array();
            if (!$lines) { throw new DomainException('invalid_lines'); }
            foreach ($lines as $line) {
                $item = $this->query('SELECT id FROM `' . $this->prefix . 'items` WHERE id=?',[$line['item_id']])->row_array();
                if (!$item) { throw new DomainException('invalid_item'); }
                $balance = $this->balance($doc['warehouse_id'],$line['item_id']);
                $qty = (float)$line['quantity'];
                $cost = (float)$balance['average_cost'];
                switch ($doc['kind']) {
                    case 'receipt':
                        $this->move($doc,$line,$balance,$qty,(float)$line['unit_cost']);
                        break;
                    case 'issue':
                        $this->move($doc,$line,$balance,-$qty,$cost);
                        break;
                    case 'transfer':
                        $this->move($doc,$line,$balance,-$qty,$cost);
                        $destination = $this->balance($doc['target_id'],$line['item_id']);
                        $this->move($doc,$line,$destination,$qty,$cost);
                        break;
                    case 'inventory':
                        if ((int)$balance['version'] !== (int)$line['expected_version']) { throw new DomainException('stale_inventory'); }
                        $delta = round($qty-(float)$balance['quantity'],4);
                        $cost = (float)$balance['quantity'] > 0 ? $cost : (float)$line['unit_cost'];
                        // Also journal an unchanged count to preserve count evidence and invalidate older counts.
                        $this->move($doc,$line,$balance,$delta,$cost);
                        break;
                    default: throw new DomainException('invalid_input');
                }
            }
            $this->query('UPDATE ' . $this->table('documents') . " SET status='posted',posted_by=?,posted_at=? WHERE id=?",[$this->actor,$this->now(),$id]);
            $this->audit('document',$id,'post');
            return $id;
        });
    }

    private function move($doc,$line,$balance,$delta,$cost)
    {
        $before = (float)$balance['quantity'];
        $after = round($before+$delta,4);
        if ($after < 0) { throw new DomainException('insufficient_stock'); }
        if ($after > 100000000) { throw new DomainException('invalid_number'); }
        $average = (float)$balance['average_cost'];
        if ($delta > 0 && $after > 0) { $average = round(($before*$average+$delta*$cost)/$after,4); }
        if ($after === 0.0) { $average = 0; }
        $this->query('UPDATE ' . $this->table('balances') . ' SET quantity=?,average_cost=?,version=version+1 WHERE warehouse_id=? AND item_id=?',[$after,$average,$balance['warehouse_id'],$line['item_id']]);
        $this->query('INSERT INTO ' . $this->table('movements') . ' (document_id,warehouse_id,item_id,item_name,delta,unit_cost,quantity_after,average_cost_after,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',[$doc['id'],$balance['warehouse_id'],$line['item_id'],$line['item_name'],$delta,$cost,$after,$average,$this->actor,$this->now()]);
    }

    public function cancel($id,$reason)
    {
        $reason = $this->text($reason,2000,true);
        return $this->transaction(function () use ($id,$reason) {
            $doc = $this->query('SELECT * FROM ' . $this->table('documents') . ' WHERE id=? FOR UPDATE',[(int)$id])->row_array();
            if (!$doc || $doc['status'] !== 'draft') { throw new DomainException('invalid_status'); }
            $this->query('UPDATE ' . $this->table('documents') . " SET status='cancelled',cancelled_by=?,cancelled_at=?,cancel_reason=? WHERE id=?",[$this->actor,$this->now(),$reason,$id]);
            $this->audit('document',$id,'cancel',$reason);
        });
    }

    public function setThreshold($warehouse,$item,$minimum)
    {
        $minimum = self::number($minimum);
        return $this->transaction(function () use ($warehouse,$item,$minimum) {
            $this->lockWarehouses([$warehouse]);
            if (!$this->query('SELECT id FROM `' . $this->prefix . 'items` WHERE id=?',[$item])->row_array()) { throw new DomainException('invalid_item'); }
            $this->balance($warehouse,$item);
            $this->query('UPDATE ' . $this->table('balances') . ' SET min_quantity=? WHERE warehouse_id=? AND item_id=?',[$minimum,$warehouse,$item]);
            $this->audit('threshold',$warehouse,'save',json_encode(['item_id'=>$item,'minimum'=>$minimum]));
        });
    }

    public function stock($warehouse = 0, $alerts = false)
    {
        $sql = 'SELECT b.*,w.name warehouse_name,w.code warehouse_code,i.description item_name,i.unit,ROUND(b.quantity*b.average_cost,4) stock_value FROM ' . $this->table('balances') . ' b JOIN ' . $this->table('warehouses') . ' w ON w.id=b.warehouse_id LEFT JOIN `' . $this->prefix . 'items` i ON i.id=b.item_id WHERE 1=1';
        $args = [];
        if ($warehouse) { $sql .= ' AND b.warehouse_id=?'; $args[] = (int)$warehouse; }
        if ($alerts) { $sql .= ' AND b.min_quantity>0 AND b.quantity<=b.min_quantity AND w.active=1'; }
        return $this->query($sql . ' ORDER BY w.name,i.description',$args)->result_array();
    }

    public function inventoryRows($warehouse)
    {
        // One query provides a consistent snapshot of all displayed quantities and versions.
        return $this->query('SELECT i.id item_id,i.description item_name,i.unit,COALESCE(b.quantity,0) quantity,COALESCE(b.average_cost,0) average_cost,COALESCE(b.version,0) version FROM `' . $this->prefix . 'items` i LEFT JOIN ' . $this->table('balances') . ' b ON b.item_id=i.id AND b.warehouse_id=? ORDER BY i.description',[(int)$warehouse])->result_array();
    }

    public function documents($offset = 0)
    {
        return $this->query('SELECT d.*,w.name warehouse_name,t.name target_name FROM ' . $this->table('documents') . ' d JOIN ' . $this->table('warehouses') . ' w ON w.id=d.warehouse_id LEFT JOIN ' . $this->table('warehouses') . ' t ON t.id=d.target_id ORDER BY d.id DESC LIMIT 51 OFFSET ' . max(0,(int)$offset))->result_array();
    }

    public function movements($filters = [], $limit = 101, $offset = 0)
    {
        $sql = 'SELECT m.*,d.kind,d.document_date,d.reference,w.name warehouse_name FROM ' . $this->table('movements') . ' m JOIN ' . $this->table('documents') . ' d ON d.id=m.document_id JOIN ' . $this->table('warehouses') . ' w ON w.id=m.warehouse_id WHERE 1=1';
        $args = [];
        foreach (['warehouse_id'=>'m.warehouse_id','item_id'=>'m.item_id'] as $key=>$column) {
            if (!empty($filters[$key])) { $sql .= ' AND ' . $column . '=?'; $args[]=(int)$filters[$key]; }
        }
        foreach (['from'=>'>=','to'=>'<='] as $key=>$operator) {
            if (!empty($filters[$key])) {
                $date = DateTime::createFromFormat('!Y-m-d',(string)$filters[$key]);
                if (!$date || $date->format('Y-m-d') !== $filters[$key]) { throw new DomainException('invalid_date'); }
                $sql .= ' AND d.document_date' . $operator . '?'; $args[]=$filters[$key];
            }
        }
        return $this->query($sql . ' ORDER BY m.id DESC LIMIT ' . max(1,(int)$limit) . ' OFFSET ' . max(0,(int)$offset),$args)->result_array();
    }

    public function auditRows()
    {
        return $this->query('SELECT * FROM ' . $this->table('audit') . ' ORDER BY id DESC LIMIT 200')->result_array();
    }

    /** Explicit one-time opening balances. POS tables are read only; source POS must be paused by operator. */
    public function importPos()
    {
        foreach (['amani_pos_warehouses','amani_pos_stock'] as $table) {
            if (!$this->db->table_exists($this->prefix . $table)) { throw new DomainException('pos_missing'); }
        }
        return $this->transaction(function () {
            $this->query('INSERT IGNORE INTO ' . $this->table('imports') . " (source,staff_id,created_at) VALUES ('amani_pos',?,?)",[$this->actor,$this->now()]);
            if ($this->db->affected_rows() !== 1) { throw new DomainException('already_imported'); }
            // Lock the complete destination range; importing is allowed only into a pristine module.
            if ($this->query('SELECT id FROM ' . $this->table('warehouses') . ' FOR UPDATE')->result_array() || $this->query('SELECT id FROM ' . $this->table('documents') . ' LIMIT 1')->row_array()) { throw new DomainException('import_requires_empty'); }
            $warehouses = $this->query('SELECT * FROM `' . $this->prefix . 'amani_pos_warehouses` ORDER BY id LOCK IN SHARE MODE')->result_array();
            $stocks = $this->query('SELECT s.*,i.description item_name,i.unit FROM `' . $this->prefix . 'amani_pos_stock` s LEFT JOIN `' . $this->prefix . 'items` i ON i.id=s.item_id ORDER BY s.warehouse_id,s.item_id LOCK IN SHARE MODE')->result_array();
            $mapping=[]; $documents=[];
            foreach ($warehouses as $w) {
                $this->query('INSERT INTO ' . $this->table('warehouses') . ' (code,name,address,active,created_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?)',[$w['code'],$w['name'],$w['address'],1,$this->actor,$this->now(),$this->now()]);
                $mapping[$w['id']]=$this->db->insert_id();
            }
            foreach ($stocks as $s) {
                $qty=self::number($s['quantity']); $cost=self::number($s['average_cost']);
                if (!isset($mapping[$s['warehouse_id']]) || $s['item_name'] === null) { throw new DomainException('invalid_item'); }
                if (!$qty) { continue; }
                $w=$mapping[$s['warehouse_id']];
                if (!isset($documents[$w])) {
                    $this->query('INSERT INTO ' . $this->table('documents') . " (request_key,kind,status,warehouse_id,document_date,reference,notes,created_by,created_at,posted_by,posted_at) VALUES (?,'receipt','posted',?,?,?,?,?,?,?,?)",[bin2hex(random_bytes(16)),$w,date('Y-m-d'),'AMANI POS','Opening balances imported from AMANI POS',$this->actor,$this->now(),$this->actor,$this->now()]);
                    $documents[$w]=$this->db->insert_id();
                }
                $id=$documents[$w];
                $this->query('INSERT INTO ' . $this->table('lines') . ' (document_id,item_id,item_name,unit,quantity,unit_cost) VALUES (?,?,?,?,?,?)',[$id,$s['item_id'],$s['item_name'],$s['unit'] ?? '',$qty,$cost]);
                $balance=$this->balance($w,$s['item_id']);
                $this->move(['id'=>$id],$s,$balance,$qty,$cost);
            }
            foreach ($documents as $id) { $this->audit('document',$id,'import','amani_pos'); }
            $this->audit('import',0,'amani_pos',json_encode($mapping));
            return count($mapping);
        });
    }
}
