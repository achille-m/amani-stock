<?php
define('BASEPATH',__DIR__);
class Denied extends Exception {}
class MethodDenied extends Exception {}
$permissions=[];$admin=false;$method='get';
function is_admin(){global $admin;return $admin;}
function has_permission($feature,$unused,$cap){global $permissions;return in_array($cap,$permissions,true);}
function access_denied($name){throw new Denied();}
function show_error($message,$code){throw new MethodDenied();}
function db_prefix(){return 'test_';}
function get_staff_user_id(){return 1;}
class Input {public function method(){global $method;return $method;}}
class AdminController { public $input;public $db;public function __construct(){$this->input=new Input();$this->db=new stdClass();}}
require __DIR__.'/../modules/amani_stock/controllers/Amani_stock.php';
$count=0;
try{new Amani_stock();throw new RuntimeException('Missing view guard');}catch(Denied $e){$count++;}
$permissions=['view'];$controller=new Amani_stock();
foreach(['save_warehouse'=>[1],'threshold'=>[],'create_document'=>[],'post_document'=>[1],'cancel_document'=>[1],'export'=>['stock'],'import_pos'=>[],'audit'=>[],'inventory'=>[],'new_document'=>[]] as $methodName=>$args){
 try{$controller->$methodName(...$args);throw new RuntimeException('Missing permission: '.$methodName);}catch(Denied $e){$count++;}
}
$permissions=['view','create','approve','warehouses','export'];
foreach(['save_warehouse'=>[1],'threshold'=>[],'create_document'=>[],'post_document'=>[1],'cancel_document'=>[1]] as $methodName=>$args){
 try{$controller->$methodName(...$args);throw new RuntimeException('GET mutation: '.$methodName);}catch(MethodDenied $e){$count++;}
}
echo "SUCCESS: $count permission and method guards (controller harness)\n";
