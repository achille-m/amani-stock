<?php
require __DIR__.'/bootstrap.php';
$db=new Database(); $prefix='asttest_'.getmypid().'_'; $passed=0;
function check($truth,$message) { global $passed; if(!$truth)throw new RuntimeException('FAIL: '.$message); $passed++; echo 'PASS '.$message.PHP_EOL; }
function fails($fn,$message) { try{$fn();}catch(DomainException|InvalidArgumentException $e){check($e->getMessage()===$message,$message);return;}throw new RuntimeException('Expected '.$message); }
function documentData($kind,$warehouse,$lines,$target=null) { return ['kind'=>$kind,'warehouse_id'=>$warehouse,'target_id'=>$target,'document_date'=>date('Y-m-d'),'reference'=>'Test','notes'=>'Integration test','request_key'=>bin2hex(random_bytes(16)),'lines'=>$lines]; }
function line($item,$qty,$cost=0) {return ['item_id'=>$item,'quantity'=>$qty,'unit_cost'=>$cost];}
function qty($s,$w,$i) { foreach($s->stock($w) as $r)if((int)$r['item_id']===$i)return (float)$r['quantity']; return 0.0; }
function cost($s,$w,$i) {foreach($s->stock($w) as $r)if((int)$r['item_id']===$i)return (float)$r['average_cost'];return 0.0;}
function createPost($s,$data) { $id=$s->createDocument($data); $s->post($id); return $id; }
function concurrent($prefix,$ids,$db,$warehouse) {
    $db->trans_begin();
    $db->query('SELECT id FROM '.$prefix.'amani_stock_warehouses WHERE id=? FOR UPDATE',[$warehouse]);
    $workers=[];
    foreach($ids as $id) {
        $pipes=[];
        $proc=proc_open([PHP_BINARY,__DIR__.'/concurrent_worker.php',$prefix,(string)$id],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($proc))throw new RuntimeException('worker failed');
        fclose($pipes[0]);$workers[]=[$proc,$pipes];
    }
    usleep(300000); $db->trans_commit(); $out=[];
    foreach($workers as [$proc,$pipes]) { $result=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]); fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($proc);if($exit!==0)throw new RuntimeException($error);$out[]=$result; }
    sort($out);return $out;
}
try {
    $db->query('CREATE TABLE '.$prefix.'items (id INT PRIMARY KEY, description VARCHAR(191),unit VARCHAR(50)) ENGINE=InnoDB');
    $db->query('INSERT INTO '.$prefix."items VALUES (1,'Article A','pièce'),(2,'Article B','kg')");
    Amani_stock_schema::install($db,$prefix); Amani_stock_schema::install($db,$prefix);
    $s=service($db,$prefix);
    $w1=$s->saveWarehouse(['code'=>'EN01','name'=>'Principal','active'=>1]);
    $w2=$s->saveWarehouse(['code'=>'EN02','name'=>'Secondaire','active'=>1]);
    check(count($s->warehouses())===2,'idempotent installation and warehouse creation');
    fails(fn()=>$s->saveWarehouse(['code'=>'EN01','name'=>'Duplicate','active'=>1]),'duplicate_code');
    foreach(['-1','1foo','NaN','INF','1e5','1.00001','',[],100000001] as $n)fails(fn()=>Amani_stock_service::number($n),'invalid_number');
    check(Amani_stock_service::number('1,125')===1.125,'decimal comma accepted');
    $data=documentData('receipt',$w1,[line(1,10,2),line(2,5,3)]);
    $id=$s->createDocument($data);
    check(qty($s,$w1,1)===0.0,'draft has no stock impact');
    check((int)$s->createDocument($data)===$id,'duplicate form submission is idempotent');
    $s->post($id);$s->post($id);
    check(qty($s,$w1,1)===10.0 && count($s->document($id)['movements'])===2,'repeat posting has no double movement');
    createPost($s,documentData('receipt',$w1,[line(1,10,4)]));
    check(cost($s,$w1,1)===3.0,'weighted average cost for receipts');
    $id=createPost($s,documentData('transfer',$w1,[line(1,4)],$w2));
    check(qty($s,$w1,1)===16.0 && qty($s,$w2,1)===4.0 && cost($s,$w2,1)===3.0,'transfer conserves quantity and cost');
    check(count($s->document($id)['movements'])===2,'transfer has two auditable movements');
    $bad=$s->createDocument(documentData('issue',$w1,[line(1,1),line(2,99)]));
    fails(fn()=>$s->post($bad),'insufficient_stock');
    check(qty($s,$w1,1)===16.0 && !$s->document($bad)['movements'] && $s->document($bad)['status']==='draft','multi-line failure rolls back all changes');
    fails(fn()=>$s->createDocument(documentData('transfer',$w1,[line(1,1)],$w1)),'invalid_warehouse');
    fails(fn()=>$s->createDocument(documentData('receipt',$w1,[line(1,1),line(1,2)])),'invalid_lines');
    fails(fn()=>$s->createDocument(documentData('receipt',$w1,[line(999,1)])),'invalid_item');
    $snapshot=$s->inventoryRows($w1)[0];
    $count=line(1,14);$count['expected_version']=$snapshot['version'];$count['expected_quantity']=$snapshot['quantity'];
    $inventory=$s->createDocument(documentData('inventory',$w1,[$count]));
    createPost($s,documentData('issue',$w1,[line(1,1)]));
    fails(fn()=>$s->post($inventory),'stale_inventory');
    fails(fn()=>$s->createDocument(documentData('inventory',$w1,[$count])),'stale_inventory');
    check(qty($s,$w1,1)===15.0,'stale inventory does not overwrite current stock');
    $snapshot=$s->inventoryRows($w1)[0];$count['expected_version']=$snapshot['version'];$count['expected_quantity']=$snapshot['quantity'];$count['quantity']=0;
    createPost($s,documentData('inventory',$w1,[$count]));
    check(qty($s,$w1,1)===0.0 && cost($s,$w1,1)===0.0,'explicit zero count clears stock');
    $s->setThreshold($w1,1,2);
    check(count($s->stock($w1,true))===1,'low stock threshold includes zero balance');
    fails(fn()=>$s->saveWarehouse(['code'=>'EN01','name'=>'Principal','active'=>0],$w1),'warehouse_in_use');
    $s->cancel($bad,'Not required');fails(fn()=>$s->post($bad),'invalid_status');
    check($s->document($bad)['cancel_reason']==='Not required','cancel reason retained');
    $id=$s->createDocument(documentData('issue',$w2,[line(1,1)]));
    check(concurrent($prefix,[$id,$id],$db,$w2)===['posted','posted'] && qty($s,$w2,1)===3.0,'concurrent validation of same document is idempotent');
    $a=$s->createDocument(documentData('issue',$w2,[line(1,2)]));$b=$s->createDocument(documentData('issue',$w2,[line(1,2)]));
    check(concurrent($prefix,[$a,$b],$db,$w2)===['insufficient_stock','posted'] && qty($s,$w2,1)===1.0,'concurrent outgoing documents cannot oversell');
    $w3=$s->saveWarehouse(['code'=>'EN03','name'=>'Archived','active'=>0]);
    fails(fn()=>$s->createDocument(documentData('receipt',$w3,[line(1,1)])),'invalid_warehouse');
    fails(fn()=>$s->importPos(),'pos_missing');
    // Independent schema for a one-time POS import, never pointing at real Perfex data.
    $ip=$prefix.'import_';Amani_stock_schema::install($db,$ip);
    $db->query('CREATE TABLE '.$ip.'items LIKE '.$prefix.'items');$db->query('INSERT INTO '.$ip.'items SELECT * FROM '.$prefix.'items');
    $db->query('CREATE TABLE '.$ip.'amani_pos_warehouses (id INT PRIMARY KEY,code VARCHAR(30),name VARCHAR(191),address TEXT,is_active TINYINT) ENGINE=InnoDB');
    $db->query('CREATE TABLE '.$ip.'amani_pos_stock (warehouse_id INT,item_id INT,quantity DECIMAL(18,4),average_cost DECIMAL(18,4)) ENGINE=InnoDB');
    $db->query('INSERT INTO '.$ip."amani_pos_warehouses VALUES (7,'POS01','POS','Address',1)");
    $db->query('INSERT INTO '.$ip.'amani_pos_stock VALUES (7,1,12.5,4.2),(7,2,-1,2)');
    $si=service($db,$ip);
    fails(fn()=>$si->importPos(),'invalid_number');
    check(!$si->warehouses(),'invalid POS balances roll back entire import');
    $db->query('UPDATE '.$ip.'amani_pos_stock SET quantity=3 WHERE item_id=2');
    check($si->importPos()===1,'POS warehouse imported');
    $wi=(int)$si->warehouses()[0]['id'];
    check(qty($si,$wi,1)===12.5 && cost($si,$wi,1)===4.2 && qty($si,$wi,2)===3.0,'POS opening quantities and values preserved');
    check(count($si->movements())===2,'POS opening balances have journal entries');
    fails(fn()=>$si->importPos(),'already_imported');
    check((float)$db->query('SELECT quantity FROM '.$ip.'amani_pos_stock WHERE item_id=1')->row_array()['quantity']===12.5,'POS source unchanged');
    check(count($s->auditRows())>10,'operations retain staff audit history');
    check(count($s->movements(['warehouse_id'=>$w1,'item_id'=>2]))===1,'movement filtering');
    fails(fn()=>$s->movements(['from'=>'2026-02-30']),'invalid_date');
    echo "SUCCESS: $passed assertions\n";
} finally {
    foreach($db->query('SHOW TABLES')->result_array() as $table) { $name=array_values($table)[0]; if(strpos($name,$prefix)===0)$db->query('DROP TABLE `'.$name.'`'); }
}
