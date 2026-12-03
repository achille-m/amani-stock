<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="panel_s"><div class="panel-body"><p><?= _l('amani_stock_inventory_help') ?></p>
<form method="get" class="as-actions"><label><?= _l('amani_stock_warehouse') ?><select name="warehouse_id" class="form-control" required><option value=""><?= _l('amani_stock_choose') ?></option><?php foreach($warehouses as $w): if(!$w['active'])continue; ?><option value="<?= $w['id'] ?>" <?= $warehouse_id==$w['id']?'selected':'' ?>><?= html_escape($w['name']) ?></option><?php endforeach; ?></select></label><button class="btn btn-default"><?= _l('amani_stock_load') ?></button></form>
<?php if($warehouse_id && $rows): ?>
<?= form_open(admin_url('amani_stock/create_document'),['id'=>'as-inventory-form','data-line-limit'=>_l('amani_stock_line_limit')]) ?>
<input type="hidden" name="kind" value="inventory"><input type="hidden" name="request_key" value="<?= $request_key ?>"><input type="hidden" name="warehouse_id" value="<?= $warehouse_id ?>">
<?= render_input('document_date','amani_stock_date',date('Y-m-d'),'date',['required'=>true,'max'=>date('Y-m-d')]) ?>
<div class="as-actions"><input type="search" class="form-control" id="as-item-search" placeholder="<?= _l('amani_stock_search') ?>" aria-label="<?= _l('amani_stock_search') ?>"><button type="button" class="btn btn-default as-print"><?= _l('amani_stock_print') ?></button></div>
<div class="table-responsive"><table class="table"><thead><tr><?php foreach(['item','unit','system_quantity','counted','difference','unit_cost'] as $k): ?><th><?= _l('amani_stock_'.$k) ?></th><?php endforeach; ?></tr></thead><tbody id="as-counts">
<?php foreach($rows as $n=>$r): ?><tr data-quantity="<?= html_escape($r['quantity']) ?>">
<td><?= html_escape($r['item_name']) ?><input type="hidden" name="lines[<?= $n ?>][item_id]" value="<?= $r['item_id'] ?>"><input type="hidden" name="lines[<?= $n ?>][expected_version]" value="<?= $r['version'] ?>"><input type="hidden" name="lines[<?= $n ?>][expected_quantity]" value="<?= html_escape($r['quantity']) ?>"></td>
<td><?= html_escape($r['unit']) ?></td><td><?= html_escape($r['quantity']) ?></td><td><input name="lines[<?= $n ?>][quantity]" type="number" class="form-control as-count" min="0" max="100000000" step="0.0001" aria-label="<?= _l('amani_stock_counted') ?>"></td><td class="as-difference">—</td>
<td><input name="lines[<?= $n ?>][unit_cost]" type="number" class="form-control" min="0" max="100000000" step="0.0001" value="<?= html_escape($r['average_cost']) ?>" <?= $r['quantity']>0?'readonly':'' ?> aria-label="<?= _l('amani_stock_unit_cost') ?>"></td></tr><?php endforeach; ?></tbody></table></div>
<?= render_input('reference','amani_stock_reference','','text',['maxlength'=>191]) ?><?= render_textarea('notes','amani_stock_notes','',['required'=>true,'maxlength'=>4000]) ?>
<input type="hidden" name="form_complete" value="1"><button class="btn btn-info no-print"><?= _l('amani_stock_save_draft') ?></button><?= form_close() ?>
<?php elseif($warehouse_id): ?><p><?= _l('amani_stock_setup_first') ?></p><?php endif; ?></div></div>
