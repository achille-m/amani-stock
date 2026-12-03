<?php
defined('BASEPATH') or exit('No direct script access allowed');
/*
Module Name: AMANI STOCK
Description: Entrepôts, entrées, sorties, transferts et inventaires pour Perfex CRM.
Version: 1.0.0
Requires at least: 3.4.1
*/

define('AMANI_STOCK_MODULE_NAME', 'amani_stock');
register_activation_hook(AMANI_STOCK_MODULE_NAME, 'amani_stock_activate');
register_language_files(AMANI_STOCK_MODULE_NAME, [AMANI_STOCK_MODULE_NAME]);
hooks()->add_action('admin_init', 'amani_stock_register');

function amani_stock_activate()
{
    require __DIR__ . '/install.php';
}

function amani_stock_register()
{
    $caps=[];
    foreach (['view','create','approve','warehouses','export'] as $cap) {
        $caps[$cap]=_l('amani_stock_permission_' . $cap);
    }
    register_staff_capabilities('amani_stock',['capabilities'=>$caps],'AMANI STOCK');
    if (is_admin() || has_permission('amani_stock','','view')) {
        $CI=&get_instance();
        $CI->app_menu->add_sidebar_menu_item('amani-stock',[
            'name'=>'AMANI STOCK','href'=>admin_url('amani_stock'),
            'icon'=>'fa fa-cubes','position'=>35,
        ]);
    }
}
