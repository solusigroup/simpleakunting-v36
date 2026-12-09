<?php

class Akun_model {
    private $table = 'akun';
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getAllAkun($tenant_id)
    {
        $this->db->query('SELECT * FROM ' . $this->table . ' WHERE tenant_id = :tenant_id ORDER BY kode_akun ASC');
        $this->db->bind('tenant_id', $tenant_id);
        return $this->db->resultSet();
    }

    /**
     * Hitung ringkasan keseimbangan (Debit vs Kredit) dari saldo_awal seluruh akun Detail.
     *
     * @param array $akunList Daftar baris akun dari tabel akun
     * @param string|null $excludeKode Kode akun yang dikecualikan (misal saat mode edit)
     * @return array
     */
    public function summarizeSaldoAwal(array $akunList, $excludeKode = null)
    {
        $totalDebit = 0.0;
        $totalKredit = 0.0;
        $filledCount = 0;

        foreach ($akunList as $akun) {
            if (($akun['tipe_akun'] ?? '') === 'Header') {
                continue;
            }
            if ($excludeKode !== null && (string)($akun['kode_akun'] ?? '') === (string)$excludeKode) {
                continue;
            }

            $saldoAwal = (float)($akun['saldo_awal'] ?? 0);
            $posisi = $akun['posisi_saldo_normal'] ?? $akun['saldo_normal'] ?? 'Debit';

            if (abs($saldoAwal) >= 0.01) {
                $filledCount++;
            }

            if (($posisi === 'Debit' && $saldoAwal >= 0) || ($posisi === 'Kredit' && $saldoAwal < 0)) {
                $totalDebit += abs($saldoAwal);
            } else {
                $totalKredit += abs($saldoAwal);
            }
        }

        $totalDebit = round($totalDebit, 2);
        $totalKredit = round($totalKredit, 2);
        $selisih = round($totalDebit - $totalKredit, 2);
        $selisihAbs = round(abs($selisih), 2);
        $isBalanced = $selisihAbs < 0.01;
        $hasEntries = ($totalDebit >= 0.01 || $totalKredit >= 0.01 || $filledCount > 0);
        $sisiKurang = $isBalanced ? null : ($selisih > 0 ? 'Kredit' : 'Debit');

        return [
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'selisih' => $selisih,
            'selisih_abs' => $selisihAbs,
            'is_balanced' => $isBalanced,
            'has_entries' => $hasEntries,
            'sisi_kurang' => $sisiKurang,
            'filled_count' => $filledCount,
        ];
    }

    /**
     * Ambil ringkasan keseimbangan saldo awal untuk satu tenant.
     *
     * @param int|null $tenant_id
     * @param string|null $excludeKode
     * @return array
     */
    public function getSaldoAwalSummary($tenant_id, $excludeKode = null)
    {
        $akunList = $this->getAllAkun($tenant_id);
        return $this->summarizeSaldoAwal(is_array($akunList) ? $akunList : [], $excludeKode);
    }

    public function tambahDataAkun($data, $tenant_id)
    {
        // Keamanan: Saldo awal untuk Header selalu 0
        $saldo_awal = ($data['tipe_akun'] == 'Header') ? 0.00 : ($data['saldo_awal'] ?? 0.00);

        $query = "INSERT INTO {$this->table} (tenant_id, kode_akun, nama_akun, tipe_akun, saldo_normal, posisi_saldo_normal, saldo_awal) 
                  VALUES (:tenant_id, :kode_akun, :nama_akun, :tipe_akun, :saldo_normal, :posisi_saldo_normal, :saldo_awal)";
        
        $this->db->query($query);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->bind('kode_akun', $data['kode_akun']);
        $this->db->bind('nama_akun', $data['nama_akun']);
        $this->db->bind('tipe_akun', $data['tipe_akun']);
        $this->db->bind('saldo_normal', $data['posisi_saldo_normal']); // Use the same value for compatibility
        $this->db->bind('posisi_saldo_normal', $data['posisi_saldo_normal']);
        $this->db->bind('saldo_awal', $saldo_awal);
        
        $this->db->execute();
        return $this->db->rowCount();
    }

