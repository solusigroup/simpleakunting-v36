<?php

class Logger {
    private static $db;
    private static $schemaChecked = false;
    private static $hasExtendedSchema = true;

    public static function init($db) {
        self::$db = $db;
    }

    /**
     * Memastikan tabel activity_logs memiliki kolom audit trail yang lengkap secara idempoten.
     */
    public static function ensureSchema() {
        if (!self::$db || self::$schemaChecked) {
            return self::$hasExtendedSchema;
        }
        self::$schemaChecked = true;

        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_audit_schema_ready'])) {
            self::$hasExtendedSchema = true;
            return true;
        }

        try {
            $check = self::$db->dbh->query("SHOW COLUMNS FROM `activity_logs` LIKE 'new_values'")->fetch();
            if ($check) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['_audit_schema_ready'] = true;
                }
                self::$hasExtendedSchema = true;
                return true;
            }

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
                $colExists = self::$db->dbh->query("SHOW COLUMNS FROM `activity_logs` LIKE '{$col}'")->fetch();
                if (!$colExists) {
                    self::$db->dbh->exec("ALTER TABLE `activity_logs` {$alterSql}");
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
                $idxExists = self::$db->dbh->query("SHOW INDEX FROM `activity_logs` WHERE Key_name = '{$idxName}'")->fetch();
                if (!$idxExists) {
                    self::$db->dbh->exec($idxSql);
                }
            }

            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['_audit_schema_ready'] = true;
            }
            self::$hasExtendedSchema = true;
        } catch (Exception $e) {
            self::$hasExtendedSchema = false;
        }

        return self::$hasExtendedSchema;
    }

    /**
     * Menghapus / menyamarkan field sensitif sebelum disimpan ke audit log.
     */
    public static function sanitizeData($data) {
        if ($data === null || $data === '') {
            return null;
        }

        if (is_string($data)) {
            $decoded = json_decode($data, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
            } else {
                return mb_substr($data, 0, 65000, 'UTF-8');
            }
        }

        if (!is_array($data)) {
            return (string)$data;
        }

        $clean = self::sanitizeDataArray($data);
        $encoded = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $encoded !== false ? $encoded : null;
    }

    private static function sanitizeDataArray(array $data) {
        $sensitiveKeys = ['password', 'password_hash', 'pass', 'pwd', 'csrf_token', 'remember_token', 'secret', 'token'];
        $clean = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string)$key);
            $isSensitive = false;
            foreach ($sensitiveKeys as $sk) {
                if (strpos($lowerKey, $sk) !== false) {
                    $isSensitive = true;
                    break;
                }
            }
            if ($isSensitive) {
                $clean[$key] = ($value !== '' && $value !== null) ? '***REDACTED***' : '';
            } elseif (is_array($value)) {
                $clean[$key] = self::sanitizeDataArray($value);
            } else {
                $clean[$key] = $value;
            }
        }
        return $clean;
    }

    /**
     * Mencatat aktivitas ke dalam database (mendukung metadata lengkap untuk Audit Trail).
     *
     * @param string $action      Kode aksi (misal: LOGIN, CREATE, UPDATE, DELETE)
     * @param string $module      Nama modul (misal: Authentication, Jurnal, Penjualan, Users)
     * @param string $description Deskripsi ringkas yang mudah dibaca manusia
     * @param array  $options     Opsional: tenant_id, user_id, user_name, user_role, impersonated_by,
     *                            record_id, old_values, new_values
     */
    public static function log($action, $module, $description = '', $options = []) {
        if (!self::$db) return;

        $user = Auth::user();
        $tenant_id = array_key_exists('tenant_id', $options) ? $options['tenant_id'] : ($user['tenant_id'] ?? null);
        $user_id   = array_key_exists('user_id', $options) ? $options['user_id'] : ($user['id'] ?? null);
        $user_name = array_key_exists('user_name', $options) ? $options['user_name'] : ($user['name'] ?? 'System');
        $user_role = array_key_exists('user_role', $options) ? $options['user_role'] : ($user['role'] ?? 'System');

        $impersonated_by = $options['impersonated_by'] ?? null;
        if ($impersonated_by === null && !empty($user['impersonating']) && !empty($_SESSION['original_user']['name'])) {
            $impersonated_by = $_SESSION['original_user']['name'];
        }

        $record_id  = isset($options['record_id']) && $options['record_id'] !== '' ? mb_substr((string)$options['record_id'], 0, 100, 'UTF-8') : null;
        $old_values = array_key_exists('old_values', $options) ? self::sanitizeData($options['old_values']) : null;
        $new_values = array_key_exists('new_values', $options) ? self::sanitizeData($options['new_values']) : null;

        $ip = class_exists('RateLimiter') ? RateLimiter::getClientIp() : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $ip = mb_substr((string)$ip, 0, 45, 'UTF-8');

        $request_method = mb_substr((string)($_SERVER['REQUEST_METHOD'] ?? 'CLI'), 0, 10, 'UTF-8');
        $request_url    = mb_substr((string)($_SERVER['REQUEST_URI'] ?? ''), 0, 255, 'UTF-8');
        $user_agent     = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255, 'UTF-8');

        $hasExtended = self::ensureSchema();

        try {
            if ($hasExtended) {
                $query = "INSERT INTO activity_logs 
                          (tenant_id, user_id, user_name, user_role, impersonated_by, action, module, record_id, description, old_values, new_values, ip_address, request_method, request_url, user_agent) 
                          VALUES 
                          (:tenant_id, :user_id, :user_name, :user_role, :impersonated_by, :action, :module, :record_id, :description, :old_values, :new_values, :ip, :request_method, :request_url, :user_agent)";
                self::$db->query($query);
                self::$db->bind('tenant_id', $tenant_id);
                self::$db->bind('user_id', $user_id);
                self::$db->bind('user_name', $user_name);
                self::$db->bind('user_role', $user_role);
                self::$db->bind('impersonated_by', $impersonated_by);
                self::$db->bind('action', strtoupper(mb_substr((string)$action, 0, 100, 'UTF-8')));
                self::$db->bind('module', mb_substr((string)$module, 0, 50, 'UTF-8'));
                self::$db->bind('record_id', $record_id);
                self::$db->bind('description', $description);
                self::$db->bind('old_values', $old_values);
                self::$db->bind('new_values', $new_values);
                self::$db->bind('ip', $ip);
                self::$db->bind('request_method', $request_method);
                self::$db->bind('request_url', $request_url);
                self::$db->bind('user_agent', $user_agent);
                self::$db->execute();
            } else {
                $query = "INSERT INTO activity_logs (tenant_id, user_id, user_name, action, module, description, ip_address) 
                          VALUES (:tenant_id, :user_id, :user_name, :action, :module, :description, :ip)";
                self::$db->query($query);
                self::$db->bind('tenant_id', $tenant_id);
                self::$db->bind('user_id', $user_id);
                self::$db->bind('user_name', $user_name);
                self::$db->bind('action', strtoupper(mb_substr((string)$action, 0, 100, 'UTF-8')));
                self::$db->bind('module', mb_substr((string)$module, 0, 50, 'UTF-8'));
                self::$db->bind('description', $description);
                self::$db->bind('ip', $ip);
                self::$db->execute();
            }
        } catch (Exception $e) {
            // Silently fail if logging fails to avoid breaking main transaction
        }
    }

    /**
     * Mencatat percobaan login gagal untuk keperluan audit keamanan.
     */
    public static function logFailedLogin($username, $reason, $userRecord = null, $tenantId = null) {
        self::log(
            'LOGIN_FAILED',
            'Authentication',
            $reason,
            [
                'tenant_id' => $tenantId ?? ($userRecord['tenant_id'] ?? null),
                'user_id'   => $userRecord['id_user'] ?? null,
                'user_name' => $username !== '' ? $username : 'Unknown',
                'user_role' => $userRecord['role'] ?? 'Guest',
                'new_values' => [
                    'username' => $username,
                    'login_type' => $_POST['login_type'] ?? 'tenant',
                    'tenant_code' => $_POST['tenant_code'] ?? null,
                    'reason' => $reason
                ]
            ]
        );
    }
}
