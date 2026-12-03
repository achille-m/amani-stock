<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="panel_s"><div class="panel-body"><h4><?= _l('amani_stock_import_pos') ?></h4><div class="alert alert-warning"><?= _l('amani_stock_import_warning') ?></div>
<ol><li><?= _l('amani_stock_import_step1') ?></li><li><?= _l('amani_stock_import_step2') ?></li><li><?= _l('amani_stock_import_step3') ?></li></ol>
<?= form_open(admin_url('amani_stock/import_pos'),['class'=>'as-confirm','data-confirm'=>_l('amani_stock_confirm_import')]) ?>
<label><input type="checkbox" name="confirm" value="1" required> <?= _l('amani_stock_import_confirm') ?></label><br><button class="btn btn-info"><?= _l('amani_stock_import_start') ?></button><?= form_close() ?>
</div></div>
