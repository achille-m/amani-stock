<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once __DIR__.'/libraries/Amani_purchases_schema.php';
$CI=&get_instance();
Amani_purchases_schema::install($CI->db,db_prefix());
