<?php defined('BASEPATH') or exit('No direct script access allowed'); init_head(); ?>
<link rel="stylesheet" href="<?= module_dir_url('amani_purchases','assets/purchases.css') ?>">
<div id="wrapper"><div class="content ap"><div class="ap-heading"><div><span class="ap-eyebrow">AMANI ACHATS</span><h2><?= _l('ap_'.$page) ?></h2></div><span class="label label-default"><?= html_escape($currency) ?></span></div>
<nav class="ap-nav no-print" aria-label="AMANI ACHATS"><?php foreach(['dashboard'=>'','suppliers'=>'suppliers','requests'=>'documents/request','orders'=>'documents/order','invoices'=>'invoices'] as $label=>$route): ?><a href="<?= admin_url('amani_purchases/'.$route) ?>"><?= _l('ap_'.$label) ?></a><?php endforeach; ?><?php if(is_admin()): ?><a href="<?= admin_url('amani_purchases/policies') ?>"><?= _l('ap_policies') ?></a><a href="<?= admin_url('amani_purchases/audit') ?>"><?= _l('ap_audit') ?></a><?php endif; ?></nav>
<?php $this->load->view('amani_purchases/'.$page); ?></div></div>
<?php init_tail(); ?><script src="<?= module_dir_url('amani_purchases','assets/purchases.js') ?>"></script></body></html>