    /**
     * FUNGSI YANG DIPERBARUI dengan logika keamanan untuk Saldo Awal.
     */
    public function ubahDataAkun($data, $tenant_id)
    {
        // **LOGIKA BARU: Pastikan saldo awal untuk Header selalu 0 di sisi server**
        $saldo_awal = ($data['tipe_akun'] == 'Header') ? 0.00 : ($data['saldo_awal'] ?? 0.00);

        $query = "UPDATE {$this->table} SET 
                    nama_akun = :nama_akun,
                    tipe_akun = :tipe_akun,
                    saldo_normal = :saldo_normal,
                    posisi_saldo_normal = :posisi_saldo_normal,
                    saldo_awal = :saldo_awal
                  WHERE kode_akun = :kode_akun AND tenant_id = :tenant_id";
        
        $this->db->query($query);
        $this->db->bind('nama_akun', $data['nama_akun']);
        $this->db->bind('tipe_akun', $data['tipe_akun']);
        $this->db->bind('saldo_normal', $data['posisi_saldo_normal']);
        $this->db->bind('posisi_saldo_normal', $data['posisi_saldo_normal']);
        $this->db->bind('saldo_awal', $saldo_awal); 
        $this->db->bind('kode_akun', $data['kode_akun']);
        $this->db->bind('tenant_id', $tenant_id);
        
        $this->db->execute();
        return $this->db->rowCount();
    }

    public function importFromExcel($data, $tenant_id)
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS=0; DELETE FROM ' . $this->table . ' WHERE tenant_id = :tenant_id; SET FOREIGN_KEY_CHECKS=1;');
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->execute();

