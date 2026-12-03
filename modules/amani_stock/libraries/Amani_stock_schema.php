<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Amani_stock_schema
{
    public static function install($db, $prefix)
    {
        if (!preg_match('/^[a-zA-Z0-9_]*$/D', $prefix)) {
            throw new RuntimeException('Invalid database prefix');
        }
        $tables = [
            'warehouses' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE,
                name VARCHAR(191) NOT NULL, address TEXT NULL, active TINYINT NOT NULL DEFAULT 1,
                created_by INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL",
            'balances' => "warehouse_id INT UNSIGNED NOT NULL, item_id INT NOT NULL,
                quantity DECIMAL(18,4) NOT NULL DEFAULT 0, average_cost DECIMAL(18,4) NOT NULL DEFAULT 0,
                min_quantity DECIMAL(18,4) NOT NULL DEFAULT 0, version INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (warehouse_id,item_id), KEY item_id (item_id)",
            'documents' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, request_key CHAR(32) NOT NULL UNIQUE,
                kind VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'draft',
                warehouse_id INT UNSIGNED NOT NULL, target_id INT UNSIGNED NULL,
                document_date DATE NOT NULL, reference VARCHAR(191) NOT NULL DEFAULT '', notes TEXT NOT NULL,
                created_by INT NOT NULL, created_at DATETIME NOT NULL, posted_by INT NULL, posted_at DATETIME NULL,
                cancelled_by INT NULL, cancelled_at DATETIME NULL, cancel_reason TEXT NULL,
                KEY warehouse_status (warehouse_id,status), KEY target_id (target_id)",
            'lines' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, document_id INT UNSIGNED NOT NULL,
                item_id INT NOT NULL, item_name VARCHAR(191) NOT NULL, unit VARCHAR(50) NOT NULL DEFAULT '',
                quantity DECIMAL(18,4) NOT NULL, unit_cost DECIMAL(18,4) NOT NULL DEFAULT 0,
                expected_quantity DECIMAL(18,4) NOT NULL DEFAULT 0, expected_version INT UNSIGNED NOT NULL DEFAULT 0,
                UNIQUE KEY document_item (document_id,item_id)",
            'movements' => "id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, document_id INT UNSIGNED NOT NULL,
                warehouse_id INT UNSIGNED NOT NULL, item_id INT NOT NULL, item_name VARCHAR(191) NOT NULL,
                delta DECIMAL(18,4) NOT NULL, unit_cost DECIMAL(18,4) NOT NULL,
                quantity_after DECIMAL(18,4) NOT NULL, average_cost_after DECIMAL(18,4) NOT NULL,
                created_by INT NOT NULL, created_at DATETIME NOT NULL,
                UNIQUE KEY document_stock (document_id,warehouse_id,item_id), KEY warehouse_item (warehouse_id,item_id)",
            'audit' => "id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, entity VARCHAR(30) NOT NULL,
                entity_id INT UNSIGNED NOT NULL, action VARCHAR(30) NOT NULL, detail TEXT NOT NULL,
                staff_id INT NOT NULL, created_at DATETIME NOT NULL",
            'imports' => "source VARCHAR(50) PRIMARY KEY, staff_id INT NOT NULL, created_at DATETIME NOT NULL",
        ];
        foreach ($tables as $name => $columns) {
            if (!$db->query('CREATE TABLE IF NOT EXISTS `' . $prefix . 'amani_stock_' . $name . '` (' . $columns . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')) {
                throw new RuntimeException('AMANI STOCK schema installation failed');
            }
        }
    }
}
