<?php
defined('BASEPATH') or exit('No direct script access allowed');
/*
Module Name: AMANI ACHATS
Description: Fournisseurs, demandes, validations, commandes, réceptions et factures fournisseurs.
Version: 1.0.0
Requires at least: 3.4.1
*/
define('AMANI_PURCHASES_MODULE_NAME','amani_purchases');
register_activation_hook(AMANI_PURCHASES_MODULE_NAME,'amani_purchases_activate');
register_language_files(AMANI_PURCHASES_MODULE_NAME,[AMANI_PURCHASES_MODULE_NAME]);
hooks()->add_action('admin_init','amani_purchases_register');
function amani_purchases_activate() { require __DIR__.'/install.php'; }
function amani_purchases_register()
{
    $caps=[];
    foreach(['view','request','order','approve','receive','suppliers','invoice','payment'] as $cap) { $caps[$cap]=_l('ap_permission_'.$cap); }
    register_staff_capabilities('amani_purchases',['capabilities'=>$caps],'AMANI ACHATS');
    if (is_admin() || has_permission('amani_purchases','','view')) {
        $CI=&get_instance();
        $CI->app_menu->add_sidebar_menu_item('amani-purchases',['name'=>'AMANI ACHATS','href'=>admin_url('amani_purchases'),'icon'=>'fa fa-shopping-cart','position'=>36]);
    }
}
