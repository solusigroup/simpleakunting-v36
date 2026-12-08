<?php

class Auth {
    private static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Menghasilkan atau mengambil CSRF token dari session.
     */
    public static function getCsrfToken() {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Memvalidasi token CSRF dengan token yang tersimpan di session.
     */
    public static function validateCsrfToken($token = null) {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        }
        if (empty($token) || !is_string($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Menyimpan data pengguna ke dalam session setelah login berhasil.
     * Pastikan kita konsisten menggunakan 'user_name' sebagai kunci sesi.
     */
    public static function setUser($user, $permissions = []) {
        self::startSession();
        session_regenerate_id(true);
        unset($_SESSION['flash']); // Bersihkan notifikasi error/flash sebelumnya
        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['tenant_id'] = $user['tenant_id'] ?? null;
        $_SESSION['tenant_name'] = $user['tenant_name'] ?? null;
        $_SESSION['database_type'] = $user['database_type'] ?? 'dagang';
        $_SESSION['user_name'] = $user['nama_user'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_role_id'] = $user['role_id'] ?? null;
        $_SESSION['kluster_wilayah_id'] = $user['kluster_wilayah_id'] ?? null;
        $_SESSION['kluster_wilayah_nama'] = $user['kluster_wilayah_nama'] ?? null;
        $_SESSION['user_permissions'] = $permissions;
    }

    /**
     * Fitur Impersonation (Login sebagai user lain)
     */
    public static function impersonate($user, $permissions = []) {
        self::startSession();
        // Simpan identitas Superadmin asli agar bisa balik
        if (!isset($_SESSION['original_user'])) {
            $_SESSION['original_user'] = [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'role' => $_SESSION['user_role'],
                'kluster_wilayah_id' => $_SESSION['kluster_wilayah_id'] ?? null,
                'kluster_wilayah_nama' => $_SESSION['kluster_wilayah_nama'] ?? null
            ];
        }
        
        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['tenant_id'] = $user['tenant_id'] ?? null;
        $_SESSION['tenant_name'] = $user['tenant_name'] ?? null;
        $_SESSION['database_type'] = $user['database_type'] ?? 'dagang';
        $_SESSION['user_name'] = $user['nama_user'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_role_id'] = $user['role_id'] ?? null;
        $_SESSION['kluster_wilayah_id'] = $user['kluster_wilayah_id'] ?? null;
        $_SESSION['kluster_wilayah_nama'] = $user['kluster_wilayah_nama'] ?? null;
        $_SESSION['user_permissions'] = $permissions;
        $_SESSION['impersonating'] = true;
    }

    public static function stopImpersonating() {
        self::startSession();
        if (isset($_SESSION['original_user'])) {
            $orig = $_SESSION['original_user'];
            $_SESSION['user_id'] = $orig['id'];
            $_SESSION['user_name'] = $orig['name'];
            $_SESSION['user_role'] = $orig['role'];
            $_SESSION['kluster_wilayah_id'] = $orig['kluster_wilayah_id'] ?? null;
            $_SESSION['kluster_wilayah_nama'] = $orig['kluster_wilayah_nama'] ?? null;
            $_SESSION['tenant_id'] = null; // Superadmin doesn't belong to a tenant
            $_SESSION['database_type'] = 'dagang';
            unset($_SESSION['original_user']);
            unset($_SESSION['impersonating']);
            unset($_SESSION['user_permissions']);
            unset($_SESSION['user_role_id']);
            return true;
        }
        return false;
    }

    public static function isLoggedIn() {
        self::startSession();
        return isset($_SESSION['user_id']);
    }

    public static function logout() {
        self::startSession();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Mengambil data pengguna yang sedang login.
     * Pastikan kita membaca dari kunci 'user_name' yang sama.
     */
    public static function user() {
        self::startSession();
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'tenant_id' => $_SESSION['tenant_id'] ?? null,
                'tenant_name' => $_SESSION['tenant_name'] ?? null,
                'database_type' => $_SESSION['database_type'] ?? 'dagang',
                'name' => $_SESSION['user_name'], // Kunci 'user_name' dibaca di sini
                'role' => $_SESSION['user_role'],
                'impersonating' => $_SESSION['impersonating'] ?? false,
                'kluster_wilayah_id' => $_SESSION['kluster_wilayah_id'] ?? null,
                'kluster_wilayah_nama' => $_SESSION['kluster_wilayah_nama'] ?? null
            ];
        }
        return null;
    }

    public static function hasRole($role) {
        return self::isLoggedIn() && self::user()['role'] === $role;
    }

    public static function isAdmin() {
        return self::hasRole('Admin');
    }

    public static function isManager() {
        return self::hasRole('Manager');
    }

    public static function isActuallySuperadmin() {
        self::startSession();
        if (self::hasRole('Superadmin')) return true;
        if (self::hasRole('Penyelia Wilayah')) return true;
        if (isset($_SESSION['original_user']) && ($_SESSION['original_user']['role'] === 'Superadmin' || $_SESSION['original_user']['role'] === 'Penyelia Wilayah')) return true;
        return false;
    }

    public static function isSuperadmin() {
        self::startSession();
        if (self::hasRole('Superadmin')) return true;
        if (isset($_SESSION['original_user']) && $_SESSION['original_user']['role'] === 'Superadmin') return true;
        return false;
    }

    public static function canAccessAuditTrail() {
        return self::isLoggedIn() && (self::isAdmin() || self::isSuperadmin());
    }

    public static function isStaff() {
        return self::hasRole('Staff');
    }

    public static function hasPermission($permission_key) {
        self::startSession();
        if (!self::isLoggedIn()) return false;
        
        // Hanya Superadmin yang membypass semua check (RBAC Global)
        if (self::hasRole('Superadmin')) return true;

        // Admin Tenant tanpa Custom Role (RBAC) mendapatkan akses penuh secara default (Legacy Compatibility)
        if (self::hasRole('Admin') && empty($_SESSION['user_role_id'])) return true;

        $permissions = $_SESSION['user_permissions'] ?? [];
        return in_array($permission_key, $permissions);
    }

    public static function isPenyeliaWilayah() {
        return self::hasRole('Penyelia Wilayah');
    }

    public static function getKlusterWilayahId() {
        self::startSession();
        return $_SESSION['kluster_wilayah_id'] ?? null;
    }

    public static function getKlusterWilayahNama() {
        self::startSession();
        return $_SESSION['kluster_wilayah_nama'] ?? null;
    }
}

