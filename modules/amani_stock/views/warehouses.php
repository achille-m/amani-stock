<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php if($can['warehouses']): ?><div class="panel_s"><div class="panel-body"><h4><?= _l('amani_stock_new_warehouse') ?></h4>
<?= form_open(admin_url('amani_stock/save_warehouse')) ?>
<div class="row"><div class="col-md-3"><?= render_input('code','amani_stock_code','','text',['required'=>true,'maxlength'=>30,'pattern'=>'[A-Za-z0-9_-]+']) ?></div><div class="col-md-5"><?= render_input('name','amani_stock_name','','text',['required'=>true,'maxlength'=>191]) ?></div><div class="col-md-4"><?= render_input('address','amani_stock_address','','text',['maxlength'=>4000]) ?></div></div>
<input type="hidden" name="active" value="1"><button class="btn btn-info"><?= _l('amani_stock_save') ?></button><?= form_close() ?></div></div><?php endif; ?>
<div class="panel_s"><div class="panel-body"><p class="text-muted"><?= _l('amani_stock_archive_help') ?></p>
<?php if(!$warehouses): ?><p><?= _l('amani_stock_empty') ?></p><?php endif; ?>
<?php foreach($warehouses as $w): ?>
<details class="as-warehouse"><summary><b><?= html_escape($w['code'].' · '.$w['name']) ?></b> <span class="label label-<?= $w['active']?'success':'default' ?>"><?= _l('amani_stock_'.($w['active']?'active':'inactive')) ?></span></summary>
<?php if($can['warehouses']): ?><?= form_open(admin_url('amani_stock/save_warehouse/'.$w['id'])) ?>
<div class="row"><div class="col-md-3"><?= render_input('code','amani_stock_code',$w['code'],'text',['required'=>true,'maxlength'=>30]) ?></div><div class="col-md-5"><?= render_input('name','amani_stock_name',$w['name'],'text',['required'=>true,'maxlength'=>191]) ?></div><div class="col-md-4"><?= render_input('address','amani_stock_address',$w['address'],'text',['maxlength'=>4000]) ?></div></div>
<label><input type="checkbox" name="active" value="1" <?= $w['active']?'checked':'' ?>> <?= _l('amani_stock_active') ?></label><br><button class="btn btn-default"><?= _l('amani_stock_save') ?></button><?= form_close() ?>
<?php else: ?><p><?= html_escape($w['address']) ?></p><?php endif; ?></details><?php endforeach; ?>
</div></div>
