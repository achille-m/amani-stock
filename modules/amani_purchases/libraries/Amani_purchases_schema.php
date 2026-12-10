<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Amani_purchases_schema
{
    public static function install($db, $prefix)
    {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) { throw new InvalidArgumentException('Invalid prefix'); }
        $tables = [
            'suppliers' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE,
                name VARCHAR(191) NOT NULL, contact VARCHAR(191) NOT NULL, email VARCHAR(191) NOT NULL,
                phone VARCHAR(50) NOT NULL, tax_number VARCHAR(100) NOT NULL, address TEXT NOT NULL,
                payment_days INT NOT NULL DEFAULT 30, active TINYINT NOT NULL DEFAULT 1,
                created_by INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL",
            'policies' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(20) NOT NULL,
                min_total DECIMAL(18,2) NOT NULL, approvers TEXT NOT NULL, currency VARCHAR(10) NOT NULL,
                UNIQUE KEY threshold (kind,min_total,currency)",
            'documents' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(20) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'draft', request_key CHAR(32) NOT NULL UNIQUE,
                source_id INT UNSIGNED NULL, supplier_id INT UNSIGNED NULL, supplier_snapshot TEXT NULL,
                title VARCHAR(191) NOT NULL, department VARCHAR(100) NOT NULL, needed_by DATE NOT NULL,
                notes TEXT NOT NULL, currency VARCHAR(10) NOT NULL, net DECIMAL(18,2) NOT NULL,
                tax DECIMAL(18,2) NOT NULL, total DECIMAL(18,2) NOT NULL, created_by INT NOT NULL,
                created_at DATETIME NOT NULL, submitted_at DATETIME NULL, approved_at DATETIME NULL,
                KEY status_kind (status,kind), KEY source_id (source_id)",
            'lines' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, document_id INT UNSIGNED NOT NULL,
                item_id INT NOT NULL, item_name VARCHAR(191) NOT NULL, unit VARCHAR(50) NOT NULL,
                quantity DECIMAL(18,4) NOT NULL, unit_price DECIMAL(18,4) NOT NULL, tax_rate DECIMAL(7,4) NOT NULL,
                net DECIMAL(18,2) NOT NULL, tax DECIMAL(18,2) NOT NULL, total DECIMAL(18,2) NOT NULL,
                received_qty DECIMAL(18,4) NOT NULL DEFAULT 0, billed_qty DECIMAL(18,4) NOT NULL DEFAULT 0,
                UNIQUE KEY document_item (document_id,item_id)",
            'approvals' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, document_id INT UNSIGNED NOT NULL,
                step INT NOT NULL, staff_id INT NOT NULL, staff_name VARCHAR(191) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'waiting', comment TEXT NULL, decided_at DATETIME NULL,
                UNIQUE KEY document_step (document_id,step), KEY staff_status (staff_id,status)",
            'receipts' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT UNSIGNED NOT NULL,
                request_key CHAR(32) NOT NULL UNIQUE, stock_document_id INT UNSIGNED NOT NULL UNIQUE,
                warehouse_id INT UNSIGNED NOT NULL, receipt_date DATE NOT NULL, reference VARCHAR(191) NOT NULL,
                notes TEXT NOT NULL, created_by INT NOT NULL, created_at DATETIME NOT NULL, KEY order_id (order_id)",
            'receipt_lines' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, receipt_id INT UNSIGNED NOT NULL,
                order_line_id INT UNSIGNED NOT NULL, quantity DECIMAL(18,4) NOT NULL,
                UNIQUE KEY receipt_line (receipt_id,order_line_id)",
            'invoices' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT UNSIGNED NOT NULL,
                supplier_id INT UNSIGNED NOT NULL, invoice_number VARCHAR(100) NOT NULL,
                invoice_date DATE NOT NULL, due_date DATE NOT NULL, currency VARCHAR(10) NOT NULL,
                net DECIMAL(18,2) NOT NULL, tax DECIMAL(18,2) NOT NULL, total DECIMAL(18,2) NOT NULL,
                paid DECIMAL(18,2) NOT NULL DEFAULT 0, notes TEXT NOT NULL,
                created_by INT NOT NULL, created_at DATETIME NOT NULL,
                UNIQUE KEY supplier_number (supplier_id,invoice_number), KEY order_id (order_id)",
            'invoice_lines' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, invoice_id INT UNSIGNED NOT NULL,
                order_line_id INT UNSIGNED NOT NULL, quantity DECIMAL(18,4) NOT NULL, unit_price DECIMAL(18,4) NOT NULL,
                net DECIMAL(18,2) NOT NULL, tax DECIMAL(18,2) NOT NULL, total DECIMAL(18,2) NOT NULL,
                UNIQUE KEY invoice_line (invoice_id,order_line_id)",
            'payments' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, invoice_id INT UNSIGNED NOT NULL,
                request_key CHAR(32) NOT NULL UNIQUE, amount DECIMAL(18,2) NOT NULL, payment_date DATE NOT NULL,
                method VARCHAR(30) NOT NULL, reference VARCHAR(191) NOT NULL, notes TEXT NOT NULL,
                created_by INT NOT NULL, created_at DATETIME NOT NULL, KEY invoice_id (invoice_id), UNIQUE KEY payment_reference (invoice_id,method,reference)",
            'audit' => "id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, entity VARCHAR(30) NOT NULL,
                entity_id INT UNSIGNED NOT NULL, action VARCHAR(30) NOT NULL, detail TEXT NOT NULL,
                staff_id INT NOT NULL, created_at DATETIME NOT NULL",
        ];
        foreach ($tables as $name=>$columns) {
            if (!$db->query('CREATE TABLE IF NOT EXISTS `' . $prefix . 'amani_purchases_' . $name . '` (' . $columns . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')) {
                throw new RuntimeException('Purchase schema installation failed');
            }
        }
    }
}
