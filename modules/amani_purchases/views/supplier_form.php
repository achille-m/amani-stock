<?php defined('BASEPATH') or exit('No direct script access allowed'); $s=$supplier??[]; ?>
<?= form_open(admin_url('amani_purchases/save_supplier/'.(int)($s['id']??0))) ?><div class="row">
<?php foreach(['code'=>30,'name'=>191,'contact'=>191,'email'=>191,'phone'=>50,'tax_number'=>100] as $field=>$max): ?><div class="col-md-4"><?= render_input($field,'ap_'.$field,$s[$field]??'',$field==='email'?'email':'text',array_merge(['maxlength'=>$max],in_array($field,['code','name'])?['required'=>true]:[])) ?></div><?php endforeach; ?></div>
<?= render_textarea('address','ap_address',$s['address']??'',['maxlength'=>4000]) ?><?= render_input('payment_days','ap_payment_days',$s['payment_days']??30,'number',['required'=>true,'min'=>0,'max'=>365,'step'=>1]) ?>
<label><input name="active" type="checkbox" value="1" <?= !isset($s['active'])||$s['active']?'checked':'' ?>> <?= _l('ap_active') ?></label><br><button class="btn btn-info"><?= _l('ap_save') ?></button><?= form_close() ?>
