<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Amani_stock extends AdminController
{
    private $stockService;

    public function __construct()
    {
        parent::__construct();
        $this->guard('view');
        require_once __DIR__ . '/../libraries/Amani_stock_service.php';
        $this->stockService=new Amani_stock_service(['db'=>$this->db,'prefix'=>db_prefix(),'staff_id'=>get_staff_user_id()]);
    }

    private function guard($capability, $post=false)
    {
        if (!is_admin() && !has_permission('amani_stock','',$capability)) { access_denied('amani_stock'); exit; }
        if ($post && $this->input->method() !== 'post') { show_error('Method not allowed',405); exit; }
    }

    private function page($view,$data=[])
    {
        $data['title']='AMANI STOCK — ' . _l('amani_stock_' . $view);
        $data['page']=$view;
        $data['warehouses']=$this->stockService->warehouses();
        $data['can']=[];
        foreach (['create','approve','warehouses','export'] as $cap) {
            $data['can'][$cap]=is_admin() || has_permission('amani_stock','',$cap);
        }
        $this->load->view('amani_stock/layout',$data);
    }

    private function failure($e)
    {
        $known=['invalid_input','invalid_number','invalid_code','warehouse_in_use','duplicate_code','invalid_warehouse','invalid_date','invalid_lines','invalid_item','stale_inventory','not_found','invalid_status','insufficient_stock','pos_missing','already_imported','import_requires_empty'];
        $key=in_array($e->getMessage(),$known,true) ? $e->getMessage() : 'database_error';
        if ($key==='database_error') { log_message('error','AMANI STOCK operation failed: ' . $e->getMessage()); }
        set_alert('danger',_l('amani_stock_error_' . $key));
    }

    public function index()
    {
        $rows=$this->stockService->stock();
        $value=0; foreach($rows as $row) { $value+=(float)$row['stock_value']; }
        $this->page('dashboard',['rows'=>$rows,'value'=>$value,'alerts'=>$this->stockService->stock(0,true),'recent'=>array_slice($this->stockService->documents(),0,8)]);
    }

    public function warehouses()
    {
        $this->page('warehouses');
    }

    public function save_warehouse($id=0)
    {
        $this->guard('warehouses',true);
        try { $this->stockService->saveWarehouse($this->input->post(),(int)$id); set_alert('success',_l('amani_stock_saved')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_stock/warehouses'));
    }

    public function stock()
    {
        $warehouse=(int)$this->input->get('warehouse_id');
        $alerts=$this->input->get('alerts')==='1';
        $this->page('stock',['rows'=>$this->stockService->stock($warehouse,$alerts),'warehouse_id'=>$warehouse,'alerts_only'=>$alerts,'items'=>$this->stockService->items()]);
    }

    public function threshold()
    {
        $this->guard('warehouses',true);
        try { $this->stockService->setThreshold((int)$this->input->post('warehouse_id'),(int)$this->input->post('item_id'),$this->input->post('min_quantity')); set_alert('success',_l('amani_stock_saved')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_stock/stock'));
    }

    public function documents()
    {
        $page=max(1,(int)$this->input->get('page'));
        $this->page('documents',['documents'=>$this->stockService->documents(($page-1)*50),'page_number'=>$page]);
    }

    public function new_document()
    {
        $this->guard('create');
        $kind=$this->input->get('kind') ?: 'receipt';
        if (!in_array($kind,['receipt','issue','transfer'],true)) { show_404(); return; }
        $this->page('form',['kind'=>$kind,'items'=>$this->stockService->items(),'request_key'=>bin2hex(random_bytes(16))]);
    }

    public function inventory()
    {
        $this->guard('create');
        $warehouse=(int)$this->input->get('warehouse_id');
        $this->page('inventory',['warehouse_id'=>$warehouse,'rows'=>$warehouse ? $this->stockService->inventoryRows($warehouse):[],'request_key'=>bin2hex(random_bytes(16))]);
    }

    public function create_document()
    {
        $this->guard('create',true);
        $data=$this->input->post();
        if (($data['kind'] ?? '')==='inventory' && isset($data['lines']) && is_array($data['lines'])) {
            // Empty counts mean not counted. A deliberately entered zero remains a count.
            $data['lines']=array_values(array_filter($data['lines'],function($line) { return is_array($line) && isset($line['quantity']) && $line['quantity']!==''; }));
        }
        try {
            if (($data['form_complete'] ?? '') !== '1') { throw new DomainException('invalid_input'); }
            $id=$this->stockService->createDocument($data);
            redirect(admin_url('amani_stock/document/' . (int)$id));
        } catch(Throwable $e) {
            $this->failure($e);
            // Keep a short-lived form draft; no uploaded documents or credentials are stored.
            $this->session->set_flashdata('amani_stock_form',$data);
            if (($data['kind'] ?? '')==='inventory') { redirect(admin_url('amani_stock/inventory?warehouse_id=' . (int)($data['warehouse_id'] ?? 0))); }
            $kind=in_array($data['kind'] ?? '',['receipt','issue','transfer'],true) ? $data['kind'] : 'receipt';
            redirect(admin_url('amani_stock/new_document?kind=' . $kind));
        }
    }

    public function document($id)
    {
        try { $doc=$this->stockService->document((int)$id); }
        catch(DomainException $e) { show_404(); return; }
        $this->page('document',['doc'=>$doc]);
    }

    public function post_document($id)
    {
        $this->guard('approve',true);
        try { $this->stockService->post((int)$id); set_alert('success',_l('amani_stock_posted_success')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_stock/document/' . (int)$id));
    }

    public function cancel_document($id)
    {
        $this->guard('approve',true);
        try { $this->stockService->cancel((int)$id,$this->input->post('reason')); set_alert('success',_l('amani_stock_saved')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_stock/document/' . (int)$id));
    }

    public function movements()
    {
        $filters=$this->input->get() ?: [];
        $page=max(1,(int)($filters['page'] ?? 1));
        try { $rows=$this->stockService->movements($filters,101,($page-1)*100); }
        catch(Throwable $e) { $this->failure($e); $rows=[]; }
        $this->page('movements',['rows'=>$rows,'filters'=>$filters,'items'=>$this->stockService->items(),'page_number'=>$page]);
    }

    public function import_pos()
    {
        if (!is_admin()) { access_denied('amani_stock'); return; }
        if ($this->input->method()==='post') {
            try {
                if ($this->input->post('confirm')!=='1') { throw new DomainException('invalid_input'); }
                $this->stockService->importPos(); set_alert('success',_l('amani_stock_imported'));
                redirect(admin_url('amani_stock/stock'));
            } catch(Throwable $e) { $this->failure($e); redirect(admin_url('amani_stock/import_pos')); }
        }
        $this->page('import_pos');
    }

    public function audit()
    {
        if (!is_admin()) { access_denied('amani_stock'); return; }
        $this->page('audit',['rows'=>$this->stockService->auditRows()]);
    }

    public function export($type='stock')
    {
        $this->guard('export');
        if (!in_array($type,['stock','movements'],true)) { show_404(); return; }
        $filters=$this->input->get() ?: [];
        if ($type==='stock') {
            $rows=$this->stockService->stock((int)($filters['warehouse_id'] ?? 0),($filters['alerts'] ?? '')==='1');
            $keys=['warehouse_code','warehouse_name','item_id','item_name','unit','quantity','average_cost','min_quantity','stock_value'];
        } else {
            try { $rows=$this->stockService->movements($filters,10001); }
            catch(Throwable $e) { $this->failure($e); redirect(admin_url('amani_stock/movements')); return; }
            if (count($rows)>10000) { set_alert('danger',_l('amani_stock_export_limit')); redirect(admin_url('amani_stock/movements')); return; }
            $keys=['id','document_id','kind','document_date','reference','warehouse_name','item_id','item_name','delta','unit_cost','quantity_after','created_by','created_at'];
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="amani-stock-' . $type . '-' . date('Ymd') . '.csv"');
        $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,$keys,';');
        foreach($rows as $row) {
            $values=[];
            foreach($keys as $key) {
                $value=(string)($row[$key] ?? '');
                // Neutralize spreadsheet formulas, including those hidden behind whitespace.
                if (preg_match('/^[\s]*[=+@-]/u',$value) && !is_numeric($value)) { $value="'" . $value; }
                $values[]=$value;
            }
            fputcsv($out,$values,';');
        }
        fclose($out); exit;
    }
}
