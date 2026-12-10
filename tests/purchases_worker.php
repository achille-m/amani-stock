<?php
require __DIR__.'/bootstrap.php';
require __DIR__.'/../modules/amani_purchases/libraries/Amani_purchases_service.php';
$p=new Amani_purchases_service(['db'=>new Database(),'prefix'=>$argv[1],'staff_id'=>1,'currency'=>'USD']);
try {$p->receive((int)$argv[2],json_decode($argv[3],true));echo 'received';}
catch(DomainException $e){echo $e->getMessage();}
