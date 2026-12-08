<?php

class Controller {
    /**
     * @var Database Properti untuk menyimpan satu instance koneksi database.
     */
    protected $db;

    /**
     * Constructor ini berjalan secara otomatis untuk setiap controller.
     * Ia membuat satu koneksi database yang akan digunakan bersama.
     */
    public function __construct()
    {
        $this->db = new Database;
        Logger::init($this->db);
    }

    /**
     * Metode untuk memuat dan menampilkan file view.
     * @param string $view Path ke file view dari folder 'views'.
     * @param array $data Data yang akan diekstrak menjadi variabel di dalam view.
     */
    public function view($view, $data = [])
    {
        $viewFile = APPROOT . '/app/views/' . $view . '.php';
        
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            die('Error: File view tidak ditemukan di: ' . $viewFile);
        }
    }

    /**
     * @var array Cache untuk menyimpan instance model agar tidak dibuat berulang kali.
     */
    protected $models = [];

    /**
     * Metode untuk memuat file model dan menyuntikkan koneksi database.
     * Menggunakan singleton registry pattern per request.
     * @param string $model Nama file model (tanpa _model.php).
     * @return object Instance dari model yang diminta, yang sudah memiliki koneksi database.
     */
    public function model($model)
    {
        if (!isset($this->models[$model])) {
            // Muat file model
            require_once APPROOT . '/app/models/' . $model . '_model.php';
            
            // Buat instance dari kelas modelnya
            $modelName = $model . '_model';
            // Berikan koneksi database ($this->db) ke constructor model
            $this->models[$model] = new $modelName($this->db);
        }
        
        return $this->models[$model];
    }

    /**
     * Menghasilkan nomor transaksi otomatis berdasarkan prefix dan tanggal.
     * Format: PREFIX/YYYYMMDD/SEQUENTIAL (e.g. PJ/20240509/001)
     */
    protected function generateAutoNumber($prefix, $table, $column, $tenant_id) {
        $date = date('Ymd');
        $pattern = "$prefix/$date/%";
        
        $this->db->query("SELECT MAX($column) as last_no FROM $table WHERE $column LIKE :pattern AND tenant_id = :tenant_id");
        $this->db->bind('pattern', $pattern);
        $this->db->bind('tenant_id', $tenant_id);
        $result = $this->db->single();
        
        $last_no = $result['last_no'];
        $sequence = 1;
        
        if ($last_no) {
            $parts = explode('/', $last_no);
            $sequence = (int)end($parts) + 1;
        }
        
        return "$prefix/$date/" . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Mendapatkan tenant_id dari user yang sedang login.
     * Jika superadmin, bisa mengembalikan null atau ID tertentu tergantung konteks.
     */
    protected function tenantId()
    {
        $user = Auth::user();
        if (!$user) return null;
        
        // Jika ada tenant_id di session (bisa dari login normal atau impersonasi)
        if (isset($user['tenant_id']) && !empty($user['tenant_id'])) {
            return $user['tenant_id'];
        }
        
        // Default untuk Superadmin murni (melihat agregat)
        return null;
    }

    /**
     * Menyiapkan metadata perusahaan & penandatangan standar untuk halaman cetak.
     */
    protected function preparePrintMetadata($tenantId = null)
    {
        $tenantId = $tenantId ?? $this->tenantId();
        $perusahaan = $this->model('Perusahaan')->getPerusahaan($tenantId);
        if (!$perusahaan) {
            $perusahaan = [
                'nama_perusahaan' => '(Perusahaan Belum Diatur)',
                'jenis_usaha' => '',
                'alamat' => '',
                'telepon' => '',
                'email' => '',
                'kota_laporan' => 'Mojokerto',
                'penandatangan_1_id' => null,
                'penandatangan_2_id' => null
            ];
        }

        $userModel = $this->model('User');
        $p1Id = $perusahaan['penandatangan_1_id'] ?? null;
        $user1 = $p1Id ? $userModel->getUserById($p1Id, $tenantId) : null;
        if (!$user1) {
            $user1 = ['nama_user' => '(Belum Diatur)', 'jabatan' => 'Pimpinan'];
        } elseif (!empty($user1['nama_lengkap'])) {
            $user1['nama_user'] = $user1['nama_lengkap'];
        }

        $p2Id = $perusahaan['penandatangan_2_id'] ?? null;
        $user2 = $p2Id ? $userModel->getUserById($p2Id, $tenantId) : null;
        if (!$user2) {
            $user2 = ['nama_user' => '(Belum Diatur)', 'jabatan' => 'Bendahara'];
        } elseif (!empty($user2['nama_lengkap'])) {
            $user2['nama_user'] = $user2['nama_lengkap'];
        }

        return [
            'perusahaan'    => $perusahaan,
            'penandatangan_1' => $user1,
            'penandatangan_2' => $user2,
            'kota_laporan'  => $perusahaan['kota_laporan'] ?? 'Mojokerto',
        ];
    }

    /**
     * Menghasilkan label teks untuk filter Unit Usaha (digunakan pada cetak & ekspor Excel).
     */
    protected function resolveUnitFilterLabel($id_unit, $tenantId = null)
    {
        if (empty($id_unit)) {
            return 'Semua Unit Usaha';
        }
        if ($id_unit === 'umum') {
            return 'Umum / Tanpa Unit';
        }
        $unit = $this->model('Unit')->getUnitById((int)$id_unit, $tenantId ?? $this->tenantId());
        if (!$unit) {
            return 'Unit #' . (int)$id_unit;
        }
        return $unit['nama_unit'] . (!empty($unit['kode_unit']) ? ' (' . $unit['kode_unit'] . ')' : '');
    }

    /**
     * Helper bersama untuk mengekspor tabel data ke file Excel (.xlsx).
     */
    protected function exportToExcel($filename, $sheetTitle, $titleText, $subtitleText, array $headers, array $rows, array $currencyColLetters = [], array $totalsRow = [])
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31, 'UTF-8'));

        $colCount = count($headers);
        $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);

        $sheet->setCellValue('A1', $titleText);
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue('A2', $subtitleText);
        $sheet->mergeCells("A2:{$lastColLetter}2");

        foreach (array_values($headers) as $colIdx => $label) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue($colLetter . '4', $label);
        }
        $sheet->getStyle("A4:{$lastColLetter}4")->getFont()->setBold(true);

        $rowNum = 5;
        foreach ($rows as $rowValues) {
            foreach (array_values($rowValues) as $colIdx => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue($colLetter . $rowNum, $val);
            }
            foreach ($currencyColLetters as $cLetter) {
                $sheet->getStyle($cLetter . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
            }
            $rowNum++;
        }

        if (!empty($totalsRow)) {
            $firstNumericColIdx = $totalsRow['label_colspan'] ?? 1;
            $labelEndLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($firstNumericColIdx);
            $sheet->setCellValue('A' . $rowNum, $totalsRow['label'] ?? 'TOTAL');
            if ($firstNumericColIdx > 1) {
                $sheet->mergeCells("A{$rowNum}:{$labelEndLetter}{$rowNum}");
            }
            foreach (($totalsRow['values'] ?? []) as $colLetter => $val) {
                $sheet->setCellValue($colLetter . $rowNum, $val);
                if (in_array($colLetter, $currencyColLetters, true)) {
                    $sheet->getStyle($colLetter . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
                }
            }
            $sheet->getStyle("A{$rowNum}:{$lastColLetter}{$rowNum}")->getFont()->setBold(true);
        }

        for ($i = 1; $i <= $colCount; $i++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}