        $rowCount = 0;
        foreach ($data as $akun) {
            if (!empty($akun['kode_akun'])) {
                $this->tambahDataAkun($akun, $tenant_id);
                $rowCount++;
            }
        }
        return $rowCount;
    }

    public function ensureCentralKepmendesaTable()
    {
        try {
            $this->db->query("SHOW TABLES LIKE 'central_akun_kepmendesa'");
            $res = $this->db->resultSet();
            $needMigration = empty($res);
            if (!$needMigration) {
                $this->db->query("SELECT COUNT(*) as c FROM central_akun_kepmendesa");
                $cnt = $this->db->single();
                if (($cnt['c'] ?? 0) == 0) {
                    $needMigration = true;
                }
            }

            if ($needMigration) {
                $possiblePaths = [
                    dirname(__DIR__, 2) . '/public/migrations/create_central_akun_kepmendesa.sql',
                    __DIR__ . '/../../public/migrations/create_central_akun_kepmendesa.sql',
                    dirname(__DIR__, 2) . '/migrations/create_central_akun_kepmendesa.sql'
                ];
                if (isset($_SERVER['DOCUMENT_ROOT'])) {
                    $docRoot = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\');
                    $possiblePaths[] = $docRoot . '/migrations/create_central_akun_kepmendesa.sql';
                    $possiblePaths[] = $docRoot . '/public/migrations/create_central_akun_kepmendesa.sql';
                }

                $sqlFile = null;
                foreach ($possiblePaths as $p) {
                    if (file_exists($p)) {
                        $sqlFile = $p;
                        break;
                    }
                }

                if ($sqlFile && file_exists($sqlFile)) {
                    $sql = file_get_contents($sqlFile);
                    if (!empty($sql)) {
                        try {
                            $this->db->dbh->exec($sql);
                        } catch (\PDOException $pe) {
                            $queries = explode(";\n", str_replace("\r\n", "\n", $sql));
                            foreach ($queries as $q) {
                                $trimmed = trim($q);
                                if (!empty($trimmed)) {
                                    $this->db->dbh->exec($trimmed);
                                }
                            }
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            error_log("Error in ensureCentralKepmendesaTable: " . $e->getMessage());
        }
    }

    public function generateFromCentral($tenant_id, $tipe = 'standar')
    {
        // 1. Bersihkan akun lama untuk tenant ini
        $this->db->query('SET FOREIGN_KEY_CHECKS=0; DELETE FROM ' . $this->table . ' WHERE tenant_id = :tenant_id; SET FOREIGN_KEY_CHECKS=1;');
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->execute();

        // 2. Ambil dari central_akun atau central_akun_kepmendesa
        if ($tipe === 'kepmendesa') {
            $this->ensureCentralKepmendesaTable();
            $this->db->query("SELECT kode_akun, nama_akun, tipe_akun, posisi_saldo_normal FROM central_akun_kepmendesa ORDER BY kode_akun ASC");
            $central = $this->db->resultSet();

            // Default pengaturan akun perusahaan sesuai Kepmendesa 136
            $this->db->query("UPDATE perusahaan SET 
                                akun_piutang_default = '1.1.03.01',
                                akun_utang_default = '2.1.01.01',
                                akun_laba_ditahan = '3.3.01.01',
                                akun_ikhtisar_lr = '3.9.01.01',
                                akun_pajak_penjualan = '2.1.02.01',
                                akun_pajak_pembelian = '1.1.07.04',
                                akun_akumulasi_depresiasi_default = '1.3.07.01',
                                akun_beban_depresiasi_default = '6.1.07.02'
                              WHERE tenant_id = :tenant_id");
            $this->db->bind('tenant_id', $tenant_id);
            $this->db->execute();
        } else {
            $this->db->query("SELECT kode_akun, nama_akun, tipe_akun, posisi_saldo_normal FROM central_akun ORDER BY kode_akun ASC");
            $central = $this->db->resultSet();

            // Default pengaturan akun perusahaan sesuai Standar SAK- EP
            $this->db->query("UPDATE perusahaan SET 
                                akun_piutang_default = '1-1200',
                                akun_utang_default = '2-1100',
                                akun_laba_ditahan = '3-2000',
                                akun_ikhtisar_lr = '3-3000',
                                akun_pajak_penjualan = '2-1200',
                                akun_pajak_pembelian = '1-1400',
                                akun_akumulasi_depresiasi_default = '1-2201',
                                akun_beban_depresiasi_default = '6-5000'
                              WHERE tenant_id = :tenant_id");
            $this->db->bind('tenant_id', $tenant_id);
            $this->db->execute();
        }

        // 3. Masukkan ke tabel akun tenant
        $count = 0;
        foreach ($central as $acc) {
            $data = [
                'kode_akun' => $acc['kode_akun'],
                'nama_akun' => $acc['nama_akun'],
                'tipe_akun' => $acc['tipe_akun'],
                'posisi_saldo_normal' => $acc['posisi_saldo_normal'],
                'saldo_awal' => 0
            ];
            $this->tambahDataAkun($data, $tenant_id);
            $count++;
        }
        return $count;
    }

    public function hapusDataAkun($kode, $tenant_id)
    {
        $query = "DELETE FROM {$this->table} WHERE kode_akun = :kode_akun AND tenant_id = :tenant_id";
        $this->db->query($query);
        $this->db->bind('kode_akun', $kode);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->execute();
        return $this->db->rowCount();
    }

    public function getAkunByKode($kode, $tenant_id)
    {
        $this->db->query('SELECT * FROM ' . $this->table . ' WHERE kode_akun=:kode_akun AND tenant_id = :tenant_id');
        $this->db->bind('kode_akun', $kode);
        $this->db->bind('tenant_id', $tenant_id);
        return $this->db->single();
    }
    
    public function isKodeAkunExists($kode, $tenant_id)
    {
        $this->db->query('SELECT 1 FROM ' . $this->table . ' WHERE kode_akun = :kode_akun AND tenant_id = :tenant_id');
        $this->db->bind('kode_akun', $kode);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->execute();
        return $this->db->rowCount() > 0;
    }

    public function getAkunKasBank($tenant_id)
    {
        $this->db->query("SELECT * FROM " . $this->table . " 
                          WHERE (kode_akun LIKE '1-%' OR kode_akun LIKE '1.%')
                          AND (tipe_akun IN ('Kas & Bank', 'Kas', 'Bank') OR kode_akun LIKE '1-11%' OR kode_akun LIKE '1.1.01%' OR kode_akun LIKE '1.1.02%' OR kode_akun LIKE '1-1000%' OR nama_akun LIKE '%Kas%' OR nama_akun LIKE '%Bank%') 
                          AND tipe_akun != 'Header' 
                          AND nama_akun NOT LIKE '%Beban%'
                          AND nama_akun NOT LIKE '%Utang%'
                          AND nama_akun NOT LIKE '%Hutang%'
                          AND tenant_id = :tenant_id 
                          ORDER BY kode_akun ASC");
        $this->db->bind('tenant_id', $tenant_id);
        return $this->db->resultSet();
    }

    public function isAkunKasBank($kode_akun, $tenant_id)
    {
        $this->db->query("SELECT 1 FROM " . $this->table . " 
                          WHERE kode_akun = :kode 
                          AND (kode_akun LIKE '1-%' OR kode_akun LIKE '1.%')
                          AND (tipe_akun IN ('Kas & Bank', 'Kas', 'Bank') OR kode_akun LIKE '1-11%' OR kode_akun LIKE '1.1.01%' OR kode_akun LIKE '1.1.02%' OR kode_akun LIKE '1-1000%' OR nama_akun LIKE '%Kas%' OR nama_akun LIKE '%Bank%') 
                          AND tipe_akun != 'Header' 
                          AND nama_akun NOT LIKE '%Beban%'
                          AND nama_akun NOT LIKE '%Utang%'
                          AND nama_akun NOT LIKE '%Hutang%'
                          AND tenant_id = :tenant_id");
        $this->db->bind('kode', $kode_akun);
        $this->db->bind('tenant_id', $tenant_id);
        $this->db->execute();
        return $this->db->rowCount() > 0;
    }

    public function getSaldoAkun($kode_akun, $tenant_id)
    {
        // Ambil info posisi normal dan saldo awal
        $this->db->query("SELECT posisi_saldo_normal, saldo_awal FROM " . $this->table . " WHERE kode_akun = :kode AND tenant_id = :tid");
        $this->db->bind('kode', $kode_akun);
        $this->db->bind('tid', $tenant_id);
        $akun = $this->db->single();
        if (!$akun) return 0;

        // Hitung total mutasi dari jurnal
        $this->db->query("SELECT SUM(jd.debit) as total_debit, SUM(jd.kredit) as total_kredit 
                          FROM jurnal_detail jd 
                          JOIN jurnal_umum ju ON jd.id_jurnal = ju.id_jurnal 
                          WHERE jd.kode_akun = :kode AND ju.tenant_id = :tid");
        $this->db->bind('kode', $kode_akun);
        $this->db->bind('tid', $tenant_id);
        $trx = $this->db->single();

        $saldo = (float)($akun['saldo_awal'] ?? 0);
        if (($akun['posisi_saldo_normal'] ?? 'Debit') == 'Debit') {
            $saldo += ((float)($trx['total_debit'] ?? 0) - (float)($trx['total_kredit'] ?? 0));
        } else {
            $saldo += ((float)($trx['total_kredit'] ?? 0) - (float)($trx['total_debit'] ?? 0));
        }
        return $saldo;
    }

    /**
     * Akumulasi saldo akun detail ke akun parent/header sesuai hierarki kode COA.
     *
     * @param array $akunList Daftar akun dari tabel akun
     * @param string $valueField Nama field nilai yang diakumulasi (mis. 'saldo_awal' atau 'saldo_terkini')
     * @return array
     */
    public function calculateHeaderBalances(array $akunList, string $valueField = 'saldo_awal'): array
    {
        $balances = [];
        foreach ($akunList as $akun) {
            $balances[$akun['kode_akun']] = (float)($akun[$valueField] ?? 0);
        }
        krsort($balances);
        foreach ($balances as $kode => $saldo) {
            if (strpos($kode, '-') !== false) {
                $parts = explode('-', $kode);
                if (count($parts) > 1) {
                    $subcode = $parts[1];
                    for ($i = strlen($subcode) - 1; $i >= 0; $i--) {
                        if ($subcode[$i] != '0') {
                            $parentSubcode = substr($subcode, 0, $i) . str_repeat('0', strlen($subcode) - $i);
                            $parentKode = $parts[0] . '-' . $parentSubcode;
                            if (isset($balances[$parentKode]) && $parentKode != $kode) {
                                $balances[$parentKode] += $saldo;
                            }
                            $subcode = $parentSubcode;
                        }
                    }
                }
            } elseif (strpos($kode, '.') !== false) {
                $parts = explode('.', $kode);
                if (count($parts) === 4) {
                    if ($parts[3] !== '00') {
                        $p3 = "{$parts[0]}.{$parts[1]}.{$parts[2]}.00";
                        if (isset($balances[$p3]) && $p3 !== $kode) {
                            $balances[$p3] += $saldo;
                        }
                    }
                    if ($parts[2] !== '00') {
                        $p2 = "{$parts[0]}.{$parts[1]}.00.00";
                        if (isset($balances[$p2]) && $p2 !== $kode) {
                            $balances[$p2] += $saldo;
                        }
                    }
                    if ($parts[1] !== '0') {
                        $p1 = "{$parts[0]}.0.01.00";
                        if (!isset($balances[$p1])) {
                            $p1 = "{$parts[0]}.0.00.00";
                        }
                        if (isset($balances[$p1]) && $p1 !== $kode) {
                            $balances[$p1] += $saldo;
                        }
                    }
                }
            }
        }

        $finalList = [];
        foreach ($akunList as $akun) {
            $processedAkun = $akun;
            if (isset($balances[$akun['kode_akun']])) {
                $processedAkun[$valueField] = $balances[$akun['kode_akun']];
            }
            $finalList[] = $processedAkun;
        }
        return $finalList;
    }

    /**
     * Mengambil ringkasan saldo terkini header COA "Kas & Bank" (atau agregat akun Kas & Bank jika template COA tidak memiliki header bernama "Kas & Bank").
     *
     * @param int|null $tenant_id
     * @return array{saldo: float, kode_akun: string|null, nama_akun: string}
     */
    public function getKasBankHeaderSummary($tenant_id = null): array
    {
        if ($tenant_id !== null) {
            $this->db->query("
                SELECT a.tenant_id, a.kode_akun, a.nama_akun, a.tipe_akun, a.posisi_saldo_normal, a.saldo_awal,
                       COALESCE(trx.total_debit, 0) AS total_debit,
                       COALESCE(trx.total_kredit, 0) AS total_kredit
                FROM {$this->table} a
                LEFT JOIN (
                    SELECT jd.kode_akun,
                           SUM(jd.debit) AS total_debit,
                           SUM(jd.kredit) AS total_kredit
                    FROM jurnal_detail jd
                    JOIN jurnal_umum ju ON jd.id_jurnal = ju.id_jurnal
                    WHERE ju.tenant_id = :tid_trx
                    GROUP BY jd.kode_akun
                ) trx ON a.kode_akun = trx.kode_akun
                WHERE a.tenant_id = :tid_akun
                ORDER BY a.kode_akun ASC
            ");
            $this->db->bind('tid_trx', $tenant_id);
            $this->db->bind('tid_akun', $tenant_id);
            $rows = $this->db->resultSet();
            return $this->_resolveTenantKasBankHeader(is_array($rows) ? $rows : []);
        }

        $this->db->query("
            SELECT a.tenant_id, a.kode_akun, a.nama_akun, a.tipe_akun, a.posisi_saldo_normal, a.saldo_awal,
                   COALESCE(trx.total_debit, 0) AS total_debit,
                   COALESCE(trx.total_kredit, 0) AS total_kredit
            FROM {$this->table} a
            LEFT JOIN (
                SELECT ju.tenant_id, jd.kode_akun,
                       SUM(jd.debit) AS total_debit,
                       SUM(jd.kredit) AS total_kredit
                FROM jurnal_detail jd
                JOIN jurnal_umum ju ON jd.id_jurnal = ju.id_jurnal
                GROUP BY ju.tenant_id, jd.kode_akun
            ) trx ON a.tenant_id = trx.tenant_id AND a.kode_akun = trx.kode_akun
            ORDER BY a.tenant_id ASC, a.kode_akun ASC
        ");
        $rows = $this->db->resultSet();
        $byTenant = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $tid = (string)($row['tenant_id'] ?? '0');
            $byTenant[$tid][] = $row;
        }

        $totalSaldo = 0.0;
        foreach ($byTenant as $tenantRows) {
            $summary = $this->_resolveTenantKasBankHeader($tenantRows);
            $totalSaldo += $summary['saldo'];
        }

        return [
            'saldo' => $totalSaldo,
            'kode_akun' => null,
            'nama_akun' => 'Kas & Bank',
        ];
    }

    private function _resolveTenantKasBankHeader(array $akunRows): array
    {
        if (empty($akunRows)) {
            return ['saldo' => 0.0, 'kode_akun' => null, 'nama_akun' => 'Kas & Bank'];
        }

        foreach ($akunRows as &$row) {
            $saldo = (float)($row['saldo_awal'] ?? 0);
            $debit = (float)($row['total_debit'] ?? 0);
            $kredit = (float)($row['total_kredit'] ?? 0);
            $posisi = $row['posisi_saldo_normal'] ?? 'Debit';
            $saldo += ($posisi === 'Debit') ? ($debit - $kredit) : ($kredit - $debit);
            $row['saldo_terkini'] = $saldo;
        }
        unset($row);

        $rolledUp = $this->calculateHeaderBalances($akunRows, 'saldo_terkini');

        $headerMatch = null;
        $detailMatch = null;
        foreach ($rolledUp as $akun) {
            $namaLower = strtolower(trim((string)($akun['nama_akun'] ?? '')));
            if ($namaLower === 'kas & bank' || $namaLower === 'kas dan bank') {
                if (($akun['tipe_akun'] ?? '') === 'Header') {
                    $headerMatch = $akun;
                    break;
                }
                if ($detailMatch === null) {
                    $detailMatch = $akun;
                }
            }
        }

        $matched = $headerMatch ?? $detailMatch;
        if ($matched !== null) {
            return [
                'saldo' => (float)$matched['saldo_terkini'],
                'kode_akun' => $matched['kode_akun'],
                'nama_akun' => $matched['nama_akun'],
            ];
        }

        $totalKasBank = 0.0;
        foreach ($akunRows as $akun) {
            if (($akun['tipe_akun'] ?? '') === 'Header') {
                continue;
            }
            $kode = (string)($akun['kode_akun'] ?? '');
            $nama = (string)($akun['nama_akun'] ?? '');
            $tipe = (string)($akun['tipe_akun'] ?? '');

            $isAssetPrefix = (strpos($kode, '1-') === 0 || strpos($kode, '1.') === 0);
            if (!$isAssetPrefix) {
                continue;
            }
            if (stripos($nama, 'Beban') !== false || stripos($nama, 'Utang') !== false || stripos($nama, 'Hutang') !== false) {
                continue;
            }

            $isKasBank = in_array($tipe, ['Kas & Bank', 'Kas', 'Bank'], true)
                || strpos($kode, '1-11') === 0
                || strpos($kode, '1.1.01') === 0
                || strpos($kode, '1.1.02') === 0
                || strpos($kode, '1-1000') === 0
                || stripos($nama, 'Kas') !== false
                || stripos($nama, 'Bank') !== false;

            if ($isKasBank) {
                $totalKasBank += (float)$akun['saldo_terkini'];
            }
        }

        return [
            'saldo' => $totalKasBank,
            'kode_akun' => null,
            'nama_akun' => 'Kas & Bank',
        ];
    }
}