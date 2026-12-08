<?php

// Menggunakan kelas-kelas dari library PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;

class Akun extends Controller {

    public function index()
    {
        $data['judul'] = 'Daftar Akun';
        $akun_model = $this->model('Akun');
        $semuaAkun = $akun_model->getAllAkun($this->tenantId());
        $data['saldo_summary'] = $akun_model->summarizeSaldoAwal(is_array($semuaAkun) ? $semuaAkun : []);
        $data['akun'] = $this->_calculateHeaderBalances($semuaAkun);
        $this->view('templates/header', $data);
        $this->view('akun/index', $data);
        $this->view('templates/footer');
    }

    public function tambah()
    {
        $data['judul'] = 'Tambah Akun Baru';
        $data['saldo_summary'] = $this->model('Akun')->getSaldoAwalSummary($this->tenantId());
        $this->view('templates/header', $data);
        $this->view('akun/tambah', $data);
        $this->view('templates/footer');
    }

    public function simpan()
    {
        $akun_model = $this->model('Akun');
        $kode_akun = $_POST['kode_akun'];
        if ($akun_model->isKodeAkunExists($kode_akun, $this->tenantId())) {
            Flash::setFlash("Gagal! Kode Akun <strong>{$kode_akun}</strong> sudah digunakan.", 'danger');
            header('Location: ' . BASEURL . '/akun');
            exit;
        }
        if ($akun_model->tambahDataAkun($_POST, $this->tenantId()) > 0) {
            Logger::log('CREATE_AKUN', 'Bagan Akun', "Menambahkan akun '{$kode_akun} - " . ($_POST['nama_akun'] ?? '') . "'.", [
                'record_id' => $kode_akun,
                'new_values' => $_POST
            ]);
            $summary = $akun_model->getSaldoAwalSummary($this->tenantId());
            Flash::setFlash('Data akun berhasil ditambahkan.' . $this->_buildSaldoStatusFlashSuffix($summary), 'success');
        } else {
            Flash::setFlash('Gagal menambahkan data akun karena kesalahan teknis.', 'danger');
        }
        header('Location: ' . BASEURL . '/akun');
        exit;
    }

    public function edit($kode)
    {
        $data['judul'] = 'Edit Data Akun';
        $akun_model = $this->model('Akun');
        $akun = $akun_model->getAkunByKode($kode, $this->tenantId());
        if (!$akun) {
            Flash::setFlash('Data akun tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/akun');
            exit;
        }
        $data['akun'] = $akun;
        $data['saldo_summary'] = $akun_model->getSaldoAwalSummary($this->tenantId());
        $data['saldo_summary_other'] = $akun_model->getSaldoAwalSummary($this->tenantId(), $kode);
        $this->view('templates/header', $data);
        $this->view('akun/edit', $data);
        $this->view('templates/footer');
    }

    public function update()
    {
        $akun_model = $this->model('Akun');
        $kode = $_POST['kode_akun'] ?? '';
        $oldAkun = $kode ? $akun_model->getAkunByKode($kode, $this->tenantId()) : null;
        if ($akun_model->ubahDataAkun($_POST, $this->tenantId()) > 0) {
            Logger::log('UPDATE_AKUN', 'Bagan Akun', "Memperbarui akun '{$kode} - " . ($_POST['nama_akun'] ?? '') . "'.", [
                'record_id' => $kode,
                'old_values' => $oldAkun,
                'new_values' => $_POST
            ]);
            $summary = $akun_model->getSaldoAwalSummary($this->tenantId());
            Flash::setFlash('Data akun berhasil diubah.' . $this->_buildSaldoStatusFlashSuffix($summary), 'success');
        } else {
            Flash::setFlash('Gagal mengubah data akun.', 'danger');
        }
        header('Location: ' . BASEURL . '/akun');
        exit;
    }

