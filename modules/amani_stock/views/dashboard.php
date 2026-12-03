<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="as-kpis">
 <div><span><?= _l('amani_stock_warehouses') ?></span><strong><?= count(array_filter($warehouses,function($w){return $w['active'];})) ?></strong></div>
 <div><span><?= _l('amani_stock_stock_lines') ?></span><strong><?= count($rows) ?></strong></div>
 <div><span><?= _l('amani_stock_value') ?></span><strong><?= app_format_money($value,get_base_currency()) ?></strong></div>
 <div><span><?= _l('amani_stock_alerts') ?></span><strong><?= count($alerts) ?></strong></div>
</div>
<?php if($can['create']): ?><div class="as-actions no-print">
<?php foreach(['receipt','issue','transfer'] as $kind): ?><a class="btn btn-info" href="<?= admin_url('amani_stock/new_document?kind='.$kind) ?>"><?= _l('amani_stock_'.$kind) ?></a><?php endforeach; ?>
<a class="btn btn-default" href="<?= admin_url('amani_stock/inventory') ?>"><?= _l('amani_stock_inventory') ?></a>
</div><?php endif; ?>
<div class="panel_s"><div class="panel-body"><h4><?= _l('amani_stock_alerts') ?></h4>
<?php if(!$alerts): ?><p class="text-muted"><?= _l('amani_stock_no_alerts') ?></p><?php else: ?><div class="table-responsive"><table class="table"><thead><tr><th><?= _l('amani_stock_warehouse') ?></th><th><?= _l('amani_stock_item') ?></th><th><?= _l('amani_stock_quantity') ?></th><th><?= _l('amani_stock_minimum') ?></th></tr></thead><tbody>
<?php foreach($alerts as $r): ?><tr><td><?= html_escape($r['warehouse_name']) ?></td><td><?= html_escape($r['item_name'] ?? '#'.$r['item_id']) ?></td><td><?= html_escape($r['quantity']) ?></td><td><?= html_escape($r['min_quantity']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<a href="<?= admin_url('amani_stock/stock?alerts=1') ?>"><?= _l('amani_stock_view_stock') ?></a></div></div>
<div class="panel_s"><div class="panel-body"><h4><?= _l('amani_stock_recent') ?></h4>
<?php $documents=$recent; $page_number=1; $compact=true; $this->load->view('amani_stock/documents',['documents'=>$documents,'page_number'=>1,'compact'=>true]); ?>
</div></div>
