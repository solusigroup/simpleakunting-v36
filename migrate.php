<?php
/**
 * Script untuk update database production
 */
require_once 'app/config.php';
require_once 'app/core/Database.php';

$db = new Database();

$sql = "
-- 1. Update Tabel Akun
ALTER TABLE akun ADD COLUMN IF NOT EXISTS saldo_awal DECIMAL(15,2) DEFAULT 0.00;
ALTER TABLE akun ADD COLUMN IF NOT EXISTS posisi_saldo_normal VARCHAR(20) DEFAULT 'Debit';

-- 2. Tabel Penerimaan Pelanggan
CREATE TABLE IF NOT EXISTS penerimaan_pelanggan (
    id_penerimaan BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pelanggan BIGINT UNSIGNED NOT NULL,
    id_jurnal BIGINT UNSIGNED NOT NULL,
    no_bukti VARCHAR(50) NOT NULL,
    tanggal DATE NOT NULL,
    akun_kas_bank VARCHAR(20) NOT NULL,
    total_diterima DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan),
    FOREIGN KEY (id_jurnal) REFERENCES jurnal_umum(id_jurnal)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS penerimaan_pelanggan_detail (
    id_detail BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_penerimaan BIGINT UNSIGNED NOT NULL,
    id_penjualan VARCHAR(50) NOT NULL,
    jumlah_bayar DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_penerimaan) REFERENCES penerimaan_pelanggan(id_penerimaan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Tabel Pembayaran Pemasok
CREATE TABLE IF NOT EXISTS pembayaran_pemasok (
    id_pembayaran BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pemasok BIGINT UNSIGNED NOT NULL,
    id_jurnal BIGINT UNSIGNED NOT NULL,
    no_bukti VARCHAR(50) NOT NULL,
    tanggal DATE NOT NULL,
    akun_kas_bank VARCHAR(20) NOT NULL,
    total_dibayar DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pemasok) REFERENCES pemasok(id_pemasok),
    FOREIGN KEY (id_jurnal) REFERENCES jurnal_umum(id_jurnal)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pembayaran_pemasok_detail (
    id_detail BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pembayaran BIGINT UNSIGNED NOT NULL,
    id_pembelian VARCHAR(50) NOT NULL,
    jumlah_bayar DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pembayaran) REFERENCES pembayaran_pemasok(id_pembayaran) ON DELETE CASCADE
) ENGINE=InnoDB;
";

try {
    echo "Memulai migrasi database...\n";
    // PDO exec bisa menjalankan multiple query sekaligus
    $db->query($sql);
    $db->execute();
    echo "✅ Database berhasil diperbarui!\n";

    // Run Biological Assets Migration
    if (file_exists(__DIR__ . '/migrate_aset_biologis.php')) {
        require_once __DIR__ . '/migrate_aset_biologis.php';
    }

    // Run Audit Trail Migration
    if (file_exists(__DIR__ . '/migrate_audit_trail.php')) {
        require_once __DIR__ . '/migrate_audit_trail.php';
    }

    // Run Kepmendesa 136 Migration
    $fileKep = __DIR__ . '/public/migrations/create_central_akun_kepmendesa.sql';
    if (file_exists($fileKep)) {
        echo "Menjalankan migrasi central_akun_kepmendesa...\n";
        $sqlKep = file_get_contents($fileKep);
        $db->dbh->exec($sqlKep);
        echo "✅ Tabel central_akun_kepmendesa berhasil dimigrasi (343 akun)!\n";
    }

    // Tambahkan kolom id_unit pada tabel pelanggan dan pemasok (idempotent)
    foreach (['pelanggan', 'pemasok'] as $tbl) {
        $colCheck = $db->dbh->query("SHOW COLUMNS FROM `$tbl` LIKE 'id_unit'")->fetch();
        if (!$colCheck) {
            $db->dbh->exec("ALTER TABLE `$tbl` ADD COLUMN `id_unit` INT NULL DEFAULT NULL AFTER `tenant_id`");
            echo "✅ Kolom id_unit berhasil ditambahkan ke tabel $tbl.\n";
        }
        $idxName = "idx_{$tbl}_tenant_unit";
        $idxCheck = $db->dbh->query("SHOW INDEX FROM `$tbl` WHERE Key_name = '$idxName'")->fetch();
        if (!$idxCheck) {
            $db->dbh->exec("CREATE INDEX `$idxName` ON `$tbl` (`tenant_id`, `id_unit`)");
            echo "✅ Index $idxName berhasil dibuat pada tabel $tbl.\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Error migrasi: " . $e->getMessage() . "\n";
}