    public function hapus($kode)
    {
        $akun_model = $this->model('Akun');
        $oldAkun = $akun_model->getAkunByKode($kode, $this->tenantId());
        if ($akun_model->hapusDataAkun($kode, $this->tenantId()) > 0) {
            Logger::log('DELETE_AKUN', 'Bagan Akun', "Menghapus akun '{$kode}" . ($oldAkun ? " - {$oldAkun['nama_akun']}" : '') . "'.", [
                'record_id' => $kode,
                'old_values' => $oldAkun
            ]);
            $summary = $akun_model->getSaldoAwalSummary($this->tenantId());
            Flash::setFlash('Data akun berhasil dihapus.' . $this->_buildSaldoStatusFlashSuffix($summary), 'success');
        } else {
            Flash::setFlash('Gagal menghapus data akun.', 'danger');
        }
        header('Location: ' . BASEURL . '/akun');
        exit;
    }

    public function impor()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] == 0) {
            $fileTmpPath = $_FILES['file_excel']['tmp_name'];
            try {
                $spreadsheet = IOFactory::load($fileTmpPath);
                $sheet = $spreadsheet->getActiveSheet();
                $highestRow = $sheet->getHighestRow();
                $dataToInsert = [];

                for ($row = 2; $row <= $highestRow; $row++) {
                    $kode = $sheet->getCell('A' . $row)->getValue();
                    $nama = $sheet->getCell('B' . $row)->getValue();
                    $tipe = $sheet->getCell('C' . $row)->getValue();
                    $saldo_normal = $sheet->getCell('D' . $row)->getValue();
                    $saldo_awal = $sheet->getCell('E' . $row)->getValue();

                    if (!empty($kode) && !empty($nama)) {
                        $cleanTipe = (ucfirst(strtolower($tipe)) == 'Header') ? 'Header' : 'Detail';
                        
                        $dataToInsert[] = [
                            'kode_akun' => (string) $kode,
                            'nama_akun' => (string) $nama,
                            'tipe_akun' => $cleanTipe,
                            'posisi_saldo_normal' => (ucfirst(strtolower($saldo_normal)) == 'Debit') ? 'Debit' : 'Kredit',
                            'saldo_awal' => ($cleanTipe == 'Header') ? 0.00 : (float) $saldo_awal
                        ];
                    }
                }
                if (!empty($dataToInsert)) {
                    $akun_model = $this->model('Akun');
                    $akun_model->importFromExcel($dataToInsert, $this->tenantId());
                    Logger::log('IMPORT_AKUN', 'Bagan Akun', 'Mengimpor ' . count($dataToInsert) . ' akun dari file Excel.', [
                        'new_values' => ['jumlah_akun' => count($dataToInsert)]
                    ]);
                    $summary = $akun_model->getSaldoAwalSummary($this->tenantId());
                    Flash::setFlash('Data akun berhasil diimpor.' . $this->_buildSaldoStatusFlashSuffix($summary), 'success');
                }
            } catch (Exception $e) {
                Flash::setFlash('Gagal mengimpor data: ' . $e->getMessage(), 'danger');
            }
        }
        header('Location: ' . BASEURL . '/akun');
        exit;
    }

    public function generate_central()
    {
        if (Auth::isAdmin() || Auth::isManager()) {
            $tipe = $_GET['tipe'] ?? $_POST['tipe'] ?? 'standar';
            $tipe = ($tipe === 'kepmendesa') ? 'kepmendesa' : 'standar';
            $count = $this->model('Akun')->generateFromCentral($this->tenantId(), $tipe);
            if ($count > 0) {
                $label = ($tipe === 'kepmendesa') ? 'Kepmendesa No. 136 Tahun 2022 (BUMDesa)' : 'Standar SAK- EP';
                Logger::log('GENERATE_COA', 'Bagan Akun', "Generate {$count} akun dari template {$label}.", [
                    'new_values' => ['tipe' => $tipe, 'jumlah_akun' => $count]
                ]);
                Flash::setFlash("Berhasil! {$count} akun telah di-generate menggunakan template {$label}.", 'success');
            } else {
                Flash::setFlash('Gagal men-generate akun. Data Central mungkin kosong.', 'danger');
            }
        } else {
            Flash::setFlash('Akses ditolak.', 'danger');
        }
        header('Location: ' . BASEURL . '/akun');
        exit;
    }

    public function ekspor()
    {
        $akun_model = $this->model('Akun');
        $semuaAkun = $akun_model->getAllAkun($this->tenantId());
        $dataAkun = $this->_calculateHeaderBalances($semuaAkun);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'Daftar Akun - SIMPLE AKUNTING');
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->setCellValue('A3', 'Kode Akun');
        $sheet->setCellValue('B3', 'Nama Akun');
        $sheet->setCellValue('C3', 'Tipe');
        $sheet->setCellValue('D3', 'Saldo Normal');
        $sheet->setCellValue('E3', 'Saldo Awal');
        $sheet->getStyle('A3:E3')->getFont()->setBold(true);

        $row = 4;
        foreach ($dataAkun as $akun) {
            $sheet->setCellValue('A' . $row, $akun['kode_akun']);
            $sheet->setCellValue('B' . $row, $akun['nama_akun']);
            $sheet->setCellValue('C' . $row, $akun['tipe_akun']);
            $sheet->setCellValue('D' . $row, $akun['posisi_saldo_normal']);
            $sheet->setCellValue('E' . $row, $akun['saldo_awal']);
            $sheet->getStyle('E' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
            $row++;
        }

        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Daftar_Akun_'.date('Y-m-d').'.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    private function _calculateHeaderBalances($akunList)
    {
        $balances = [];
        foreach ($akunList as $akun) {
            $balances[$akun['kode_akun']] = (float) $akun['saldo_awal'];
        }
        krsort($balances);
        foreach ($balances as $kode => $saldo) {
            if (strpos($kode, '-') !== false) {
                // Format strip: 1-0000, 1-1100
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
                // Format titik: Kepmendesa 136 (X.Y.ZZ.WW)
                $parts = explode('.', $kode);
                if (count($parts) === 4) {
                    // Level 4 (detail): X.Y.ZZ.WW -> akumulasi ke Level 3: X.Y.ZZ.00
                    if ($parts[3] !== '00') {
                        $p3 = "{$parts[0]}.{$parts[1]}.{$parts[2]}.00";
                        if (isset($balances[$p3]) && $p3 !== $kode) {
                            $balances[$p3] += $saldo;
                        }
                    }
                    // Level 3: X.Y.ZZ.00 -> akumulasi ke Level 2: X.Y.00.00
                    if ($parts[2] !== '00') {
                        $p2 = "{$parts[0]}.{$parts[1]}.00.00";
                        if (isset($balances[$p2]) && $p2 !== $kode) {
                            $balances[$p2] += $saldo;
                        }
                    }
                    // Level 2: X.Y.00.00 -> akumulasi ke Level 1: X.0.01.00 atau X.0.00.00
                    if ($parts[1] !== '0') {
                        $p1 = "{$parts[0]}.0.01.00";
                        if (!isset($balances[$p1])) $p1 = "{$parts[0]}.0.00.00";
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
                $processedAkun['saldo_awal'] = $balances[$akun['kode_akun']];
            }
            $finalList[] = $processedAkun;
        }
        return $finalList;
    }

    private function _buildSaldoStatusFlashSuffix(array $summary)
    {
        if (empty($summary['has_entries'])) {
            return ' <br><small>Status Saldo Awal: Belum ada saldo awal yang di-entry (Rp 0,00).</small>';
        }
        if (!empty($summary['is_balanced'])) {
            return ' <br><small><strong>Status Saldo Awal: SUDAH BALANCE</strong> (Total Debit = Kredit: Rp ' . number_format($summary['total_debit'], 2, ',', '.') . ').</small>';
        }
        return ' <br><small><strong>Status Saldo Awal: BELUM BALANCE</strong> (Selisih Rp ' . number_format($summary['selisih_abs'], 2, ',', '.') . ' — kurang di sisi ' . htmlspecialchars($summary['sisi_kurang']) . '). Lanjutkan entry untuk mencapai Balance.</small>';
    }
}

