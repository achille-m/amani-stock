<?php
require __DIR__.'/bootstrap.php';
require __DIR__.'/../modules/amani_purchases/libraries/Amani_purchases_schema.php';
require __DIR__.'/../modules/amani_purchases/libraries/Amani_purchases_service.php';
$db=new Database();$prefix='aptest_'.getmypid().'_';$passed=0;
function ok($condition,$message){global $passed;if(!$condition)throw new RuntimeException('FAIL: '.$message);$passed++;echo 'PASS '.$message.PHP_EOL;}
function expectFailure($fn,$expected){try{$fn();}catch(DomainException $e){ok($e->getMessage()===$expected,$expected);return;}throw new RuntimeException('Expected '.$expected);}
function purchaser($db,$prefix,$actor=1,$currency='USD'){return new Amani_purchases_service(['db'=>$db,'prefix'=>$prefix,'staff_id'=>$actor,'currency'=>$currency]);}
function payload($kind='request',$source=null,$supplier=null,$qty=10,$price=2){return ['kind'=>$kind,'source_id'=>$source,'supplier_id'=>$supplier,'request_key'=>bin2hex(random_bytes(16)),'title'=>'Restock','department'=>'Operations','needed_by'=>date('Y-m-d'),'notes'=>'Approved procurement test','lines'=>[['item_id'=>1,'quantity'=>$qty,'unit_price'=>$price,'tax_rate'=>16]]];}
function receiveData($warehouse,$line,$qty,$key=null){return ['request_key'=>$key??bin2hex(random_bytes(16)),'warehouse_id'=>$warehouse,'receipt_date'=>date('Y-m-d'),'reference'=>'BL-TEST','notes'=>'Goods inspected','quantities'=>[$line=>$qty]];}
function finishApproval($p,$a,$b,$id){$p->submit($id);$a->decide($id,'approved','OK');$b->decide($id,'approved','OK');}
try {
 $db->query('CREATE TABLE '.$prefix.'items (id INT PRIMARY KEY,description VARCHAR(191),unit VARCHAR(50)) ENGINE=InnoDB');
 $db->query('INSERT INTO '.$prefix."items VALUES (1,'Article A','pièce'),(2,'Article B','kg')");
 $db->query('CREATE TABLE '.$prefix.'staff (staffid INT PRIMARY KEY,firstname VARCHAR(80),lastname VARCHAR(80),active TINYINT) ENGINE=InnoDB');
 $db->query('INSERT INTO '.$prefix."staff VALUES (1,'Requester','One',1),(2,'Manager','Two',1),(3,'Finance','Three',1),(4,'Director','Four',1),(5,'Former','Five',0)");
 Amani_stock_schema::install($db,$prefix);Amani_purchases_schema::install($db,$prefix);Amani_purchases_schema::install($db,$prefix);
 $p=purchaser($db,$prefix);$a=purchaser($db,$prefix,2);$b=purchaser($db,$prefix,3);$director=purchaser($db,$prefix,4);
 $stock=service($db,$prefix);$warehouse=$stock->saveWarehouse(['code'=>'EN01','name'=>'Main','active'=>1]);
 ok($p->stockReady(),'stock integration available');
 $disabled=new Amani_purchases_service(['db'=>$db,'prefix'=>$prefix,'staff_id'=>1,'currency'=>'USD','stock_active'=>false]);
 ok(!$disabled->stockReady(),'deactivated stock blocks the receipt integration');
 $supplier=$p->saveSupplier(['code'=>'FR01','name'=>'Supplier','active'=>1,'payment_days'=>30]);
 ok(count($p->suppliers())===1,'supplier and integer payment terms');
 expectFailure(fn()=>$p->saveSupplier(['code'=>'FR02','name'=>'Bad','email'=>'not-an-email']),'invalid_email');
 expectFailure(fn()=>$p->savePolicy(['kind'=>'request','min_total'=>0,'approvers'=>[2,2]]),'invalid_approver');
 expectFailure(fn()=>$p->savePolicy(['kind'=>'request','min_total'=>0,'approvers'=>[5]]),'invalid_approver');
 $data=payload();$request=$p->createDocument($data);
 ok((int)$p->createDocument($data)===$request,'request form deduplicated');
 ok((float)$p->document($request)['total']===23.2,'server computes net and tax');
 expectFailure(fn()=>$p->submit($request),'no_policy');
 foreach(['request','order'] as $kind){$p->savePolicy(['kind'=>$kind,'min_total'=>0,'approvers'=>[2,3]]);$p->savePolicy(['kind'=>$kind,'min_total'=>100,'approvers'=>[4]]);}
 expectFailure(fn()=>$a->submit($request),'not_owner');
 expectFailure(fn()=>$p->createDocument(payload('order',$request,$supplier)),'request_not_approved');
 $p->submit($request);
 ok(count($a->documents('request',1,true))===1 && count($b->documents('request',1,true))===0,'only current approver has actionable queue');
 expectFailure(fn()=>$p->decide($request,'approved',''),'self_approval');
 expectFailure(fn()=>$b->decide($request,'approved',''),'not_current_approver');
 $p->savePolicy(['kind'=>'request','min_total'=>0,'approvers'=>[4]]);
 $a->decide($request,'approved','Budget checked');
 ok($p->document($request)['status']==='pending','first approval alone does not release request');
 $b->decide($request,'approved','Approved');
 ok($p->document($request)['status']==='approved','submitted workflow unaffected by rule changes');
 expectFailure(fn()=>$b->decide($request,'approved',''),'invalid_status');
 $changed=payload('order',$request,$supplier,11);expectFailure(fn()=>$p->createDocument($changed),'request_mismatch');
 $order=$p->createDocument(payload('order',$request,$supplier));
 expectFailure(fn()=>$p->createDocument(payload('order',$request,$supplier)),'already_ordered');
 $line=(int)$p->document($order)['lines'][0]['id'];
 expectFailure(fn()=>$p->receive($order,receiveData($warehouse,$line,1)),'order_not_approved');
 finishApproval($p,$a,$b,$order);
 expectFailure(fn()=>$p->revise($order,payload()),'invalid_status');
 $receiptData=receiveData($warehouse,$line,4);$receipt=$p->receive($order,$receiptData);
 ok((int)$p->receive($order,$receiptData)===$receipt,'double receipt request is idempotent');
 $balance=$stock->stock($warehouse)[0];ok((float)$balance['quantity']===4.0 && (float)$balance['average_cost']===2.0,'receipt updates stock once at approved ex-tax price');
 ok((float)$p->document($order)['lines'][0]['received_qty']===4.0,'partial receipt preserves remaining order quantity');
 expectFailure(fn()=>$p->receive($order,receiveData($warehouse,$line,7)),'over_receipt');
 ok((float)$stock->stock($warehouse)[0]['quantity']===4.0,'over-receipt leaves stock intact');
 $invoice=['invoice_number'=>'INV001','invoice_date'=>date('Y-m-d'),'due_date'=>date('Y-m-d'),'notes'=>'Matched','total'=>9.28,'quantities'=>[$line=>4]];
 expectFailure(fn()=>$p->addInvoice($order,array_merge($invoice,['quantities'=>[$line=>5],'total'=>11.6])),'over_invoice');
 expectFailure(fn()=>$p->addInvoice($order,array_merge($invoice,['total'=>10])),'invoice_mismatch');
 $inv=$p->addInvoice($order,$invoice);ok((float)$p->invoice($inv)['total']===9.28,'three-way invoice matching');
 expectFailure(fn()=>$p->addInvoice($order,$invoice),'duplicate_invoice');
 $pay=['request_key'=>bin2hex(random_bytes(16)),'amount'=>3,'payment_date'=>date('Y-m-d'),'method'=>'bank','reference'=>'BANK001','notes'=>'Already paid'];
 $payment=$p->recordPayment($inv,$pay);ok((int)$p->recordPayment($inv,$pay)===$payment,'duplicate payment submission is idempotent');
 expectFailure(fn()=>$p->recordPayment($inv,array_merge($pay,['request_key'=>bin2hex(random_bytes(16))])),'duplicate_payment');
 expectFailure(fn()=>$p->recordPayment($inv,array_merge($pay,['request_key'=>bin2hex(random_bytes(16)),'reference'=>'BANK002','amount'=>7])),'overpayment');
 $p->recordPayment($inv,array_merge($pay,['request_key'=>bin2hex(random_bytes(16)),'reference'=>'BANK003','amount'=>6.28]));
 ok((float)$p->invoice($inv)['paid']===9.28,'partial payments settle exact balance');
 // A failure AFTER creating and posting a stock entry must roll back both modules.
 $before=count($stock->documents());
 $db->query('CREATE TRIGGER '.$prefix.'receipt_failure BEFORE INSERT ON '.$prefix."amani_purchases_receipts FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='simulated receipt write failure'");
 try{$p->receive($order,receiveData($warehouse,$line,1));throw new RuntimeException('Expected database failure');}catch(PDOException $e){}
 $db->query('DROP TRIGGER '.$prefix.'receipt_failure');
 ok(count($stock->documents())===$before && (float)$stock->stock($warehouse)[0]['quantity']===4.0 && (float)$p->document($order)['lines'][0]['received_qty']===4.0,'failure rolls back stock entry, journal, receipt and counters');
 // Concurrent receipts compete for the same six-unit remainder.
 $db->trans_begin();$db->query('SELECT id FROM '.$prefix.'amani_purchases_documents WHERE id=? FOR UPDATE',[$order]);
 $workers=[];
 for($i=0;$i<2;$i++){$pipes=[];$proc=proc_open([PHP_BINARY,__DIR__.'/purchases_worker.php',$prefix,(string)$order,json_encode(receiveData($warehouse,$line,4))],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);$workers[]=[$proc,$pipes];}
 usleep(300000);$db->trans_commit();$results=[];
 foreach($workers as [$proc,$pipes]){$results[]=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(proc_close($proc)!==0)throw new RuntimeException($err);}
 sort($results);ok($results===['over_receipt','received'] && (float)$p->document($order)['lines'][0]['received_qty']===8.0,'concurrent receipts cannot exceed purchase order');
 $p->receive($order,receiveData($warehouse,$line,2));ok((float)$stock->stock($warehouse)[0]['quantity']===10.0,'final receipt completes order');
 $invoice2=$p->addInvoice($order,array_merge($invoice,['invoice_number'=>'INV002','quantities'=>[$line=>6],'total'=>13.92]));
 ok(round($p->invoice($inv)['total']+$p->invoice($invoice2)['total'],2)===(float)$p->document($order)['total'],'partial invoices reconcile with full order');
 $p->savePolicy(['kind'=>'request','min_total'=>0,'approvers'=>[2,3]]);
 $reject=$p->createDocument(payload());$p->submit($reject);
 expectFailure(fn()=>$a->decide($reject,'rejected',''),'invalid_input');
 $a->decide($reject,'rejected','Budget unavailable');
 expectFailure(fn()=>$b->decide($reject,'approved',''),'invalid_status');
 $p->revise($reject,payload());ok($p->document($reject)['status']==='draft' && !$p->document($reject)['approvals'],'revision restarts full approval workflow');
 $history=$p->auditRows();ok((bool)array_filter($history,fn($r)=>$r['action']==='revision_before' && strpos($r['detail'],'Budget unavailable')!==false),'revision preserves rejected decision in audit');
 $p->submit($reject);$a->decide($reject,'approved','');$b->decide($reject,'approved','');
 $cancelledOrder=$p->createDocument(payload('order',$reject,$supplier));$p->cancel($cancelledOrder,'Supplier unavailable');
 $replacement=$p->createDocument(payload('order',$reject,$supplier));ok($replacement!==$cancelledOrder,'cancelled draft order permits a replacement with retained history');
 $high=$p->createDocument(payload('request',null,null,100,2));$p->submit($high);
 expectFailure(fn()=>$a->decide($high,'approved',''),'not_current_approver');
 $director->decide($high,'approved','Capital purchase');ok($p->document($high)['status']==='approved','amount threshold selects director workflow');
 $self=$a->createDocument(payload());expectFailure(fn()=>$a->submit($self),'self_approval');
 $cdf=purchaser($db,$prefix,1,'CDF');expectFailure(fn()=>$cdf->receive($order,receiveData($warehouse,$line,1)),'currency_changed');
 ok(count($p->invoices())===2 && (int)$p->stats()['open_orders']===0,'invoice and dashboard reports');
 echo "SUCCESS: $passed purchase assertions\n";
} finally {
 foreach($db->query('SHOW TABLES')->result_array() as $row){$name=array_values($row)[0];if(strpos($name,$prefix)===0)$db->query('DROP TABLE `'.$name.'`');}
}
