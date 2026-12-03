<?php
// Rendering smoke tests with a deliberately minimal Perfex helper harness.
// This is not a substitute for installing on the licensed Perfex 3.4.1 application.
define('BASEPATH',__DIR__);
set_error_handler(function($severity,$message,$file,$line){ throw new ErrorException($message,0,$severity,$file,$line); });
require __DIR__.'/../modules/amani_stock/language/french/amani_stock_lang.php';
function html_escape($s) { return htmlspecialchars((string)($s ?? ''),ENT_QUOTES,'UTF-8'); }
function _l($key) { global $lang; if(!isset($lang[$key]))throw new RuntimeException('Missing translation '.$key); return $lang[$key]; }
function admin_url($s='') { return '/admin/'.$s; }
function module_dir_url($module,$path) { return '/modules/'.$module.'/'.$path; }
function init_head() { echo '<html><body>'; }
function init_tail() {}
function is_admin() { return true; }
function get_base_currency() { return 'USD'; }
function app_format_money($value,$currency) { return number_format((float)$value,2).' '.$currency; }
function form_open($url,$attrs=[]) { $s='<form method="post" action="'.html_escape($url).'">';return $s.'<input type="hidden" name="csrf_token" value="test-token">'; }
function form_close() { return '</form>'; }
function render_input($name,$label,$value='',$type='text',$attrs=[]) { return '<label>'._l($label).'<input name="'.html_escape($name).'" value="'.html_escape($value).'" type="'.html_escape($type).'"></label>'; }
function render_textarea($name,$label,$value='',$attrs=[]) { return '<label>'._l($label).'<textarea name="'.html_escape($name).'">'.html_escape($value).'</textarea></label>'; }
class Session {public function flashdata($key){return null;}}
class Views {
    public $load;public $session;private $data=[];
    public function __construct(){ $this->load=$this;$this->session=new Session(); }
    public function view($path,$data=[]) {
        $this->data=array_merge($this->data,$data);extract($this->data);
        require __DIR__.'/../modules/'.str_replace('amani_stock/','amani_stock/views/',$path).'.php';
    }
}
$unsafe='<script>alert(1)</script>';
$w=['id'=>1,'code'=>'EN01','name'=>$unsafe,'address'=>$unsafe,'active'=>1];
$item=['id'=>1,'description'=>$unsafe,'unit'=>'kg'];
$row=['warehouse_id'=>1,'warehouse_name'=>$unsafe,'warehouse_code'=>'EN01','item_id'=>1,'item_name'=>$unsafe,'unit'=>'kg','quantity'=>'5.0000','average_cost'=>'2.0000','min_quantity'=>'10.0000','stock_value'=>'10','version'=>1];
$line=['item_id'=>1,'item_name'=>$unsafe,'unit'=>'kg','quantity'=>'3.0000','unit_cost'=>'2.0000','expected_quantity'=>'5.0000'];
$move=['id'=>1,'document_id'=>1,'kind'=>'receipt','document_date'=>'2026-12-03','reference'=>$unsafe,'warehouse_name'=>$unsafe,'item_name'=>$unsafe,'delta'=>3,'unit_cost'=>2,'quantity_after'=>8,'created_by'=>1];
$doc=['id'=>1,'kind'=>'receipt','warehouse_name'=>$unsafe,'target_id'=>null,'target_name'=>null,'status'=>'draft','document_date'=>'2026-12-03','reference'=>$unsafe,'notes'=>$unsafe,'created_by'=>1,'created_at'=>'2026-12-03 12:00:00','posted_at'=>null,'posted_by'=>null,'lines'=>[$line],'movements'=>[]];
$base=['title'=>'AMANI STOCK','can'=>array_fill_keys(['create','approve','warehouses','export'],true),'warehouses'=>[$w],'items'=>[$item],'request_key'=>str_repeat('a',32),'warehouse_id'=>1,'page_number'=>1];
$pages=['dashboard'=>['rows'=>[$row],'value'=>10,'alerts'=>[$row],'recent'=>[$doc]],'warehouses'=>[], 'stock'=>['rows'=>[$row],'alerts_only'=>false], 'documents'=>['documents'=>[$doc]],'form'=>['kind'=>'receipt'],'inventory'=>['rows'=>[$row]],'document'=>['doc'=>$doc],'movements'=>['rows'=>[$move],'filters'=>[]],'import_pos'=>[],'audit'=>['rows'=>[['created_at'=>'2026-12-03','staff_id'=>1,'entity'=>'document','entity_id'=>1,'action'=>'create','detail'=>$unsafe]]]];
$count=0;
foreach($pages as $page=>$data){
    ob_start();(new Views())->view('amani_stock/layout',array_merge($base,$data,['page'=>$page]));$html=ob_get_clean();
    if(strpos($html,$unsafe)!==false)throw new RuntimeException('Unescaped output: '.$page);
    if(strpos($html,'AMANI STOCK')===false)throw new RuntimeException('Missing layout: '.$page);
    $count++;echo 'PASS render and escape '.$page.PHP_EOL;
}
foreach(['receipt','issue','transfer','inventory'] as $kind)foreach(['draft','posted','cancelled'] as $status){
    $doc['kind']=$kind;$doc['status']=$status;$doc['cancel_reason']=$unsafe;$doc['cancelled_by']=1;$doc['cancelled_at']='2026-12-03';$doc['movements']=$status==='posted'?[$move]:[];
    ob_start();(new Views())->view('amani_stock/layout',array_merge($base,['page'=>'document','doc'=>$doc]));$html=ob_get_clean();
    if(strpos($html,$unsafe)!==false)throw new RuntimeException('Unescaped document variant');
    $count++;
}
$fr=array_keys($lang);$lang=[];require __DIR__.'/../modules/amani_stock/language/english/amani_stock_lang.php';
if($fr!==array_keys($lang))throw new RuntimeException('Language key mismatch');
echo 'SUCCESS: '.$count.' rendering scenarios (helper harness only)'.PHP_EOL;
