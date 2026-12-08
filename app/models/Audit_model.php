<?php

class Audit_model {
    private $db;

    public function __construct($db) {
        $this->db = $db;
        Logger::init($this->db);
        Logger::ensureSchema();
    }

    /**
     * Membangun klausa WHERE dan parameter bind secara konsisten untuk query audit trail.
     */
    private function buildWhereClause($filters, &$params) {
        $conditions = [];
        $params = [];

        // Scope tenant wajib untuk Admin atau Superadmin yang sedang berada dalam konteks tenant tertentu
        if (array_key_exists('locked_tenant_id', $filters) && $filters['locked_tenant_id'] !== null) {
            $conditions[] = "al.tenant_id = :locked_tenant_id";
            $params['locked_tenant_id'] = (int)$filters['locked_tenant_id'];
        } elseif (!empty($filters['tenant_filter'])) {
            if ($filters['tenant_filter'] === 'central') {
                $conditions[] = "al.tenant_id IS NULL";
            } elseif (ctype_digit((string)$filters['tenant_filter'])) {
                $conditions[] = "al.tenant_id = :tenant_filter";
                $params['tenant_filter'] = (int)$filters['tenant_filter'];
            }
        }

        if (!empty($filters['user_role'])) {
            $conditions[] = "al.user_role = :user_role";
            $params['user_role'] = $filters['user_role'];
        }

        if (!empty($filters['user_id']) && ctype_digit((string)$filters['user_id'])) {
            $conditions[] = "al.user_id = :user_id";
            $params['user_id'] = (int)$filters['user_id'];
        }

        if (!empty($filters['module'])) {
            $conditions[] = "al.module = :module";
            $params['module'] = $filters['module'];
        }

        if (!empty($filters['action'])) {
            $conditions[] = "al.action = :action";
            $params['action'] = $filters['action'];
        }

        if (!empty($filters['tanggal_mulai'])) {
            $conditions[] = "DATE(al.created_at) >= :tanggal_mulai";
            $params['tanggal_mulai'] = $filters['tanggal_mulai'];
        }

        if (!empty($filters['tanggal_selesai'])) {
            $conditions[] = "DATE(al.created_at) <= :tanggal_selesai";
            $params['tanggal_selesai'] = $filters['tanggal_selesai'];
        }

        if (!empty($filters['search'])) {
            $conditions[] = "(
                al.user_name LIKE :search OR
                al.action LIKE :search OR
                al.module LIKE :search OR
                al.record_id LIKE :search OR
                al.description LIKE :search OR
                al.ip_address LIKE :search OR
                al.impersonated_by LIKE :search OR
                COALESCE(t.name, '') LIKE :search
            )";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        return empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);
    }

    public function getLogs($filters = [], $limit = 25, $offset = 0) {
        $params = [];
        $where = $this->buildWhereClause($filters, $params);

        $query = "SELECT al.*, t.name AS tenant_name, t.code AS tenant_code
                  FROM activity_logs al
                  LEFT JOIN tenants t ON al.tenant_id = t.id
                  {$where}
                  ORDER BY al.created_at DESC, al.id DESC
                  LIMIT :limit OFFSET :offset";

        $this->db->query($query);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }
        $this->db->bind('limit', (int)$limit, PDO::PARAM_INT);
        $this->db->bind('offset', (int)$offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    public function countLogs($filters = []) {
        $params = [];
        $where = $this->buildWhereClause($filters, $params);

        $query = "SELECT COUNT(*) AS total
                  FROM activity_logs al
                  LEFT JOIN tenants t ON al.tenant_id = t.id
                  {$where}";

        $this->db->query($query);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }
        $row = $this->db->single();
        return (int)($row['total'] ?? 0);
    }

    public function getStats($filters = []) {
        $params = [];
        $where = $this->buildWhereClause($filters, $params);

        $query = "SELECT
                    COUNT(*) AS total_logs,
                    SUM(CASE WHEN DATE(al.created_at) = CURDATE() THEN 1 ELSE 0 END) AS today_logs,
                    SUM(CASE WHEN al.action LIKE '%DELETE%' OR al.action IN ('LOGIN_FAILED', 'REOPEN_PERIOD', 'CLOSE_PERIOD', 'IMPERSONATE_START') THEN 1 ELSE 0 END) AS critical_logs,
                    SUM(CASE WHEN al.action = 'LOGIN_FAILED' THEN 1 ELSE 0 END) AS failed_logins,
                    COUNT(DISTINCT NULLIF(al.user_name, '')) AS unique_users
                  FROM activity_logs al
                  LEFT JOIN tenants t ON al.tenant_id = t.id
                  {$where}";

        $this->db->query($query);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }
        $row = $this->db->single();
        return [
            'total_logs'    => (int)($row['total_logs'] ?? 0),
            'today_logs'    => (int)($row['today_logs'] ?? 0),
            'critical_logs' => (int)($row['critical_logs'] ?? 0),
            'failed_logins' => (int)($row['failed_logins'] ?? 0),
            'unique_users'  => (int)($row['unique_users'] ?? 0),
        ];
    }

    public function getFilterOptions($lockedTenantId = null) {
        $where = ($lockedTenantId !== null) ? "WHERE tenant_id = :tenant_id" : "";
        $bindTenant = function() use ($lockedTenantId) {
            if ($lockedTenantId !== null) {
                $this->db->bind('tenant_id', (int)$lockedTenantId);
            }
        };

        $this->db->query("SELECT DISTINCT module FROM activity_logs {$where} ORDER BY module ASC");
        $bindTenant();
        $modules = array_values(array_filter(array_column($this->db->resultSet(), 'module')));

        $this->db->query("SELECT DISTINCT action FROM activity_logs {$where} ORDER BY action ASC");
        $bindTenant();
        $actions = array_values(array_filter(array_column($this->db->resultSet(), 'action')));

        $this->db->query("SELECT DISTINCT user_role FROM activity_logs {$where} ORDER BY user_role ASC");
        $bindTenant();
        $roles = array_values(array_filter(array_column($this->db->resultSet(), 'user_role')));

        $userWhere = ($lockedTenantId !== null) ? "WHERE tenant_id = :tenant_id AND user_id IS NOT NULL" : "WHERE user_id IS NOT NULL";
        $this->db->query("SELECT DISTINCT user_id, user_name FROM activity_logs {$userWhere} ORDER BY user_name ASC");
        $bindTenant();
        $users = $this->db->resultSet();

        return [
            'modules' => $modules,
            'actions' => $actions,
            'roles'   => $roles,
            'users'   => $users,
        ];
    }

    public function getLogById($id, $lockedTenantId = null) {
        $query = "SELECT al.*, t.name AS tenant_name, t.code AS tenant_code
                  FROM activity_logs al
                  LEFT JOIN tenants t ON al.tenant_id = t.id
                  WHERE al.id = :id";
        if ($lockedTenantId !== null) {
            $query .= " AND al.tenant_id = :tenant_id";
        }

        $this->db->query($query);
        $this->db->bind('id', (int)$id);
        if ($lockedTenantId !== null) {
            $this->db->bind('tenant_id', (int)$lockedTenantId);
        }
        return $this->db->single();
    }
}
