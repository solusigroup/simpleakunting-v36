<?php

class Pemasok_model {
    private $table = 'pemasok';
    private $db;
    private static $schemaChecked = false;

    /**
     * Constructor baru yang menerima koneksi database dari Controller.
     */
    public function __construct($db) {
        $this->db = $db;
        $this->ensureSchema();
    }

    /**
     * Memastikan kolom id_unit tersedia di tabel pemasok secara idempotent.
     */
    private function ensureSchema() {
        if (self::$schemaChecked || $this->db->inTransaction()) {
            return;
        }
        self::$schemaChecked = true;
        try {
            $this->db->query("SHOW COLUMNS FROM {$this->table} LIKE 'id_unit'");
            if (!$this->db->single()) {
                $this->db->query("ALTER TABLE {$this->table} ADD COLUMN id_unit INT NULL DEFAULT NULL AFTER tenant_id");
                $this->db->execute();
            }
            $this->db->query("SHOW INDEX FROM {$this->table} WHERE Key_name = 'idx_pemasok_tenant_unit'");
            if (!$this->db->single()) {
                $this->db->query("CREATE INDEX idx_pemasok_tenant_unit ON {$this->table} (tenant_id, id_unit)");
                $this->db->execute();
            }
        } catch (Throwable $e) {
            error_log('Pemasok_model ensureSchema error: ' . $e->getMessage());
        }
    }

    public function getAllPemasok($tenant_id, $id_unit = null) {
        $query = "SELECT p.*, bu.nama_unit, bu.kode_unit
                  FROM {$this->table} p
                  LEFT JOIN business_units bu ON p.id_unit = bu.id_unit AND bu.tenant_id = p.tenant_id
                  WHERE p.tenant_id = :tenant_id";

        if ($id_unit === 'umum') {
            $query .= " AND p.id_unit IS NULL";
        } elseif (!empty($id_unit)) {
            $query .= " AND p.id_unit = :id_unit";
        }

        $query .= " ORDER BY p.nama_pemasok ASC";

        $this->db->query($query);
        $this->db->bind('tenant_id', $tenant_id);
        if (!empty($id_unit) && $id_unit !== 'umum') {
            $this->db->bind('id_unit', (int)$id_unit);
        }
        return $this->db->resultSet();
    }

    public function getPemasokById($id, $tenant_id) {
        $this->db->query("SELECT p.*, bu.nama_unit, bu.kode_unit
                          FROM {$this->table} p
                          LEFT JOIN business_units bu ON p.id_unit = bu.id_unit AND bu.tenant_id = p.tenant_id
                          WHERE p.id_pemasok = :id AND p.tenant_id = :tenant_id");
        $this->db->bind('id', $id);
        $this->db->bind('tenant_id', $tenant_id);
        return $this->db->single();
    }

    public function tambahDataPemasok($data, $tenant_id) {
        $id_unit = !empty($data['id_unit']) ? (int)$data['id_unit'] : null;
        $saldo_awal = (isset($data['saldo_awal_hutang']) && $data['saldo_awal_hutang'] !== '') ? (float)$data['saldo_awal_hutang'] : 0.00;

        $query = "INSERT INTO {$this->table} (tenant_id, id_unit, nama_pemasok, alamat, telepon, email, saldo_awal_hutang, saldo_terkini_hutang) 
                  VALUES (:tenant_id, :id_unit, :nama, :alamat, :telepon, :email, :saldo_awal, :saldo_terkini)";
        $this->db->query($query);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->bind('id_unit', $id_unit);
        $this->db->bind('nama', trim($data['nama_pemasok'] ?? ''));
        $this->db->bind('alamat', $data['alamat'] ?? '');
        $this->db->bind('telepon', $data['telepon'] ?? '');
        $this->db->bind('email', $data['email'] ?? '');
        $this->db->bind('saldo_awal', $saldo_awal);
        $this->db->bind('saldo_terkini', $saldo_awal); // Saldo terkini diinisialisasi sama dengan saldo awal
        $this->db->execute();
        return $this->db->rowCount();
    }

    public function hapusDataPemasok($id, $tenant_id) {
        $query = "DELETE FROM {$this->table} WHERE id_pemasok = :id AND tenant_id = :tenant_id";
        $this->db->query($query);
        $this->db->bind('id', $id);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->execute();
        return $this->db->rowCount();
    }

    public function ubahDataPemasok($data, $tenant_id) {
        $id_unit = !empty($data['id_unit']) ? (int)$data['id_unit'] : null;
        $saldo_awal = (isset($data['saldo_awal_hutang']) && $data['saldo_awal_hutang'] !== '') ? (float)$data['saldo_awal_hutang'] : 0.00;

        $query = "UPDATE {$this->table} SET 
                    id_unit = :id_unit,
                    nama_pemasok = :nama,
                    alamat = :alamat,
                    telepon = :telepon,
                    email = :email,
                    saldo_awal_hutang = :saldo_awal
                    -- Saldo terkini tidak diubah dari sini, melainkan melalui transaksi
                  WHERE id_pemasok = :id AND tenant_id = :tenant_id";
        $this->db->query($query);
        $this->db->bind('id_unit', $id_unit);
        $this->db->bind('nama', trim($data['nama_pemasok'] ?? ''));
        $this->db->bind('alamat', $data['alamat'] ?? '');
        $this->db->bind('telepon', $data['telepon'] ?? '');
        $this->db->bind('email', $data['email'] ?? '');
        $this->db->bind('saldo_awal', $saldo_awal);
        $this->db->bind('id', $data['id_pemasok']);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->execute();
        return $this->db->rowCount();
    }
}

