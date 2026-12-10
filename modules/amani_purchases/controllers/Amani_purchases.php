<?php
defined('BASEPATH') or exit('No direct script access allowed');
class Amani_purchases extends AdminController
{
    private $purchases;
    public function __construct()
    {
        parent::__construct(); $this->guard('view');
        require_once __DIR__.'/../libraries/Amani_purchases_service.php';
        $this->purchases=new Amani_purchases_service(['db'=>$this->db,'prefix'=>db_prefix(),'staff_id'=>get_staff_user_id(),'currency'=>get_base_currency()->name,'stock_active'=>isset($this->app_modules) && $this->app_modules->is_active('amani_stock')]);
    }
    private function guard($cap,$post=false)
    {
        if (($cap==='admin' && !is_admin()) || ($cap!=='admin' && !is_admin() && !has_permission('amani_purchases','',$cap))) { access_denied('amani_purchases'); exit; }
        if ($post && $this->input->method()!=='post') { show_error('Method not allowed',405); exit; }
    }
    private function page($page,$data=[])
    {
        $data['page']=$page; $data['title']='AMANI ACHATS — '._l('ap_'.$page);
        $data['currency']=get_base_currency()->name; $data['actor']=(int)get_staff_user_id();
        $data['can']=[];
        foreach(['request','order','approve','receive','suppliers','invoice','payment'] as $cap) { $data['can'][$cap]=is_admin() || has_permission('amani_purchases','',$cap); }
        $this->load->view('amani_purchases/layout',$data);
    }
    private function failure($e)
    {
        $known=['invalid_input','invalid_number','invalid_date','invalid_email','invalid_approver','invalid_lines','invalid_item','not_owner','not_found','invalid_supplier','currency_changed','request_not_approved','already_ordered','request_mismatch','invalid_status','no_policy','self_approval','not_current_approver','stock_upgrade','order_not_approved','over_receipt','over_invoice','duplicate_invoice','invoice_mismatch','overpayment','duplicate_payment'];
        $key=in_array($e->getMessage(),$known,true)?$e->getMessage():'database_error';
        if ($key==='database_error') { log_message('error','AMANI ACHATS: '.$e->getMessage()); }
        set_alert('danger',_l('ap_error_'.$key));
    }
    private function doc($id)
    {
        try { return $this->purchases->document($id); }
        catch(DomainException $e) { show_404(); exit; }
    }
    public function index()
    {
        $this->page('dashboard',['stats'=>$this->purchases->stats(),'requests'=>$this->purchases->documents('request',1,true),'orders'=>$this->purchases->documents('order',1,true),'stock_ready'=>$this->purchases->stockReady()]);
    }
    public function suppliers()
    {
        $this->page('suppliers',['suppliers'=>$this->purchases->suppliers()]);
    }
    public function save_supplier($id=0)
    {
        $this->guard('suppliers',true);
        try { $this->purchases->saveSupplier($this->input->post(),$id); set_alert('success',_l('ap_saved')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_purchases/suppliers'));
    }
    public function policies()
    {
        $this->guard('admin');
        $this->page('policies',['policies'=>$this->purchases->policies(),'staff'=>$this->purchases->staffList()]);
    }
    public function save_policy()
    {
        $this->guard('admin',true);
        try { $this->purchases->savePolicy($this->input->post());set_alert('success',_l('ap_saved')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_purchases/policies'));
    }
    public function documents($kind='request')
    {
        if (!in_array($kind,['request','order'],true)) { show_404();return; }
        $page=max(1,(int)$this->input->get('page'));
        $this->page('documents',['kind'=>$kind,'documents'=>$this->purchases->documents($kind,$page),'page_number'=>$page]);
    }
    public function form($kind='request',$source=0)
    {
        if (!in_array($kind,['request','order'],true)) { show_404();return; }
        $this->guard($kind);
        $original=$kind==='order'?$this->doc($source):null;
        if ($original && ($original['kind']!=='request' || $original['status']!=='approved')) { show_404();return; }
        $this->page('form',['kind'=>$kind,'source'=>$original,'edit'=>null,'items'=>$this->purchases->items(),'suppliers'=>$this->purchases->suppliers(),'request_key'=>bin2hex(random_bytes(16))]);
    }
    public function edit($id)
    {
        $doc=$this->doc($id);$this->guard($doc['kind']);
        if ((int)$doc['created_by']!==(int)get_staff_user_id() || !in_array($doc['status'],['draft','rejected'],true)) { access_denied('amani_purchases');return; }
        $this->page('form',['kind'=>$doc['kind'],'source'=>null,'edit'=>$doc,'items'=>$this->purchases->items(),'suppliers'=>$this->purchases->suppliers(),'request_key'=>bin2hex(random_bytes(16))]);
    }
    public function save_document($id=0)
    {
        $data=$this->input->post();
        $kind=$id?$this->doc($id)['kind']:($data['kind']??'');
        if (!in_array($kind,['request','order'],true)) { show_404();return; }
        $this->guard($kind,true);
        try {
            if (($data['form_complete']??'')!=='1') { throw new DomainException('invalid_input'); }
            if ($id) { $this->purchases->revise($id,$data); }
            else { $id=$this->purchases->createDocument($data); }
            redirect(admin_url('amani_purchases/document/'.(int)$id));
        } catch(Throwable $e) {
            $this->failure($e);
            // Preserve ordinary scalar form values; do not render malformed nested fields.
            if (is_array($data)) { $this->session->set_flashdata('ap_form',$data); }
            $route=$id?'edit/'.(int)$id:'form/'.$kind.($kind==='order'?'/'.(int)($data['source_id']??0):'');
            redirect(admin_url('amani_purchases/'.$route));
        }
    }
    public function document($id)
    {
        $this->page('document',['doc'=>$this->doc($id)]);
    }
    public function submit($id)
    {
        $doc=$this->doc($id);$this->guard($doc['kind'],true);
        try { $this->purchases->submit($id);set_alert('success',_l('ap_submitted')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_purchases/document/'.(int)$id));
    }
    public function decide($id)
    {
        $this->guard('approve',true);
        try { $this->purchases->decide($id,$this->input->post('decision'),$this->input->post('comment')??'');set_alert('success',_l('ap_saved')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_purchases/document/'.(int)$id));
    }
    public function cancel($id)
    {
        $doc=$this->doc($id);$this->guard($doc['kind'],true);
        try { $this->purchases->cancel($id,$this->input->post('reason'));set_alert('success',_l('ap_saved')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_purchases/document/'.(int)$id));
    }
    public function receive($id)
    {
        $this->guard('receive');$doc=$this->doc($id);
        if ($doc['kind']!=='order' || $doc['status']!=='approved') { show_404();return; }
        $this->page('receive',['doc'=>$doc,'warehouses'=>$this->purchases->warehouses(),'stock_ready'=>$this->purchases->stockReady(),'request_key'=>bin2hex(random_bytes(16))]);
    }
    public function save_receipt($id)
    {
        $this->guard('receive',true);
        try {
            if ($this->input->post('form_complete')!=='1') { throw new DomainException('invalid_input'); }
            $this->purchases->receive($id,$this->input->post());set_alert('success',_l('ap_received'));
        } catch(Throwable $e) { $this->failure($e);redirect(admin_url('amani_purchases/receive/'.(int)$id)); }
        redirect(admin_url('amani_purchases/document/'.(int)$id));
    }
    public function invoices()
    {
        $page=max(1,(int)$this->input->get('page'));
        $this->page('invoices',['invoices'=>$this->purchases->invoices($page),'page_number'=>$page]);
    }
    public function new_invoice($id)
    {
        $this->guard('invoice');$doc=$this->doc($id);
        if ($doc['kind']!=='order' || $doc['status']!=='approved') { show_404();return; }
        $this->page('invoice_form',['doc'=>$doc]);
    }
    public function save_invoice($id)
    {
        $this->guard('invoice',true);
        try {
            if ($this->input->post('form_complete')!=='1') { throw new DomainException('invalid_input'); }
            $invoice=$this->purchases->addInvoice($id,$this->input->post());
            redirect(admin_url('amani_purchases/invoice/'.(int)$invoice));
        } catch(Throwable $e) { $this->failure($e);redirect(admin_url('amani_purchases/new_invoice/'.(int)$id)); }
    }
    public function invoice($id)
    {
        try { $invoice=$this->purchases->invoice($id); }
        catch(DomainException $e) { show_404();return; }
        $this->page('invoice',['invoice'=>$invoice,'request_key'=>bin2hex(random_bytes(16))]);
    }
    public function payment($id)
    {
        $this->guard('payment',true);
        try { $this->purchases->recordPayment($id,$this->input->post());set_alert('success',_l('ap_saved')); }
        catch(Throwable $e) { $this->failure($e); }
        redirect(admin_url('amani_purchases/invoice/'.(int)$id));
    }
    public function audit()
    {
        $this->guard('admin');$this->page('audit',['rows'=>$this->purchases->auditRows()]);
    }
}
