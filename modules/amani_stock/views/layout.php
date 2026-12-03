<?php defined('BASEPATH') or exit('No direct script access allowed'); init_head(); ?>
<link rel="stylesheet" href="<?= module_dir_url('amani_stock','assets/stock.css') ?>">
<div id="wrapper"><div class="content amani-stock">
  <div class="as-heading"><div><span class="as-eyebrow">AMANI STOCK</span><h2><?= html_escape(_l('amani_stock_'.$page)) ?></h2></div><span class="label label-default">Perfex CRM</span></div>
  <nav class="as-nav no-print" aria-label="AMANI STOCK">
  <?php foreach(['dashboard'=>'','stock'=>'stock','documents'=>'documents','movements'=>'movements','warehouses'=>'warehouses'] as $label=>$route): ?>
    <a class="<?= $page===$label ? 'active':'' ?>" href="<?= admin_url('amani_stock/'.$route) ?>"><?= _l('amani_stock_'.$label) ?></a>
  <?php endforeach; if($can['create']): ?><a href="<?= admin_url('amani_stock/inventory') ?>"><?= _l('amani_stock_inventory') ?></a><?php endif; ?>
  <?php if(is_admin()): ?><a href="<?= admin_url('amani_stock/import_pos') ?>"><?= _l('amani_stock_import_pos') ?></a><a href="<?= admin_url('amani_stock/audit') ?>"><?= _l('amani_stock_audit') ?></a><?php endif; ?>
  </nav>
  <?php $this->load->view('amani_stock/'.$page); ?>
</div></div>
<?php init_tail(); ?>
<script src="<?= module_dir_url('amani_stock','assets/stock.js') ?>"></script>
</body></html>
