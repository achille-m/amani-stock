<?php
define('BASEPATH',__DIR__);
class PurchaseDenied extends Exception{}class PurchaseMethodDenied extends Exception{}
$permissions=[];$admin=false;$method='get';
function is_admin(){global $admin;return $admin;}
function has_permission($feature,$unused,$cap){global $permissions;return in_array($cap,$permissions,true);}
function access_denied($feature){throw new PurchaseDenied();}
function show_error($message,$code){throw new PurchaseMethodDenied();}
function get_base_currency(){return (object)['name'=>'USD'];}
function get_staff_user_id(){return 1;}
function db_prefix(){return 'test_';}
class ApInput{public function method(){global $method;return $method;}public function post($key=null){return $key===null?['kind'=>'request']:null;}}
class AdminController{public $input;public $db;public function __construct(){$this->input=new ApInput();$this->db=new stdClass();}}
require __DIR__.'/../modules/amani_purchases/controllers/Amani_purchases.php';
$count=0;
try{new Amani_purchases();throw new RuntimeException('View guard missing');}catch(PurchaseDenied $e){$count++;}
$permissions=['view'];$controller=new Amani_purchases();
$fake=new class{public function document($id){return ['id'=>1,'kind'=>'request','status'=>'draft','created_by'=>1];}};
$property=new ReflectionProperty(Amani_purchases::class,'purchases');$property->setAccessible(true);$property->setValue($controller,$fake);
$actions=['save_supplier'=>[],'save_policy'=>[],'policies'=>[],'audit'=>[],'form'=>['request'],'edit'=>[1],'save_document'=>[],'submit'=>[1],'decide'=>[1],'cancel'=>[1],'receive'=>[1],'save_receipt'=>[1],'new_invoice'=>[1],'save_invoice'=>[1],'payment'=>[1]];
foreach($actions as $name=>$args){try{$controller->$name(...$args);throw new RuntimeException('Missing permission '.$name);}catch(PurchaseDenied $e){$count++;}}
$permissions=['view','request','order','approve','receive','suppliers','invoice','payment'];$admin=true;
foreach(['save_supplier'=>[],'save_policy'=>[],'save_document'=>[],'submit'=>[1],'decide'=>[1],'cancel'=>[1],'save_receipt'=>[1],'save_invoice'=>[1],'payment'=>[1]] as $name=>$args){try{$controller->$name(...$args);throw new RuntimeException('GET mutation '.$name);}catch(PurchaseMethodDenied $e){$count++;}}
echo "SUCCESS: $count purchase permission and method checks\n";
