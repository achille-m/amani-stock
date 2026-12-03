<?php defined('BASEPATH') or exit('No direct script access allowed'); $old=$this->session->flashdata('amani_stock_form') ?: []; $formLines=$old['lines'] ?? [['item_id'=>'','quantity'=>'','unit_cost'=>'']]; ?>
<div class="panel_s"><div class="panel-body"><h4><?= _l('amani_stock_'.$kind) ?></h4><p class="text-muted"><?= _l('amani_stock_draft_help') ?></p>
<?php if(!$items || !array_filter($warehouses,function($w){return $w['active'];})): ?><div class="alert alert-info"><?= _l('amani_stock_setup_first') ?></div><?php else: ?>
<?= form_open(admin_url('amani_stock/create_document'),['id'=>'as-document-form']) ?>
<input type="hidden" name="kind" value="<?= html_escape($kind) ?>"><input type="hidden" name="request_key" value="<?= html_escape($old['request_key'] ?? $request_key) ?>">
<div class="row"><div class="col-md-4"><label><?= _l('amani_stock_warehouse') ?></label><select name="warehouse_id" class="form-control" required><?php foreach($warehouses as $w): if(!$w['active'])continue; ?><option value="<?= $w['id'] ?>" <?= ($old['warehouse_id'] ?? '')==$w['id']?'selected':'' ?>><?= html_escape($w['name']) ?></option><?php endforeach; ?></select></div>
<?php if($kind==='transfer'): ?><div class="col-md-4"><label><?= _l('amani_stock_target') ?></label><select name="target_id" class="form-control" required><option value=""><?= _l('amani_stock_choose') ?></option><?php foreach($warehouses as $w): if(!$w['active'])continue; ?><option value="<?= $w['id'] ?>" <?= ($old['target_id'] ?? '')==$w['id']?'selected':'' ?>><?= html_escape($w['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="col-md-4"><?= render_input('document_date','amani_stock_date',$old['document_date'] ?? date('Y-m-d'),'date',['required'=>true,'max'=>date('Y-m-d')]) ?></div></div>
<?= render_input('reference','amani_stock_reference',$old['reference'] ?? '','text',['maxlength'=>191]) ?>
<div class="table-responsive"><table class="table"><thead><tr><th><?= _l('amani_stock_item') ?></th><th><?= _l('amani_stock_quantity') ?></th><?php if($kind==='receipt'): ?><th><?= _l('amani_stock_unit_cost') ?></th><?php endif; ?><th></th></tr></thead><tbody id="as-lines">
<?php foreach($formLines as $n=>$line): ?><tr>
<td><select name="lines[<?= (int)$n ?>][item_id]" class="form-control" required><option value=""><?= _l('amani_stock_choose') ?></option><?php foreach($items as $i): ?><option value="<?= $i['id'] ?>" <?= ($line['item_id'] ?? '')==$i['id']?'selected':'' ?>><?= html_escape($i['description'].' · '.$i['unit']) ?></option><?php endforeach; ?></select></td>
<td><input type="number" class="form-control" name="lines[<?= (int)$n ?>][quantity]" min="0.0001" max="100000000" step="0.0001" value="<?= html_escape($line['quantity'] ?? '') ?>" required></td>
<?php if($kind==='receipt'): ?><td><input type="number" class="form-control" name="lines[<?= (int)$n ?>][unit_cost]" min="0" max="100000000" step="0.0001" value="<?= html_escape($line['unit_cost'] ?? '') ?>" required></td><?php endif; ?>
<td><button type="button" class="btn btn-default as-remove" aria-label="<?= _l('amani_stock_remove') ?>">×</button></td></tr><?php endforeach; ?>
</tbody></table></div><button type="button" id="as-add-line" class="btn btn-default"><?= _l('amani_stock_add_line') ?></button>
<?= render_textarea('notes','amani_stock_notes',$old['notes'] ?? '',['required'=>true,'maxlength'=>4000]) ?>
<input type="hidden" name="form_complete" value="1"><button class="btn btn-info"><?= _l('amani_stock_save_draft') ?></button><?= form_close() ?><?php endif; ?></div></div>
