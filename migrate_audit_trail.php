<?php
/**
 * Script Migrasi Audit Trail (SimpleAkunting v3.6)
 * Memperkaya tabel activity_logs agar mendukung pencatatan role, impersonation,
 * record_id, old_values, new_values, request metadata, dan indeks pencarian.
 */

if (!defined('DB_HOST')) {
    require_once __DIR__ . '/app/config.php';
}
if (!class_exists('Database')) {
    require_once __DIR__ . '/app/core/Database.php';
}

$db = isset($db) && $db instanceof Database ? $db : new Database();

try {
    echo "Memulai migrasi Audit Trail (activity_logs)...\n";

    // Pastikan tabel activity_logs ada
    $db->dbh->exec("
        CREATE TABLE IF NOT EXISTS `activity_logs` (
            `id` bigint(20) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(11) DEFAULT NULL,
            `user_id` int(11) DEFAULT NULL,
            `user_name` varchar(255) DEFAULT NULL,
            `user_role` varchar(100) DEFAULT NULL,
            `impersonated_by` varchar(255) DEFAULT NULL,
            `action` varchar(100) DEFAULT NULL,
            `module` varchar(50) DEFAULT NULL,
            `record_id` varchar(100) DEFAULT NULL,
            `description` text DEFAULT NULL,
            `old_values` longtext DEFAULT NULL,
            `new_values` longtext DEFAULT NULL,
            `ip_address` varchar(45) DEFAULT NULL,
            `request_method` varchar(10) DEFAULT NULL,
            `request_url` varchar(255) DEFAULT NULL,
            `user_agent` varchar(255) DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `tenant_id` (`tenant_id`),
            KEY `created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ");

    $columnsToAdd = [
        'user_role'       => "ADD COLUMN `user_role` VARCHAR(100) NULL DEFAULT NULL AFTER `user_name`",
        'impersonated_by' => "ADD COLUMN `impersonated_by` VARCHAR(255) NULL DEFAULT NULL AFTER `user_role`",
        'record_id'       => "ADD COLUMN `record_id` VARCHAR(100) NULL DEFAULT NULL AFTER `module`",
        'old_values'      => "ADD COLUMN `old_values` LONGTEXT NULL DEFAULT NULL AFTER `description`",
        'new_values'      => "ADD COLUMN `new_values` LONGTEXT NULL DEFAULT NULL AFTER `old_values`",
        'request_method'  => "ADD COLUMN `request_method` VARCHAR(10) NULL DEFAULT NULL AFTER `ip_address`",
        'request_url'     => "ADD COLUMN `request_url` VARCHAR(255) NULL DEFAULT NULL AFTER `request_method`",
        'user_agent'      => "ADD COLUMN `user_agent` VARCHAR(255) NULL DEFAULT NULL AFTER `request_url`",
    ];

    foreach ($columnsToAdd as $col => $alterSql) {
        $check = $db->dbh->query("SHOW COLUMNS FROM `activity_logs` LIKE '{$col}'")->fetch();
        if (!$check) {
            $db->dbh->exec("ALTER TABLE `activity_logs` {$alterSql}");
            echo "   ✓ Kolom '{$col}' ditambahkan ke activity_logs.\n";
        }
    }

    $indexesToAdd = [
        'idx_activity_tenant_created' => "CREATE INDEX `idx_activity_tenant_created` ON `activity_logs` (`tenant_id`, `created_at`)",
        'idx_activity_user'           => "CREATE INDEX `idx_activity_user` ON `activity_logs` (`user_id`)",
        'idx_activity_action'         => "CREATE INDEX `idx_activity_action` ON `activity_logs` (`action`)",
        'idx_activity_module'         => "CREATE INDEX `idx_activity_module` ON `activity_logs` (`module`)",
        'idx_activity_role'           => "CREATE INDEX `idx_activity_role` ON `activity_logs` (`user_role`)",
    ];

    foreach ($indexesToAdd as $idxName => $idxSql) {
        $idxCheck = $db->dbh->query("SHOW INDEX FROM `activity_logs` WHERE Key_name = '{$idxName}'")->fetch();
        if (!$idxCheck) {
            $db->dbh->exec($idxSql);
            echo "   ✓ Index '{$idxName}' dibuat pada activity_logs.\n";
        }
    }

    echo "✅ Migrasi Audit Trail selesai!\n";
} catch (Exception $e) {
    echo "❌ Error migrasi Audit Trail: " . $e->getMessage() . "\n";
}
