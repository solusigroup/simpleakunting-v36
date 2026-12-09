<?php

class Persediaan_model {
    private $table = 'master_persediaan';
    private $db;

    /**
     * Constructor baru yang menerima koneksi database dari Controller.
     */
    public function __construct($db) {
        $this->db = $db;
    }

    public function getAllBarang($tenant_id) {
        $this->db->query('SELECT * FROM ' . $this->table . ' WHERE tenant_id = :tenant_id ORDER BY nama_barang ASC');
        $this->db->bind('tenant_id', $tenant_id);
        return $this->db->resultSet();
    }
    
    public function getBarangById($id_barang, $tenant_id) {
        $this->db->query('SELECT * FROM ' . $this->table . ' WHERE id_barang = :id AND tenant_id = :tenant_id');
        $this->db->bind('id', $id_barang);
        $this->db->bind('tenant_id', $tenant_id);
        return $this->db->single();
    }
    
    public function isKodeBarangExists($kode_barang, $tenant_id) {
        $this->db->query('SELECT 1 FROM ' . $this->table . ' WHERE kode_barang = :kode AND tenant_id = :tenant_id');
        $this->db->bind('kode', $kode_barang);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->execute();
        return $this->db->rowCount() > 0;
    }

    public function tambahDataBarang($data, $tenant_id) {
        $query = "INSERT INTO {$this->table} 
                    (tenant_id, kode_barang, nama_barang, kategori, satuan, stok_awal, stok_saat_ini, harga_beli, harga_jual, akun_persediaan, akun_hpp, akun_penjualan) 
                  VALUES 
                    (:tenant_id, :kode, :nama, :kategori, :satuan, :stok_awal, :stok_saat_ini, :harga_beli, :harga_jual, :akun_persediaan, :akun_hpp, :akun_penjualan)";
        
        $isTxActive = $this->db->inTransaction();
        if (!$isTxActive) {
            $this->db->beginTransaction();
        }
        try {
            $this->db->query($query);
            $this->db->bind('tenant_id', $tenant_id);
            $this->db->bind('kode', $data['kode_barang'] ?? '');
            $this->db->bind('nama', $data['nama_barang'] ?? '');
            $this->db->bind('kategori', $data['kategori'] ?? 'Persediaan Barang Jadi/Barang Dagangan');
            $this->db->bind('satuan', $data['satuan'] ?? 'Pcs');
            $this->db->bind('stok_awal', $data['stok_awal'] ?? 0);
            $this->db->bind('stok_saat_ini', $data['stok_awal'] ?? 0);
            $this->db->bind('harga_beli', $data['harga_beli'] ?? 0);
            $this->db->bind('harga_jual', $data['harga_jual'] ?? 0);
            $this->db->bind('akun_persediaan', $data['akun_persediaan'] ?? null);
            $this->db->bind('akun_hpp', $data['akun_hpp'] ?? null);
            $this->db->bind('akun_penjualan', $data['akun_penjualan'] ?? null);
            $this->db->execute();
            $id_barang = $this->db->lastInsertId();

            if ((float)$data['stok_awal'] > 0) {
                $queryKartuStok = "INSERT INTO kartu_stok (id_barang, tipe_transaksi, kuantitas, keterangan) VALUES (:id_barang, 'IN', :qty, :keterangan)";
                $this->db->query($queryKartuStok);
                $this->db->bind('id_barang', $id_barang);
                $this->db->bind('qty', $data['stok_awal']);
                $this->db->bind('keterangan', 'Stok Awal');
                $this->db->execute();
            }
            
            if (!$isTxActive) {
                $this->db->commit();
            }
            return $this->db->rowCount();
        } catch (\PDOException $e) {
            if (!$isTxActive && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Error tambahDataBarang: " . $e->getMessage());
            return 0;
        }
    }

    public function ubahDataBarang($data, $tenant_id) {
        $this->db->beginTransaction();
        try {
            $barangLama = $this->getBarangById($data['id_barang'], $tenant_id);
            if (!$barangLama) {
                throw new Exception("Barang tidak ditemukan.");
            }

            $stokAwalLama = (float)$barangLama['stok_awal'];
            $stokAwalBaru = (float)$data['stok_awal'];
            $selisihStokAwal = $stokAwalBaru - $stokAwalLama;
            $stokTerkiniBaru = (float)$barangLama['stok_saat_ini'] + $selisihStokAwal;

            $query = "UPDATE {$this->table} SET 
                        kode_barang = :kode,
                        nama_barang = :nama,
                        kategori = :kategori,
                        satuan = :satuan,
                        stok_awal = :stok_awal,
                        stok_saat_ini = :stok_terkini,
                        harga_beli = :harga_beli,
                        harga_jual = :harga_jual,
                        akun_persediaan = :akun_persediaan,
                        akun_hpp = :akun_hpp,
                        akun_penjualan = :akun_penjualan
                      WHERE id_barang = :id AND tenant_id = :tenant_id";
            $this->db->query($query);
            $this->db->bind('kode', $data['kode_barang'] ?? $barangLama['kode_barang']);
            $this->db->bind('nama', $data['nama_barang'] ?? $barangLama['nama_barang']);
            $this->db->bind('kategori', $data['kategori'] ?? ($barangLama['kategori'] ?? 'Persediaan Barang Jadi/Barang Dagangan'));
            $this->db->bind('satuan', $data['satuan'] ?? ($barangLama['satuan'] ?? 'Pcs'));
            $this->db->bind('stok_awal', $stokAwalBaru);
            $this->db->bind('stok_terkini', $stokTerkiniBaru);
            $this->db->bind('harga_beli', $data['harga_beli'] ?? $barangLama['harga_beli']);
            $this->db->bind('harga_jual', $data['harga_jual'] ?? $barangLama['harga_jual']);
            $this->db->bind('akun_persediaan', $data['akun_persediaan'] ?? $barangLama['akun_persediaan']);
            $this->db->bind('akun_hpp', $data['akun_hpp'] ?? $barangLama['akun_hpp']);
            $this->db->bind('akun_penjualan', $data['akun_penjualan'] ?? $barangLama['akun_penjualan']);
            $this->db->bind('id', $data['id_barang']);
            $this->db->bind('tenant_id', $tenant_id);
            $this->db->execute();
            $rowCount = $this->db->rowCount();

            if ($selisihStokAwal != 0) {
                $queryKartuStok = "INSERT INTO kartu_stok (id_barang, tipe_transaksi, kuantitas, keterangan) VALUES (:id_barang, :tipe, :qty, :keterangan)";
                $this->db->query($queryKartuStok);
                $this->db->bind('id_barang', $data['id_barang']);
                $this->db->bind('tipe', ($selisihStokAwal > 0) ? 'IN' : 'OUT');
                $this->db->bind('qty', abs($selisihStokAwal));
                $this->db->bind('keterangan', 'Penyesuaian Stok Awal');
                $this->db->execute();
            }

            $this->db->commit();
            return $rowCount;

        } catch (\Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            return 0;
        }
    }

    public function hapusDataBarang($id, $tenant_id) {
        $query = "DELETE FROM {$this->table} WHERE id_barang = :id AND tenant_id = :tenant_id";
        $this->db->query($query);
        $this->db->bind('id', $id);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->execute();
        return $this->db->rowCount();
    }
    
    public function importFromExcel($data, $tenant_id) {
        $this->db->beginTransaction();
        try {
            $this->db->query('DELETE FROM ' . $this->table . ' WHERE tenant_id = :tenant_id');
            $this->db->bind('tenant_id', $tenant_id);
            $this->db->execute();

            $rowCount = 0;
            foreach ($data as $barang) {
                if (!empty($barang['kode_barang'])) {
                    $this->tambahDataBarang($barang, $tenant_id);
                    $rowCount++;
                }
            }
            $this->db->commit();
            return $rowCount;
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            return 0;
        }
    }

    public function getKategoriList($tenant_id) {
        $this->db->query("SELECT DISTINCT kategori FROM {$this->table} WHERE tenant_id = :tenant_id AND kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC");
        $this->db->bind('tenant_id', $tenant_id);
        $rows = $this->db->resultSet();
        return $rows ? array_column($rows, 'kategori') : [];
    }

    /**
     * Laporan Posisi & Valuasi Persediaan per tanggal cut-off.
     */
    public function getLaporanPersediaan($tanggal_selesai, $kategori = null, $status_stok = null, $search = null, $tenant_id = null) {
        $isJasa = $this->isUsahaJasa($tenant_id);
        $items = $this->getFilteredMasterItems($tenant_id, null, $kategori, $search);
        $qtyMap = $this->getQtyByItemRange($tenant_id, null, $tanggal_selesai, true, $isJasa);

        $result = [];
        foreach ($items as $item) {
            $id = (int)$item['id_barang'];
            $mov = $qtyMap[$id] ?? ['masuk_beli' => 0.0, 'masuk_produksi' => 0.0, 'keluar_jual' => 0.0, 'keluar_produksi' => 0.0];

            $stokAwal = (float)($item['stok_awal'] ?? 0);
            $masuk = $mov['masuk_beli'] + $mov['masuk_produksi'];
            $keluar = $mov['keluar_jual'] + $mov['keluar_produksi'];
            $stokPosisi = $stokAwal + $masuk - $keluar;

            $hargaBeli = (float)($item['harga_beli'] ?? 0);
            $hargaJual = (float)($item['harga_jual'] ?? 0);
            $nilaiPersediaan = $stokPosisi * $hargaBeli;
            $nilaiJual = $stokPosisi * $hargaJual;

            if ($status_stok === 'tersedia' && $stokPosisi <= 0) continue;
            if ($status_stok === 'menipis' && ($stokPosisi <= 0 || $stokPosisi > 5)) continue;
            if ($status_stok === 'habis' && $stokPosisi > 0) continue;

            $item['stok_posisi'] = $stokPosisi;
            $item['total_masuk_sd'] = $masuk;
            $item['total_keluar_sd'] = $keluar;
            $item['nilai_persediaan'] = $nilaiPersediaan;
            $item['nilai_jual'] = $nilaiJual;
            $item['potensi_laba'] = $nilaiJual - $nilaiPersediaan;
            $result[] = $item;
        }

        return $result;
    }

    /**
     * Laporan Mutasi Persediaan (Rekapitulasi per Barang & Rincian Kartu Mutasi).
     */
    public function getLaporanMutasiPersediaan($tanggal_mulai, $tanggal_selesai, $id_barang = null, $kategori = null, $jenis_mutasi = null, $tenant_id = null) {
        $isJasa = $this->isUsahaJasa($tenant_id);
        $items = $this->getFilteredMasterItems($tenant_id, $id_barang, $kategori, null);

        $beforeMap = $this->getQtyByItemRange($tenant_id, null, $tanggal_mulai, false, $isJasa);
        $periodMap = $this->getQtyByItemRange($tenant_id, $tanggal_mulai, $tanggal_selesai, true, $isJasa);

        $rekap = [];
        $saldoAwalByItem = [];
        foreach ($items as $item) {
            $id = (int)$item['id_barang'];
            $b = $beforeMap[$id] ?? ['masuk_beli' => 0.0, 'masuk_produksi' => 0.0, 'keluar_jual' => 0.0, 'keluar_produksi' => 0.0];
            $p = $periodMap[$id] ?? ['masuk_beli' => 0.0, 'masuk_produksi' => 0.0, 'keluar_jual' => 0.0, 'keluar_produksi' => 0.0];

            $stokAwalPeriode = (float)($item['stok_awal'] ?? 0)
                + ($b['masuk_beli'] + $b['masuk_produksi'])
                - ($b['keluar_jual'] + $b['keluar_produksi']);

            $saldoAwalByItem[$id] = $stokAwalPeriode;

            $totalMasuk = $p['masuk_beli'] + $p['masuk_produksi'];
            $totalKeluar = $p['keluar_jual'] + $p['keluar_produksi'];
            $stokAkhirPeriode = $stokAwalPeriode + $totalMasuk - $totalKeluar;
            $hargaBeli = (float)($item['harga_beli'] ?? 0);

            if ($jenis_mutasi === 'IN' && $totalMasuk <= 0) continue;
            if ($jenis_mutasi === 'OUT' && $totalKeluar <= 0) continue;
            if ($jenis_mutasi === 'aktif' && $totalMasuk <= 0 && $totalKeluar <= 0) continue;

            $rekap[] = [
                'id_barang' => $id,
                'kode_barang' => $item['kode_barang'],
                'nama_barang' => $item['nama_barang'],
                'kategori' => $item['kategori'],
                'satuan' => $item['satuan'],
                'harga_beli' => $hargaBeli,
                'stok_awal_periode' => $stokAwalPeriode,
                'masuk_beli' => $p['masuk_beli'],
                'masuk_produksi' => $p['masuk_produksi'],
                'total_masuk' => $totalMasuk,
                'keluar_jual' => $p['keluar_jual'],
                'keluar_produksi' => $p['keluar_produksi'],
                'total_keluar' => $totalKeluar,
                'stok_akhir_periode' => $stokAkhirPeriode,
                'nilai_awal' => $stokAwalPeriode * $hargaBeli,
                'nilai_masuk' => $totalMasuk * $hargaBeli,
                'nilai_keluar' => $totalKeluar * $hargaBeli,
                'nilai_akhir' => $stokAkhirPeriode * $hargaBeli,
            ];
        }

        // Ambil rincian kronologis transaksi mutasi dalam periode
        $movements = $this->getChronologicalMovements($tenant_id, $tanggal_mulai, $tanggal_selesai, $id_barang, $kategori, $isJasa);
        $runningSaldo = $saldoAwalByItem;
        $kartu = [];

        foreach ($movements as $mov) {
            $id = (int)$mov['id_barang'];
            if (!isset($runningSaldo[$id])) {
                $runningSaldo[$id] = 0.0;
            }
            $qtyMasuk = (float)$mov['qty_masuk'];
            $qtyKeluar = (float)$mov['qty_keluar'];
            $runningSaldo[$id] += $qtyMasuk - $qtyKeluar;

            $mov['saldo_setelah'] = $runningSaldo[$id];
            $mov['nilai_mutasi'] = ($qtyMasuk > 0 ? $qtyMasuk : $qtyKeluar) * (float)$mov['harga_beli'];

            if ($jenis_mutasi === 'IN' && $mov['tipe_mutasi'] !== 'IN') continue;
            if ($jenis_mutasi === 'OUT' && $mov['tipe_mutasi'] !== 'OUT') continue;

            $kartu[] = $mov;
        }

        return [
            'rekap' => $rekap,
            'kartu' => $kartu,
            'saldo_awal_selected' => (!empty($id_barang) && isset($saldoAwalByItem[(int)$id_barang])) ? $saldoAwalByItem[(int)$id_barang] : null,
            'saldo_akhir_selected' => (!empty($id_barang) && isset($runningSaldo[(int)$id_barang])) ? $runningSaldo[(int)$id_barang] : null,
        ];
    }

    private function isUsahaJasa($tenant_id) {
        $this->db->query("SELECT jenis_usaha FROM perusahaan WHERE tenant_id = :tenant_id LIMIT 1");
        $this->db->bind('tenant_id', $tenant_id);
        $row = $this->db->single();
        return (($row['jenis_usaha'] ?? 'dagang') === 'jasa');
    }

    private function getFilteredMasterItems($tenant_id, $id_barang = null, $kategori = null, $search = null) {
        $sql = "SELECT * FROM {$this->table} WHERE tenant_id = :tenant_id";
        if (!empty($id_barang)) {
            $sql .= " AND id_barang = :id_barang";
        }
        if (!empty($kategori)) {
            $sql .= " AND kategori = :kategori";
        }
        if (!empty($search)) {
            $sql .= " AND (kode_barang LIKE :search_kode OR nama_barang LIKE :search_nama OR barcode LIKE :search_barcode)";
        }
        $sql .= " ORDER BY nama_barang ASC, kode_barang ASC";

        $this->db->query($sql);
        $this->db->bind('tenant_id', $tenant_id);
        if (!empty($id_barang)) {
            $this->db->bind('id_barang', (int)$id_barang);
        }
        if (!empty($kategori)) {
            $this->db->bind('kategori', $kategori);
        }
        if (!empty($search)) {
            $like = '%' . $search . '%';
            $this->db->bind('search_kode', $like);
            $this->db->bind('search_nama', $like);
            $this->db->bind('search_barcode', $like);
        }
        return $this->db->resultSet() ?: [];
    }

    private function getQtyByItemRange($tenant_id, $startDate = null, $endDate = null, $endInclusive = true, $isJasa = false) {
        $map = [];
        $endOp = $endInclusive ? '<=' : '<';

        // 1. Masuk dari Pembelian
        $sqlBeli = "SELECT pd.id_barang, SUM(pd.kuantitas) AS qty
                    FROM pembelian_detail pd
                    JOIN pembelian p ON pd.id_pembelian = p.id_pembelian
                    WHERE p.tenant_id = :tenant_id";
        if ($startDate !== null) $sqlBeli .= " AND p.tanggal_faktur >= :start_date";
        if ($endDate !== null) $sqlBeli .= " AND p.tanggal_faktur {$endOp} :end_date";
        $sqlBeli .= " GROUP BY pd.id_barang";
        $this->bindAndCollectQty($map, $sqlBeli, $tenant_id, $startDate, $endDate, 'masuk_beli');

        // 2. Masuk dari Hasil Produksi (Selesai)
        $sqlProdIn = "SELECT b.id_barang_jadi AS id_barang, SUM(pr.jumlah_target) AS qty
                      FROM produksi pr
                      JOIN bom b ON pr.id_bom = b.id AND b.tenant_id = pr.tenant_id
                      WHERE pr.tenant_id = :tenant_id AND pr.status = 'Selesai'";
        if ($startDate !== null) $sqlProdIn .= " AND pr.tanggal >= :start_date";
        if ($endDate !== null) $sqlProdIn .= " AND pr.tanggal {$endOp} :end_date";
        $sqlProdIn .= " GROUP BY b.id_barang_jadi";
        $this->bindAndCollectQty($map, $sqlProdIn, $tenant_id, $startDate, $endDate, 'masuk_produksi');

        // 3. Keluar dari Penjualan / POS (non-jasa)
        if (!$isJasa) {
            $sqlJual = "SELECT pjd.id_barang, SUM(pjd.kuantitas) AS qty
                        FROM penjualan_detail pjd
                        JOIN penjualan pj ON pjd.id_penjualan = pj.id_penjualan
                        WHERE pj.tenant_id = :tenant_id";
            if ($startDate !== null) $sqlJual .= " AND pj.tanggal_faktur >= :start_date";
            if ($endDate !== null) $sqlJual .= " AND pj.tanggal_faktur {$endOp} :end_date";
            $sqlJual .= " GROUP BY pjd.id_barang";
            $this->bindAndCollectQty($map, $sqlJual, $tenant_id, $startDate, $endDate, 'keluar_jual');
        }

        // 4. Keluar dari Pemakaian Bahan Produksi (Selesai)
        $sqlProdOut = "SELECT bd.id_bahan_baku AS id_barang, SUM(bd.jumlah * pr.jumlah_target) AS qty
                       FROM produksi pr
                       JOIN bom_detail bd ON pr.id_bom = bd.id_bom
                       WHERE pr.tenant_id = :tenant_id AND pr.status = 'Selesai'";
        if ($startDate !== null) $sqlProdOut .= " AND pr.tanggal >= :start_date";
        if ($endDate !== null) $sqlProdOut .= " AND pr.tanggal {$endOp} :end_date";
        $sqlProdOut .= " GROUP BY bd.id_bahan_baku";
        $this->bindAndCollectQty($map, $sqlProdOut, $tenant_id, $startDate, $endDate, 'keluar_produksi');

        return $map;
    }

    private function bindAndCollectQty(array &$map, $sql, $tenant_id, $startDate, $endDate, $field) {
        $this->db->query($sql);
        $this->db->bind('tenant_id', $tenant_id);
        if ($startDate !== null) $this->db->bind('start_date', $startDate);
        if ($endDate !== null) $this->db->bind('end_date', $endDate);
        $rows = $this->db->resultSet() ?: [];

        foreach ($rows as $row) {
            $id = (int)$row['id_barang'];
            if (!isset($map[$id])) {
                $map[$id] = [
                    'masuk_beli' => 0.0,
                    'masuk_produksi' => 0.0,
                    'keluar_jual' => 0.0,
                    'keluar_produksi' => 0.0,
                ];
            }
            $map[$id][$field] += (float)($row['qty'] ?? 0);
        }
    }

    private function getChronologicalMovements($tenant_id, $tanggal_mulai, $tanggal_selesai, $id_barang = null, $kategori = null, $isJasa = false) {
        $itemFilter = '';
        if (!empty($id_barang)) {
            $itemFilter .= ' AND ms.id_barang = :id_barang';
        }
        if (!empty($kategori)) {
            $itemFilter .= ' AND ms.kategori = :kategori';
        }

        $queries = [];

        // 1. Pembelian (IN)
        $queries[] = [
            'sql' => "SELECT p.tanggal_faktur AS tanggal, 1 AS sort_order, p.id_pembelian AS ref_id, 'pembelian' AS ref_type,
                             p.no_faktur_pembelian AS no_dokumen, 'Pembelian' AS sumber, 'IN' AS tipe_mutasi,
                             ms.id_barang, ms.kode_barang, ms.nama_barang, ms.kategori, ms.satuan, ms.harga_beli,
                             pd.kuantitas AS qty_masuk, 0 AS qty_keluar, pd.harga AS harga_satuan,
                             CONCAT('Pembelian dari ', COALESCE(pm.nama_pemasok, '-'), CASE WHEN p.keterangan IS NOT NULL AND p.keterangan != '' THEN CONCAT(' — ', p.keterangan) ELSE '' END) AS keterangan
                      FROM pembelian_detail pd
                      JOIN pembelian p ON pd.id_pembelian = p.id_pembelian
                      JOIN master_persediaan ms ON pd.id_barang = ms.id_barang AND ms.tenant_id = p.tenant_id
                      LEFT JOIN pemasok pm ON p.id_pemasok = pm.id_pemasok AND pm.tenant_id = p.tenant_id
                      WHERE p.tenant_id = :tenant_id
                        AND p.tanggal_faktur BETWEEN :tanggal_mulai AND :tanggal_selesai" . $itemFilter,
        ];

        // 2. Hasil Produksi (IN)
        $queries[] = [
            'sql' => "SELECT pr.tanggal AS tanggal, 2 AS sort_order, pr.id AS ref_id, 'produksi' AS ref_type,
                             pr.no_produksi AS no_dokumen, 'Hasil Produksi' AS sumber, 'IN' AS tipe_mutasi,
                             ms.id_barang, ms.kode_barang, ms.nama_barang, ms.kategori, ms.satuan, ms.harga_beli,
                             pr.jumlah_target AS qty_masuk, 0 AS qty_keluar, ms.harga_beli AS harga_satuan,
                             CONCAT('Hasil produksi: ', COALESCE(b.nama_bom, '-')) AS keterangan
                      FROM produksi pr
                      JOIN bom b ON pr.id_bom = b.id AND b.tenant_id = pr.tenant_id
                      JOIN master_persediaan ms ON b.id_barang_jadi = ms.id_barang AND ms.tenant_id = pr.tenant_id
                      WHERE pr.tenant_id = :tenant_id
                        AND pr.status = 'Selesai'
                        AND pr.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai" . $itemFilter,
        ];

        // 3. Penjualan / POS (OUT)
        if (!$isJasa) {
            $queries[] = [
                'sql' => "SELECT pj.tanggal_faktur AS tanggal, 3 AS sort_order, pj.id_penjualan AS ref_id, 'penjualan' AS ref_type,
                                 pj.no_faktur AS no_dokumen, 'Penjualan' AS sumber, 'OUT' AS tipe_mutasi,
                                 ms.id_barang, ms.kode_barang, ms.nama_barang, ms.kategori, ms.satuan, ms.harga_beli,
                                 0 AS qty_masuk, pjd.kuantitas AS qty_keluar, ms.harga_beli AS harga_satuan,
                                 CONCAT('Penjualan kpd ', COALESCE(pl.nama_pelanggan, '-'), CASE WHEN pj.keterangan IS NOT NULL AND pj.keterangan != '' THEN CONCAT(' — ', pj.keterangan) ELSE '' END) AS keterangan
                          FROM penjualan_detail pjd
                          JOIN penjualan pj ON pjd.id_penjualan = pj.id_penjualan
                          JOIN master_persediaan ms ON pjd.id_barang = ms.id_barang AND ms.tenant_id = pj.tenant_id
                          LEFT JOIN pelanggan pl ON pj.id_pelanggan = pl.id_pelanggan AND pl.tenant_id = pj.tenant_id
                          WHERE pj.tenant_id = :tenant_id
                            AND pj.tanggal_faktur BETWEEN :tanggal_mulai AND :tanggal_selesai" . $itemFilter,
            ];
        }

        // 4. Pemakaian Produksi (OUT)
        $queries[] = [
            'sql' => "SELECT pr.tanggal AS tanggal, 4 AS sort_order, pr.id AS ref_id, 'produksi' AS ref_type,
                             pr.no_produksi AS no_dokumen, 'Pemakaian Produksi' AS sumber, 'OUT' AS tipe_mutasi,
                             ms.id_barang, ms.kode_barang, ms.nama_barang, ms.kategori, ms.satuan, ms.harga_beli,
                             0 AS qty_masuk, (bd.jumlah * pr.jumlah_target) AS qty_keluar, ms.harga_beli AS harga_satuan,
                             CONCAT('Pemakaian bahan baku: ', COALESCE(b.nama_bom, '-')) AS keterangan
                      FROM produksi pr
                      JOIN bom b ON pr.id_bom = b.id AND b.tenant_id = pr.tenant_id
                      JOIN bom_detail bd ON pr.id_bom = bd.id_bom
                      JOIN master_persediaan ms ON bd.id_bahan_baku = ms.id_barang AND ms.tenant_id = pr.tenant_id
                      WHERE pr.tenant_id = :tenant_id
                        AND pr.status = 'Selesai'
                        AND pr.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai" . $itemFilter,
        ];

        $all = [];
        foreach ($queries as $q) {
            $this->db->query($q['sql']);
            $this->db->bind('tenant_id', $tenant_id);
            $this->db->bind('tanggal_mulai', $tanggal_mulai);
            $this->db->bind('tanggal_selesai', $tanggal_selesai);
            if (!empty($id_barang)) {
                $this->db->bind('id_barang', (int)$id_barang);
            }
            if (!empty($kategori)) {
                $this->db->bind('kategori', $kategori);
            }
            $rows = $this->db->resultSet() ?: [];
            foreach ($rows as $r) {
                $all[] = $r;
            }
        }

        usort($all, function ($a, $b) {
            $cmp = strcmp((string)$a['tanggal'], (string)$b['tanggal']);
            if ($cmp !== 0) return $cmp;
            $cmpSort = ((int)$a['sort_order']) <=> ((int)$b['sort_order']);
            if ($cmpSort !== 0) return $cmpSort;
            $cmpId = ((int)$a['ref_id']) <=> ((int)$b['ref_id']);
            if ($cmpId !== 0) return $cmpId;
            return strcmp((string)$a['kode_barang'], (string)$b['kode_barang']);
        });

        return $all;
    }
}