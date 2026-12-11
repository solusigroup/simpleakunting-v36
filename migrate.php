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

    // Proteksi integritas jurnal: pastikan engine InnoDB, bersihkan orphan detail, dan aktifkan FK ON DELETE CASCADE
    try {
        foreach (['jurnal_umum', 'jurnal_detail'] as $jTbl) {
            $engStmt = $db->dbh->prepare("SELECT ENGINE FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl LIMIT 1");
            $engStmt->execute(['tbl' => $jTbl]);
            $engine = $engStmt->fetchColumn();
            if ($engine && strtoupper($engine) !== 'INNODB') {
                $db->dbh->exec("ALTER TABLE `$jTbl` ENGINE=InnoDB");
                echo "✅ Engine tabel $jTbl diubah ke InnoDB.\n";
            }
        }

        $jdIdxCheck = $db->dbh->query("SHOW INDEX FROM `jurnal_detail` WHERE Column_name = 'id_jurnal'")->fetch();
        if (!$jdIdxCheck) {
            $db->dbh->exec("CREATE INDEX `idx_jurnal_detail_id_jurnal` ON `jurnal_detail` (`id_jurnal`)");
            echo "✅ Index idx_jurnal_detail_id_jurnal dibuat pada jurnal_detail.\n";
        }

        $orphanCount = (int)$db->dbh->query("SELECT COUNT(*) FROM `jurnal_detail` jd LEFT JOIN `jurnal_umum` ju ON jd.id_jurnal = ju.id_jurnal WHERE ju.id_jurnal IS NULL")->fetchColumn();
        if ($orphanCount > 0) {
            $db->dbh->exec("DELETE jd FROM `jurnal_detail` jd LEFT JOIN `jurnal_umum` ju ON jd.id_jurnal = ju.id_jurnal WHERE ju.id_jurnal IS NULL");
            echo "✅ Membersihkan {$orphanCount} baris orphan pada jurnal_detail.\n";
        }

        $fkStmt = $db->dbh->query("
            SELECT kcu.CONSTRAINT_NAME, rc.DELETE_RULE
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE kcu
            JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS rc
              ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
             AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
             AND kcu.TABLE_NAME = rc.TABLE_NAME
            WHERE kcu.TABLE_SCHEMA = DATABASE()
              AND kcu.TABLE_NAME = 'jurnal_detail'
              AND kcu.COLUMN_NAME = 'id_jurnal'
              AND kcu.REFERENCED_TABLE_NAME = 'jurnal_umum'
            LIMIT 1
        ");
        $existingFk = $fkStmt ? $fkStmt->fetch(PDO::FETCH_ASSOC) : false;

        if (!$existingFk || strtoupper($existingFk['DELETE_RULE'] ?? '') !== 'CASCADE') {
            if ($existingFk && !empty($existingFk['CONSTRAINT_NAME'])) {
                $fkName = str_replace('`', '``', $existingFk['CONSTRAINT_NAME']);
                $db->dbh->exec("ALTER TABLE `jurnal_detail` DROP FOREIGN KEY `{$fkName}`");
            }
            $db->dbh->exec("ALTER TABLE `jurnal_detail` ADD CONSTRAINT `fk_jurnal_detail_header` FOREIGN KEY (`id_jurnal`) REFERENCES `jurnal_umum` (`id_jurnal`) ON DELETE CASCADE");
            echo "✅ Foreign key fk_jurnal_detail_header (ON DELETE CASCADE) aktif pada jurnal_detail.\n";
        } else {
            echo "ℹ️  Foreign key ON DELETE CASCADE pada jurnal_detail sudah aktif ({$existingFk['CONSTRAINT_NAME']}).\n";
        }
    } catch (Exception $fkEx) {
        echo "⚠️  Peringatan proteksi FK jurnal_detail: " . $fkEx->getMessage() . "\n";
    }
} catch (Exception $e) {
    echo "❌ Error migrasi: " . $e->getMessage() . "\n";
}
