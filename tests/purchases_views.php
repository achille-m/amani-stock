<?php
// Helper harness only: does not replace an installation on licensed Perfex 3.4.1.
define('BASEPATH',__DIR__);
set_error_handler(function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
require __DIR__.'/../modules/amani_purchases/language/french/amani_purchases_lang.php';
function html_escape($v){return htmlspecialchars((string)($v??''),ENT_QUOTES,'UTF-8');}
function _l($key){global $lang;if(!isset($lang[$key]))throw new RuntimeException('Missing translation '.$key);return $lang[$key];}
function admin_url($url=''){return '/admin/'.$url;}
function module_dir_url($module,$path){return '/modules/'.$module.'/'.$path;}
function init_head(){echo '<html><body>';}
function init_tail(){}
function is_admin(){return true;}
function get_option($key){return '<script>alert(1)</script>';}
function form_open($url,$attrs=[]){return '<form method="post" action="'.html_escape($url).'"><input type="hidden" name="csrf" value="test">';}
function form_close(){return '</form>';}
function render_input($name,$label,$value='',$type='text',$attrs=[]){if(!is_array($attrs))throw new RuntimeException('Attributes must be array');return '<label>'._l($label).'<input name="'.html_escape($name).'" value="'.html_escape($value).'"></label>';}
function render_textarea($name,$label,$value='',$attrs=[]){if(!is_array($attrs))throw new RuntimeException('Attributes must be array');return '<label>'._l($label).'<textarea>'.html_escape($value).'</textarea></label>';}
class ApSession{public function flashdata($key){return null;}}
class ApViews{
 public $load;public $session;private $data=[];
 public function __construct(){$this->load=$this;$this->session=new ApSession();}
 public function view($path,$data=[]){$this->data=array_merge($this->data,$data);extract($this->data);require __DIR__.'/../modules/'.str_replace('amani_purchases/','amani_purchases/views/',$path).'.php';}
}
$x='<script>alert(1)</script>';
$s=['id'=>1,'code'=>'F01','name'=>$x,'contact'=>$x,'email'=>'example@example.org','phone'=>'123','tax_number'=>'T01','address'=>$x,'payment_days'=>30,'active'=>1];
$l=['id'=>1,'document_id'=>1,'item_id'=>1,'item_name'=>$x,'unit'=>'pc','quantity'=>'10','unit_price'=>'2','tax_rate'=>'16','net'=>'20','tax'=>'3.2','total'=>'23.2','received_qty'=>'4','billed_qty'=>'1'];
$d=['id'=>1,'kind'=>'request','status'=>'draft','created_by'=>1,'created_at'=>'2026-12-10','title'=>$x,'department'=>$x,'needed_by'=>'2026-12-11','notes'=>$x,'currency'=>'USD','net'=>'20','tax'=>'3.2','total'=>'23.2','source_id'=>2,'supplier_snapshot'=>json_encode($s),'lines'=>[$l],'approvals'=>[],'receipts'=>[],'invoices'=>[],'linked_order'=>[]];
$i=['id'=>1,'order_id'=>1,'invoice_number'=>$x,'invoice_date'=>'2026-12-10','due_date'=>'2027-01-10','supplier_name'=>$x,'currency'=>'USD','total'=>'9.28','paid'=>'3','notes'=>$x,'lines'=>[array_merge($l,['quantity'=>4])],'payments'=>[['payment_date'=>'2026-12-10','amount'=>3,'method'=>'bank','reference'=>$x,'created_by'=>1]]];
$base=['currency'=>'USD','actor'=>1,'can'=>array_fill_keys(['request','order','approve','receive','suppliers','invoice','payment'],true),'page_number'=>1,'request_key'=>str_repeat('a',32),'items'=>[['id'=>1,'description'=>$x,'unit'=>'pc']],'suppliers'=>[$s]];
$pages=['dashboard'=>['stats'=>['pending'=>1,'open_orders'=>1,'unpaid'=>6.28,'overdue'=>0],'requests'=>[$d],'orders'=>[],'stock_ready'=>true],
 'suppliers'=>[],
 'policies'=>['staff'=>[['staffid'=>2,'firstname'=>$x,'lastname'=>'X']],'policies'=>[['kind'=>'request','min_total'=>0,'currency'=>'USD','approvers'=>'[2]']]],
 'documents'=>['kind'=>'request','documents'=>[$d]],
 'form'=>['kind'=>'request','edit'=>null,'source'=>null],
 'document'=>['doc'=>$d],
 'receive'=>['doc'=>$d,'warehouses'=>[['id'=>1,'name'=>$x]],'stock_ready'=>true],
 'invoice_form'=>['doc'=>$d],
 'invoices'=>['invoices'=>[$i]],
 'invoice'=>['invoice'=>$i],
 'audit'=>['rows'=>[['created_at'=>'2026-12-10','staff_id'=>1,'entity'=>'document','entity_id'=>1,'action'=>'create','detail'=>$x]]]];
$count=0;
function renderCheck($base,$page,$data){global $x,$count;ob_start();(new ApViews())->view('amani_purchases/layout',array_merge($base,['page'=>$page],$data));$html=ob_get_clean();if(strpos($html,$x)!==false)throw new RuntimeException('Unescaped '.$page);if(strpos($html,'AMANI ACHATS')===false)throw new RuntimeException('Missing layout');$count++;}
foreach($pages as $page=>$data){renderCheck($base,$page,$data);echo 'PASS render '.$page.PHP_EOL;}
foreach(['request','order'] as $kind)foreach(['draft','pending','approved','rejected','cancelled'] as $status){$doc=$d;$doc['kind']=$kind;$doc['status']=$status;$doc['approvals']=[['step'=>1,'staff_id'=>1,'staff_name'=>$x,'status'=>$status==='pending'?'waiting':'approved','comment'=>$x,'decided_at'=>null]];$doc['receipts']=[['id'=>1,'receipt_date'=>'2026-12-10','reference'=>$x,'stock_document_id'=>1]];$doc['invoices']=[$i];renderCheck($base,'document',['doc'=>$doc]);}
foreach(['request','order'] as $kind){$doc=$d;$doc['kind']=$kind;renderCheck($base,'form',['kind'=>$kind,'edit'=>$doc,'source'=>null]);}
$approved=$d;$approved['status']='approved';renderCheck($base,'form',['kind'=>'order','edit'=>null,'source'=>$approved]);
renderCheck($base,'receive',['doc'=>$d,'warehouses'=>[],'stock_ready'=>false]);
$keys=array_keys($lang);$lang=[];require __DIR__.'/../modules/amani_purchases/language/english/amani_purchases_lang.php';if($keys!==array_keys($lang))throw new RuntimeException('Language mismatch');
echo "SUCCESS: $count purchase rendering scenarios\n";
