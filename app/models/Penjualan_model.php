<?php

// Muat semua model yang dibutuhkan secara manual
require_once 'Jurnal_model.php';
require_once 'Persediaan_model.php';

class Penjualan_model {
    private $db;

    /**
     * Constructor baru yang menerima koneksi database dari Controller.
     */
    public function __construct($db) {
        $this->db = $db;
    }

    public function getAllPenjualan($tenant_id) {
        $this->db->query("SELECT p.*, pl.nama_pelanggan 
                         FROM penjualan p
                         LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan AND pl.tenant_id = p.tenant_id
                         WHERE p.tenant_id = :tenant_id
                         ORDER BY p.tanggal_faktur DESC");
        $this->db->bind('tenant_id', $tenant_id);
        return $this->db->resultSet();
    }
    
    public function getPenjualanByIdWithDetails($id, $tenant_id) {
        $this->db->query("SELECT p.*, pl.nama_pelanggan, pl.alamat as alamat_pelanggan
                         FROM penjualan p
                         LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan AND pl.tenant_id = p.tenant_id
                         WHERE p.id_penjualan = :id AND p.tenant_id = :tenant_id");
        $this->db->bind('id', $id);
        $this->db->bind('tenant_id', $tenant_id);
        $header = $this->db->single();
        if (!$header) return false;

        $this->db->query("SELECT pd.*, a.nama_akun, ms.kode_barang, ms.nama_barang, ms.id_barang, pd.kuantitas
                         FROM penjualan_detail pd
                         JOIN master_persediaan ms ON pd.id_barang = ms.id_barang AND ms.tenant_id = :tenant_id
                         JOIN akun a ON ms.akun_penjualan = a.kode_akun AND a.tenant_id = :tenant_id
                         WHERE pd.id_penjualan = :id");
        $this->db->bind('id', $id);
        $this->db->bind('tenant_id', $tenant_id);
        $header['details'] = $this->db->resultSet();
        return $header;
    }
    
    public function simpanPenjualan($data, $tenant_id) {
        $jurnalModel = new Jurnal_model($this->db);
        $persediaanModel = new Persediaan_model($this->db);
        
        $this->db->beginTransaction();
        try {
            // Ambil akun piutang, pajak, potongan penjualan, dan jenis usaha dari pengaturan tenant
            $this->db->query("SELECT akun_piutang_default, akun_pajak_penjualan, akun_potongan_penjualan, jenis_usaha FROM perusahaan WHERE tenant_id = :tenant_id");
            $this->db->bind('tenant_id', $tenant_id);
            $perusahaan = $this->db->single();
            $akun_piutang_usaha = $perusahaan['akun_piutang_default'] ?? null;
            $akun_pajak_penjualan = $perusahaan['akun_pajak_penjualan'] ?? null;
            $akun_potongan_penjualan = $perusahaan['akun_potongan_penjualan'] ?? null;
            $jenisUsaha = $perusahaan['jenis_usaha'] ?? 'dagang';
            $isJasa = ($jenisUsaha === 'jasa');
            
            if (empty($akun_piutang_usaha)) {
                throw new Exception("Akun Piutang Usaha default belum diatur di Pengaturan Perusahaan.");
            }

            // KONTROL: Validasi Penjualan Kredit (Piutang)
            if (($data['metode_pembayaran'] ?? 'Tunai') === 'Kredit') {
                if (empty($data['id_pelanggan'])) {
                    throw new Exception("Penjualan Kredit (Piutang) wajib memilih data Pelanggan terdaftar.");
                }
                $namaPelangganLower = strtolower(trim($data['nama_pelanggan'] ?? ''));
                $genericWalkIn = ['walk-in customer', 'walk in customer', 'pelanggan umum', 'kastamer umum', 'konsumen umum', 'umum', 'customer umum'];
                if (in_array($namaPelangganLower, $genericWalkIn) || strpos($namaPelangganLower, 'walk-in') !== false || strpos($namaPelangganLower, 'umum') !== false) {
                    throw new Exception("Customer Walk-in / Pelanggan Umum tidak diperbolehkan Penjualan Kredit (Piutang). Penjualan piutang wajib memiliki data pelanggan tetap.");
                }
            }

            // Validasi Stok (hanya untuk perusahaan Dagang/Manufaktur)
            if (!$isJasa) {
                foreach ($data['details']['id_barang'] as $index => $id_barang) {
                    $barang = $persediaanModel->getBarangById($id_barang, $tenant_id);
                    if (!$barang) throw new Exception("Data barang tidak ditemukan.");
                    $qty_dijual = (float)$data['details']['kuantitas'][$index];
                    if ($barang['stok_saat_ini'] < $qty_dijual) {
                        throw new Exception("Stok untuk '{$barang['nama_barang']}' tidak cukup (tersisa: {$barang['stok_saat_ini']}).");
                    }
                }
            }

            $totalSubtotal = array_sum($data['details']['subtotal']);
            $totalDiskon = (float)($data['total_diskon'] ?? 0);
            $totalPajak = (float)($data['total_pajak'] ?? 0);
            $totalPenjualan = $totalSubtotal - $totalDiskon + $totalPajak;

            $jurnalData = [
                'no_transaksi' => $data['no_faktur'],
                'tanggal' => $data['tanggal_faktur'],
                'deskripsi' => 'Penjualan kpd ' . $data['nama_pelanggan'] . ' (Faktur #' . $data['no_faktur'] . ')',
                'sumber_jurnal' => 'Penjualan',
                'details' => []
            ];

            // Sisi Debit: Kas/Bank atau Piutang
            if ($data['metode_pembayaran'] === 'Tunai') {
                $jurnalData['details'][] = ['kode_akun' => $data['akun_kas_bank'], 'debit' => $totalPenjualan, 'kredit' => 0];
            } else {
                $jurnalData['details'][] = ['kode_akun' => $akun_piutang_usaha, 'debit' => $totalPenjualan, 'kredit' => 0];
            }

            // Sisi Kredit: Pendapatan & Pajak
            $pendapatanGrouped = []; $hppGroupedDebit = []; $hppGroupedKredit = [];
            foreach ($data['details']['id_barang'] as $index => $id_barang) {
                $barang = $persediaanModel->getBarangById($id_barang, $tenant_id);
                $pendapatanGrouped[$barang['akun_penjualan']] = ($pendapatanGrouped[$barang['akun_penjualan']] ?? 0) + $data['details']['subtotal'][$index];
                
                if (!$isJasa && !empty($barang['akun_hpp']) && !empty($barang['akun_persediaan'])) {
                    $subtotal_hpp = (float)$data['details']['kuantitas'][$index] * (float)$barang['harga_beli'];
                    $hppGroupedDebit[$barang['akun_hpp']] = ($hppGroupedDebit[$barang['akun_hpp']] ?? 0) + $subtotal_hpp;
                    $hppGroupedKredit[$barang['akun_persediaan']] = ($hppGroupedKredit[$barang['akun_persediaan']] ?? 0) + $subtotal_hpp;
                }
            }

            foreach ($pendapatanGrouped as $akun => $total) { 
                $jurnalData['details'][] = ['kode_akun' => $akun, 'debit' => 0, 'kredit' => $total]; 
            }

            if ($totalDiskon > 0) {
                if (empty($akun_potongan_penjualan)) {
                    throw new Exception("Akun Potongan Penjualan belum diatur di Pengaturan Perusahaan.");
                }
                $jurnalData['details'][] = ['kode_akun' => $akun_potongan_penjualan, 'debit' => $totalDiskon, 'kredit' => 0];
            }

            if ($totalPajak > 0 && !empty($akun_pajak_penjualan)) {
                $jurnalData['details'][] = ['kode_akun' => $akun_pajak_penjualan, 'debit' => 0, 'kredit' => $totalPajak];
            }

            // Sisi Jurnal HPP & Persediaan
            if (!$isJasa) {
                foreach ($hppGroupedDebit as $akun => $total) { $jurnalData['details'][] = ['kode_akun' => $akun, 'debit' => $total, 'kredit' => 0]; }
                foreach ($hppGroupedKredit as $akun => $total) { $jurnalData['details'][] = ['kode_akun' => $akun, 'debit' => 0, 'kredit' => $total]; }
            }
            
            $id_jurnal = $jurnalModel->simpanJurnal($jurnalData, $tenant_id);
            if ($id_jurnal == 0) throw new Exception("Gagal menyimpan jurnal penjualan.");
            
            $this->db->query("UPDATE jurnal_umum SET is_locked = 1 WHERE id_jurnal = :id AND tenant_id = :tenant_id");
            $this->db->bind('id', $id_jurnal);
            $this->db->bind('tenant_id', $tenant_id);
            $this->db->execute();
            
            $sisa_tagihan = ($data['metode_pembayaran'] === 'Kredit') ? $totalPenjualan : 0.00;
            $status_pembayaran = ($data['metode_pembayaran'] === 'Kredit') ? 'Belum Lunas' : 'Lunas';

            $queryPenjualan = "INSERT INTO penjualan (tenant_id, id_pelanggan, id_jurnal, no_faktur, tanggal_faktur, total, pajak, diskon, keterangan, metode_pembayaran, akun_kas_bank, sisa_tagihan, status_pembayaran) 
                               VALUES (:tenant_id, :id_pelanggan, :id_jurnal, :no_faktur, :tanggal, :total, :pajak, :diskon, :keterangan, :metode, :akun_kas, :sisa_tagihan, :status)";
            $this->db->query($queryPenjualan);
            $this->db->bind('tenant_id', $tenant_id);
            $this->db->bind('id_pelanggan', $data['id_pelanggan']);
            $this->db->bind('id_jurnal', $id_jurnal);
            $this->db->bind('no_faktur', $data['no_faktur']);
            $this->db->bind('tanggal', $data['tanggal_faktur']);
            $this->db->bind('total', $totalPenjualan);
            $this->db->bind('pajak', $totalPajak);
            $this->db->bind('diskon', $totalDiskon);
            $this->db->bind('keterangan', $data['keterangan']);
            $this->db->bind('metode', $data['metode_pembayaran']);
            $this->db->bind('akun_kas', ($data['metode_pembayaran'] === 'Tunai') ? $data['akun_kas_bank'] : null);
            $this->db->bind('sisa_tagihan', $sisa_tagihan);
            $this->db->bind('status', $status_pembayaran);
            $this->db->execute();
            $id_penjualan = $this->db->lastInsertId();

            $queryDetail = "INSERT INTO penjualan_detail (id_penjualan, id_barang, kuantitas, harga, subtotal, akun_pendapatan) VALUES (:id_penjualan, :id_barang, :qty, :harga, :subtotal, :akun)";
            $queryUpdateStok = "UPDATE master_persediaan SET stok_saat_ini = stok_saat_ini - :qty WHERE id_barang = :id_barang AND tenant_id = :tenant_id";
            $queryKartuStok = "INSERT INTO kartu_stok (id_barang, tipe_transaksi, kuantitas, keterangan) VALUES (:id_barang, 'OUT', :qty, :keterangan)";
            
            foreach ($data['details']['id_barang'] as $index => $id_barang) {
                $barang = $persediaanModel->getBarangById($id_barang, $tenant_id);
                $qty = $data['details']['kuantitas'][$index];
                
                $this->db->query($queryDetail);
                $this->db->bind('id_penjualan', $id_penjualan);
                $this->db->bind('id_barang', $id_barang);
                $this->db->bind('qty', $qty);
                $this->db->bind('harga', $data['details']['harga'][$index]);
                $this->db->bind('subtotal', $data['details']['subtotal'][$index]);
                $this->db->bind('akun', $barang['akun_penjualan']);
                $this->db->execute();
                
                if (!$isJasa) {
                    $this->db->query($queryUpdateStok);
                    $this->db->bind('qty', $qty);
                    $this->db->bind('id_barang', $id_barang);
                    $this->db->bind('tenant_id', $tenant_id);
                    $this->db->execute();

                    $this->db->query($queryKartuStok);
                    $this->db->bind('id_barang', $id_barang);
                    $this->db->bind('qty', $qty);
                    $this->db->bind('keterangan', 'Faktur Penjualan: ' . $data['no_faktur']);
                    $this->db->execute();
                }
            }

            if ($data['metode_pembayaran'] === 'Kredit') {
                $this->db->query("UPDATE pelanggan SET saldo_terkini_piutang = saldo_terkini_piutang + :total WHERE id_pelanggan = :id AND tenant_id = :tenant_id");
                $this->db->bind('total', $totalPenjualan);
                $this->db->bind('id', $data['id_pelanggan']);
                $this->db->bind('tenant_id', $tenant_id);
                $this->db->execute();
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            Flash::setFlash($e->getMessage(), 'danger');
            return false;
        }
    }

    public function hapusPenjualan($id_penjualan, $tenant_id) {
        $jurnalModel = new Jurnal_model($this->db);

        $this->db->beginTransaction();
        try {
            $penjualan = $this->getPenjualanByIdWithDetails($id_penjualan, $tenant_id);
            if (!$penjualan) throw new Exception('Faktur penjualan tidak ditemukan.');

            $queryUpdateStok = "UPDATE master_persediaan SET stok_saat_ini = stok_saat_ini + :qty WHERE id_barang = :id_barang AND tenant_id = :tenant_id";
            foreach ($penjualan['details'] as $item) {
                $this->db->query($queryUpdateStok);
                $this->db->bind('qty', (float)$item['kuantitas']);
                $this->db->bind('id_barang', $item['id_barang']);
                $this->db->bind('tenant_id', $tenant_id);
                $this->db->execute();
            }

            $this->db->query("DELETE FROM penjualan WHERE id_penjualan = :id AND tenant_id = :tenant_id");
            $this->db->bind('id', $id_penjualan);
            $this->db->bind('tenant_id', $tenant_id);
            $this->db->execute();

            if ($penjualan['id_jurnal']) {
                $jurnalModel->hapusJurnal($penjualan['id_jurnal'], $tenant_id, true);
            }
            
            if ($penjualan['metode_pembayaran'] === 'Kredit') {
                $this->db->query("UPDATE pelanggan SET saldo_terkini_piutang = saldo_terkini_piutang - :total WHERE id_pelanggan = :id AND tenant_id = :tenant_id");
                $this->db->bind('total', (float)$penjualan['total']);
                $this->db->bind('id', $penjualan['id_pelanggan']);
                $this->db->bind('tenant_id', $tenant_id);
                $this->db->execute();
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            Flash::setFlash($e->getMessage(), 'danger');
            return false;
        }
    }

    /**
     * Mengambil data Laporan Penjualan berdasarkan rentang tanggal dan filter opsional.
     */
    public function getLaporanPenjualan($tanggal_mulai, $tanggal_selesai, $id_pelanggan = null, $metode_pembayaran = null, $status_pembayaran = null, $tenant_id = null) {
        $sql = "SELECT p.id_penjualan, p.no_faktur, p.tanggal_faktur, p.total, p.pajak, p.diskon,
                       p.metode_pembayaran, p.sisa_tagihan, p.status_pembayaran, p.keterangan,
                       COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
                       det.item_summary,
                       COALESCE(det.total_qty, 0) AS total_qty
                FROM penjualan p
                LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan AND pl.tenant_id = p.tenant_id
                LEFT JOIN (
                    SELECT pd.id_penjualan,
                           GROUP_CONCAT(
                               CONCAT(COALESCE(ms.nama_barang, 'Item'), ' (', TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST(pd.kuantitas AS DECIMAL(15,2)))), ')')
                               ORDER BY ms.nama_barang ASC SEPARATOR ', '
                           ) AS item_summary,
                           SUM(pd.kuantitas) AS total_qty
                    FROM penjualan_detail pd
                    LEFT JOIN master_persediaan ms ON pd.id_barang = ms.id_barang AND ms.tenant_id = :tenant_id_det
                    GROUP BY pd.id_penjualan
                ) det ON p.id_penjualan = det.id_penjualan
                WHERE p.tenant_id = :tenant_id
                  AND p.tanggal_faktur BETWEEN :tanggal_mulai AND :tanggal_selesai";

        if (!empty($id_pelanggan)) {
            $sql .= " AND p.id_pelanggan = :id_pelanggan";
        }
        if (!empty($metode_pembayaran)) {
            $sql .= " AND p.metode_pembayaran = :metode_pembayaran";
        }
        if (!empty($status_pembayaran)) {
            $sql .= " AND p.status_pembayaran = :status_pembayaran";
        }

        $sql .= " ORDER BY p.tanggal_faktur DESC, p.id_penjualan DESC";

        $this->db->query($sql);
        $this->db->bind('tenant_id_det', $tenant_id);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->bind('tanggal_mulai', $tanggal_mulai);
        $this->db->bind('tanggal_selesai', $tanggal_selesai);
        if (!empty($id_pelanggan)) {
            $this->db->bind('id_pelanggan', (int)$id_pelanggan);
        }
        if (!empty($metode_pembayaran)) {
            $this->db->bind('metode_pembayaran', $metode_pembayaran);
        }
        if (!empty($status_pembayaran)) {
            $this->db->bind('status_pembayaran', $status_pembayaran);
        }

        return $this->db->resultSet();
    }
}
