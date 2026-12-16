<?php

// Impor kelas-kelas yang dibutuhkan dari library eksternal
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Dompdf\Dompdf;
use Dompdf\Options;

class Laporan extends Controller {

    public function __construct() {
        parent::__construct();
        if (!Auth::isLoggedIn()) {
            Flash::setFlash('Anda harus login untuk mengakses halaman ini.', 'warning');
            header('Location: ' . BASEURL . '/login');
            exit;
        }
    }

    public function index() {
        $data['judul'] = 'Pusat Laporan';
        $this->view('templates/header', $data);
        $this->view('laporan/index', $data);
        $this->view('templates/footer');
    }

    // --- VIEW METHODS ---

    public function bukuBesar() {
        $data['judul'] = 'Buku Besar';
        $data['akun'] = $this->model('Akun')->getAllAkun($this->tenantId());
        $data['laporan'] = null;
        $data['tanggal_mulai'] = $_POST['tanggal_mulai'] ?? date('Y-m-01');
        $data['tanggal_selesai'] = $_POST['tanggal_selesai'] ?? date('Y-m-t');
        $data['kode_akun_terpilih'] = $_POST['kode_akun'] ?? null;
        $data['id_unit'] = $_POST['id_unit'] ?? null;
        $data['id_program'] = $_POST['id_program'] ?? null;

        if (!empty($data['kode_akun_terpilih'])) {
            $params = [
                'kode_akun' => $data['kode_akun_terpilih'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'id_unit' => $data['id_unit'],
                'id_program' => $data['id_program']
            ];
            $data = array_merge($data, $this->_prepareLaporanData('getBukuBesar', $params));
            $akun_info = $this->model('Akun')->getAkunByKode($data['kode_akun_terpilih'], $this->tenantId());
            $data['nama_akun_terpilih'] = $akun_info['nama_akun'];
        } else {
            $data['perusahaan'] = $this->model('Perusahaan')->getPerusahaan($this->tenantId());
            // Tetap panggil _prepareLaporanData untuk memuat list unit/program meski belum filter akun
            $data = array_merge($data, $this->_prepareLaporanData(null, []));
        }

        $this->view('templates/header', $data);
        $this->view('laporan/bukubesar', $data);
        $this->view('templates/footer');
    }

    public function neracaSaldo() {
        $data['judul'] = 'Neraca Saldo';
        $params = [
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? date('Y-m-d'),
            'id_unit' => $_POST['id_unit'] ?? null
        ];
        $data = array_merge($data, $this->_prepareLaporanData('getNeracaSaldo', $params));
        $data['tanggal_selesai'] = $params['tanggal_selesai'];
        $data['id_unit'] = $params['id_unit'];
        $this->view('templates/header', $data);
        $this->view('laporan/neracasaldo', $data);
        $this->view('templates/footer');
    }

    public function labaRugi() {
        $data['judul'] = 'Laporan Laba Rugi Komparatif';
        $params = [
            'tanggal_mulai_1' => $_POST['tanggal_mulai_1'] ?? date('Y-m-01'),
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1'] ?? date('Y-m-t'),
            'tanggal_mulai_2' => !empty($_POST['tanggal_mulai_2']) ? $_POST['tanggal_mulai_2'] : null,
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2']) ? $_POST['tanggal_selesai_2'] : null,
            'id_unit' => $_POST['id_unit'] ?? null
        ];
        $data = array_merge($data, $this->_prepareLaporanData('getLabaRugi', $params));
        $data = array_merge($data, $params);
        $this->view('templates/header', $data);
        $this->view('laporan/labarugi', $data);
        $this->view('templates/footer');
    }

    public function posisiKeuangan() {
        $data['judul'] = 'Laporan Posisi Keuangan Komparatif';
        $params = [
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1'] ?? date('Y-m-t'),
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2']) ? $_POST['tanggal_selesai_2'] : null,
            'id_unit' => $_POST['id_unit'] ?? null
        ];
        $data = array_merge($data, $this->_prepareLaporanData('getPosisiKeuangan', $params));
        $data = array_merge($data, $params);
        $this->view('templates/header', $data);
        $this->view('laporan/posisikeuangan', $data);
        $this->view('templates/footer');
    }

    public function arusKas() {
        $data['judul'] = 'Laporan Arus Kas';
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? date('Y-m-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? date('Y-m-t'),
            'metode' => $_POST['metode'] ?? 'indirect',
            'id_unit' => $_POST['id_unit'] ?? null
        ];
        $data = array_merge($data, $this->_prepareLaporanData('getArusKas', $params));
        $data = array_merge($data, $params);
        $this->view('templates/header', $data);
        $this->view('laporan/aruskas', $data);
        $this->view('templates/footer');
    }

    public function produksi() {
        $data['judul'] = 'Laporan Produksi';
        $data['tanggal_mulai'] = $_POST['tanggal_mulai'] ?? date('Y-m-01');
        $data['tanggal_selesai'] = $_POST['tanggal_selesai'] ?? date('Y-m-t');
        
        $params = [
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai']
        ];
        
        $data = array_merge($data, $this->_prepareLaporanData('getLaporanProduksi', $params, 'Produksi'));
        
        $this->view('templates/header', $data);
        $this->view('laporan/produksi', $data);
        $this->view('templates/footer');
    }

    public function neracaLajur() {
        $data['judul'] = 'Neraca Lajur (10 Kolom)';
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? date('Y-01-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? date('Y-m-t'),
            'id_unit' => $_POST['id_unit'] ?? null
        ];
        $data = array_merge($data, $this->_prepareLaporanData('getNeracaLajurLengkap', $params));
        $data = array_merge($data, $params);
        $this->view('templates/header', $data);
        $this->view('laporan/neracalajur', $data);
        $this->view('templates/footer');
    }

    public function perubahanEkuitas() {
        $data['judul'] = 'Laporan Perubahan Ekuitas';
        $params = [
            'tanggal_mulai_1' => $_POST['tanggal_mulai_1'] ?? date('Y-01-01'),
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1'] ?? date('Y-m-t'),
            'tanggal_mulai_2' => !empty($_POST['tanggal_mulai_2']) ? $_POST['tanggal_mulai_2'] : null,
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2']) ? $_POST['tanggal_selesai_2'] : null,
        ];
        $data = array_merge($data, $this->_prepareLaporanData('getPerubahanEkuitas', $params));
        $data = array_merge($data, $params);
        $this->view('templates/header', $data);
        $this->view('laporan/perubahanekuitas', $data);
        $this->view('templates/footer');
    }

    public function pemakaianBahan() {
        $data['judul'] = 'Laporan Pemakaian Bahan Baku';
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? date('Y-m-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? date('Y-m-t'),
        ];
        $data = array_merge($data, $this->_prepareLaporanData('getLaporanPemakaianBahan', $params, 'Produksi'));
        $data = array_merge($data, $params);
        $this->view('templates/header', $data);
        $this->view('laporan/pemakaianbahan', $data);
        $this->view('templates/footer');
    }

    public function pajak() {
        $data['judul'] = 'Laporan Rekapitulasi Pajak';
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? date('Y-01-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? date('Y-12-31'),
            'id_unit' => !empty($_POST['id_unit']) ? $_POST['id_unit'] : null
        ];
        $data = array_merge($data, $this->_prepareLaporanData('getLaporanPajak', $params, 'Pajak'));
        $data['tanggal_mulai'] = $params['tanggal_mulai'];
        $data['tanggal_selesai'] = $params['tanggal_selesai'];
        $data['id_unit'] = $params['id_unit'];

        $this->view('templates/header', $data);
        $this->view('laporan/pajak', $data);
        $this->view('templates/footer');
    }

    public function keuanganFiskal() {
        $data['judul'] = 'Laporan Keuangan Fiskal & Rekonsiliasi SPT 1771-I';
        $tahun = (int)($_POST['tahun_pajak'] ?? date('Y'));
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? ($tahun . '-01-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? ($tahun . '-12-31'),
            'id_unit' => !empty($_POST['id_unit']) ? $_POST['id_unit'] : null
        ];
        $data = array_merge($data, $this->_prepareLaporanData('getLaporanFiskal', $params, 'Pajak'));
        $data['tahun_pajak'] = $tahun;
        $data['tanggal_mulai'] = $params['tanggal_mulai'];
        $data['tanggal_selesai'] = $params['tanggal_selesai'];
        $data['id_unit'] = $params['id_unit'];

        $this->view('templates/header', $data);
        $this->view('laporan/keuanganfiskal', $data);
        $this->view('templates/footer');
    }

    public function simpanRekonsiliasiFiskal() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tenant_id = $this->tenantId();
            $result = $this->model('Pajak')->simpanRekonsiliasiFiskal($_POST, $tenant_id);
            if ($result) {
                Flash::setFlash('Kertas kerja rekonsiliasi fiskal berhasil disimpan.', 'success');
            } else {
                Flash::setFlash('Gagal menyimpan data rekonsiliasi fiskal.', 'danger');
            }
        }
        header('Location: ' . BASEURL . '/laporan/keuanganFiskal');
        exit;
    }

    public function penjualan() {
        $data = $this->_prepareTradeReport('penjualan');
        $data['judul'] = 'Laporan Penjualan';
        $this->view('templates/header', $data);
        $this->view('laporan/penjualan', $data);
        $this->view('templates/footer');
    }

    public function pembelian() {
        $data = $this->_prepareTradeReport('pembelian');
        $data['judul'] = 'Laporan Pembelian';
        $this->view('templates/header', $data);
        $this->view('laporan/pembelian', $data);
        $this->view('templates/footer');
    }

    public function persediaan() {
        $data = $this->_preparePersediaanReport();
        $data['judul'] = 'Laporan Persediaan';
        $this->view('templates/header', $data);
        $this->view('laporan/persediaan', $data);
        $this->view('templates/footer');
    }

    public function mutasiPersediaan() {
        $data = $this->_prepareMutasiPersediaanReport();
        $data['judul'] = 'Laporan Mutasi Persediaan';
        $this->view('templates/header', $data);
        $this->view('laporan/mutasi_persediaan', $data);
        $this->view('templates/footer');
    }

    // --- EXCEL EXPORT METHODS ---

    public function eksporBukuBesar() {
        $params = [
            'kode_akun' => $_POST['kode_akun_export'],
            'tanggal_mulai' => $_POST['tanggal_mulai_export'],
            'tanggal_selesai' => $_POST['tanggal_selesai_export'],
            'id_unit' => $_POST['id_unit_export'] ?? null
        ];
        $data = $this->_prepareLaporanData('getBukuBesar', $params);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', $data['perusahaan']['nama_perusahaan'])->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'LAPORAN BUKU BESAR');
        $sheet->setCellValue('A3', 'Akun: [' . $params['kode_akun'] . '] ' . $this->model('Akun')->getAkunByKode($params['kode_akun'], $this->tenantId())['nama_akun']);
        $sheet->setCellValue('A4', 'Periode: ' . $data['periode_1']);
        
        $row = 6;
        $sheet->fromArray(['Tanggal', 'No. Bukti', 'Keterangan', 'Debit', 'Kredit', 'Saldo'], NULL, 'A' . $row);
        $sheet->getStyle('A'.$row.':F'.$row)->getFont()->setBold(true);
        $row++;
        
        $saldo = $data['laporan']['saldo_awal_periode'];
        $sheet->setCellValue('A'.$row, $params['tanggal_mulai'])->setCellValue('C'.$row, 'SALDO AWAL')->setCellValue('F'.$row, $saldo);
        $row++;
        foreach ($data['laporan']['transaksi'] as $trx) {
            $saldo += ($data['laporan']['posisi_saldo_normal'] == 'Debit') ? ($trx['debit'] - $trx['kredit']) : ($trx['kredit'] - $trx['debit']);
            $sheet->fromArray([$trx['tanggal'], $trx['no_transaksi'], $trx['deskripsi'], $trx['debit'], $trx['kredit'], $saldo], NULL, 'A' . $row);
            $row++;
        }
        $sheet->getStyle('D7:F' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        foreach(range('A','F') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);
        $this->_outputExcel($spreadsheet, 'BukuBesar_' . $params['kode_akun']);
    }

    public function eksporLabaRugi() {
        $params = [
            'tanggal_mulai_1' => $_POST['tanggal_mulai_1_export'] ?? date('Y-m-01'),
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1_export'] ?? date('Y-m-t'),
            'tanggal_mulai_2' => !empty($_POST['tanggal_mulai_2_export']) ? $_POST['tanggal_mulai_2_export'] : null,
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2_export']) ? $_POST['tanggal_selesai_2_export'] : null,
            'id_unit' => $_POST['id_unit_export'] ?? null
        ];
        $data = $this->_prepareLaporanData('getLabaRugi', $params);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', $data['perusahaan']['nama_perusahaan'])->getStyle('A1')->getFont()->setBold(true);
        $sheet->setCellValue('A2', 'LAPORAN LABA RUGI');
        $sheet->setCellValue('A3', 'Periode: ' . $data['periode_1']);
        
        $has_periode_2 = !empty($data['periode_2']);

        $row = 5;
        $sheet->setCellValue('A'.$row, 'Keterangan')->setCellValue('B'.$row, $data['periode_1']);
        if ($has_periode_2) $sheet->setCellValue('C'.$row, $data['periode_2']);
        $sheet->getStyle('A'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;
        
        foreach (['pendapatan' => 'PENDAPATAN', 'beban' => 'BEBAN'] as $key => $title) {
            $sheet->setCellValue('A'.$row, $title)->getStyle('A'.$row)->getFont()->setBold(true);
            $row++;
            foreach ($data['laporan'][$key] as $item) {
                $sheet->setCellValue('A'.$row, $item['nama_akun'])->setCellValue('B'.$row, $item['total_1']);
                if ($has_periode_2) $sheet->setCellValue('C'.$row, $item['total_2']);
                $row++;
            }
            $row++;
        }
        $sheet->getStyle('B5:C' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        foreach(range('A','C') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);
        $this->_outputExcel($spreadsheet, 'LabaRugi');
    }

    public function eksporPosisiKeuangan() {
        $params = [
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1_export'] ?? date('Y-m-t'),
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2_export']) ? $_POST['tanggal_selesai_2_export'] : null,
            'id_unit' => $_POST['id_unit_export'] ?? null
        ];
        $data = $this->_prepareLaporanData('getPosisiKeuangan', $params);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', $data['perusahaan']['nama_perusahaan'])->getStyle('A1')->getFont()->setBold(true);
        $sheet->setCellValue('A2', 'LAPORAN POSISI KEUANGAN');
        $sheet->setCellValue('A3', 'Per Tanggal: ' . $data['periode_1']);
        
        $has_periode_2 = !empty($data['periode_2']);

        $row = 5;
        $sheet->setCellValue('A'.$row, 'Keterangan')->setCellValue('B'.$row, $data['periode_1']);
        if ($has_periode_2) $sheet->setCellValue('C'.$row, $data['periode_2']);
        $sheet->getStyle('A'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;
        
        foreach (['aset' => 'ASET', 'kewajiban' => 'KEWAJIBAN', 'modal' => 'EKUITAS'] as $key => $title) {
            $sheet->setCellValue('A'.$row, $title)->getStyle('A'.$row)->getFont()->setBold(true);
            $row++;
            foreach ($data['laporan']['periode_1'][$key] as $item) {
                $key2 = array_search($item['kode_akun'], array_column($data['laporan']['periode_2'][$key] ?? [], 'kode_akun'));
                $total2 = ($key2 !== false) ? $data['laporan']['periode_2'][$key][$key2]['total'] : 0;
                $sheet->setCellValue('A'.$row, $item['nama_akun'])->setCellValue('B'.$row, $item['total']);
                if ($has_periode_2) $sheet->setCellValue('C'.$row, $total2);
                $row++;
            }
            $row++;
        }
        $sheet->getStyle('B5:C' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        foreach(range('A','C') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);
        $this->_outputExcel($spreadsheet, 'PosisiKeuangan');
    }

    public function eksporArusKas() {
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai_export'],
            'tanggal_selesai' => $_POST['tanggal_selesai_export'],
            'metode' => $_POST['metode_export'] ?? 'indirect',
        ];
        $data = $this->_prepareLaporanData('getArusKas', $params);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', $data['perusahaan']['nama_perusahaan'])->getStyle('A1')->getFont()->setBold(true);
        $sheet->setCellValue('A2', 'LAPORAN ARUS KAS (' . strtoupper($data['laporan']['metode']) . ')');
        $sheet->setCellValue('A3', 'Periode: ' . $data['periode_1']);
        
        $row = 5;
        $sheet->setCellValue('A'.$row, 'Keterangan')->setCellValue('B'.$row, 'Jumlah (Rp)');
        $sheet->getStyle('A'.$row.':B'.$row)->getFont()->setBold(true);
        $row++;
        
        $sheet->setCellValue('A'.$row, 'Arus Kas dari Aktivitas Operasi')->getStyle('A'.$row)->getFont()->setBold(true);
        $row++;
        if ($data['laporan']['metode'] == 'Indirect') {
            $sheet->setCellValue('A'.$row, 'Laba Bersih')->setCellValue('B'.$row, $data['laporan']['laba_bersih']);
            $row++;
            foreach($data['laporan']['penyesuaian'] as $item) {
                $sheet->setCellValue('A'.$row, $item['label'])->setCellValue('B'.$row, $item['jumlah']);
                $row++;
            }
        } else {
            foreach($data['laporan']['arus_operasi'] as $item) {
                $sheet->setCellValue('A'.$row, $item['label'])->setCellValue('B'.$row, $item['jumlah']);
                $row++;
            }
        }
        $row++;
        $sheet->setCellValue('A'.$row, 'Kas Awal Periode')->setCellValue('B'.$row, $data['laporan']['kas_awal']);
        $row++;
        $sheet->setCellValue('A'.$row, 'Kas Akhir Periode')->setCellValue('B'.$row, $data['laporan']['kas_akhir'])->getStyle('A'.$row.':B'.$row)->getFont()->setBold(true);
        
        $sheet->getStyle('B5:B' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        foreach(range('A','B') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);
        $this->_outputExcel($spreadsheet, 'ArusKas');
    }

    public function eksporNeracaSaldo() {
        $params = [
            'tanggal_selesai' => $_POST['tanggal_selesai_export'] ?? date('Y-m-d'),
            'id_unit' => $_POST['id_unit_export'] ?? null
        ];
        $data = $this->_prepareLaporanData('getNeracaSaldo', $params);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', $data['perusahaan']['nama_perusahaan'])->getStyle('A1')->getFont()->setBold(true);
        $sheet->setCellValue('A2', 'LAPORAN NERACA SALDO');
        $sheet->setCellValue('A3', 'Per Tanggal: ' . $data['periode_1']);
        
        $row = 5;
        $sheet->fromArray(['Kode Akun', 'Nama Akun', 'Debit', 'Kredit'], NULL, 'A' . $row);
        $sheet->getStyle('A'.$row.':D'.$row)->getFont()->setBold(true);
        $row++;
        
        foreach ($data['laporan'] as $item) {
            $sheet->fromArray([$item['kode_akun'], $item['nama_akun'], $item['debit'], $item['kredit']], NULL, 'A' . $row);
            $row++;
        }
        $sheet->getStyle('C6:D' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        foreach(range('A','D') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);
        $this->_outputExcel($spreadsheet, 'NeracaSaldo');
    }

    public function eksporPajak() {
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai_export'] ?? date('Y-01-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai_export'] ?? date('Y-12-31'),
            'id_unit' => !empty($_POST['id_unit_export']) ? $_POST['id_unit_export'] : null
        ];
        $data = $this->_prepareLaporanData('getLaporanPajak', $params, 'Pajak');
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Pajak');

        $c = $data['perusahaan'] ?? [];
        $sheet->setCellValue('A1', $c['nama_perusahaan'] ?? 'Perusahaan')->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'LAPORAN REKAPITULASI PAJAK (PPN & PPH)')->getStyle('A2')->getFont()->setBold(true);
        $sheet->setCellValue('A3', 'Periode: ' . $data['periode_1'] . (!empty($c['npwp']) ? ' | NPWP: ' . $c['npwp'] : ''));

        // Bagian 1: SPT Masa PPN
        $row = 5;
        $sheet->setCellValue('A'.$row, 'I. REKAPITULASI PPN (PAJAK PERTAMBAHAN NILAI)')->getStyle('A'.$row)->getFont()->setBold(true);
        $row++;
        $sheet->fromArray(['Komponen PPN', 'Dasar Pengenaan Pajak (DPP)', 'Nilai PPN (Rp)', 'Keterangan'], NULL, 'A'.$row);
        $sheet->getStyle('A'.$row.':D'.$row)->getFont()->setBold(true);
        $row++;

        $rPpn = $data['laporan']['ringkasan_ppn'] ?? [];
        $sheet->fromArray(['PPN Keluaran (Pajak Penjualan)', (float)($rPpn['total_dpp_keluaran'] ?? 0), (float)($rPpn['total_ppn_keluaran'] ?? 0), 'Pajak Keluaran Terutang'], NULL, 'A'.$row);
        $row++;
        $sheet->fromArray(['PPN Masukan (Pajak Pembelian)', (float)($rPpn['total_dpp_masukan'] ?? 0), (float)($rPpn['total_ppn_masukan'] ?? 0), 'Pajak Masukan Dapat Dikreditkan'], NULL, 'A'.$row);
        $row++;
        $sheet->fromArray(['Selisih PPN / Status SPT Masa', '', (float)($rPpn['saldo_ppn'] ?? 0), $rPpn['status_ppn'] ?? 'Nihil'], NULL, 'A'.$row);
        $sheet->getStyle('A'.$row.':D'.$row)->getFont()->setBold(true);
        $row += 2;

        // Rincian PPN Keluaran
        $sheet->setCellValue('A'.$row, 'Rincian Faktur PPN Keluaran (Penjualan Kena Pajak):')->getStyle('A'.$row)->getFont()->setBold(true);
        $row++;
        $sheet->fromArray(['Tanggal', 'No Faktur', 'Pelanggan / Entitas', 'Keterangan', 'DPP (Rp)', 'Tarif', 'PPN Keluaran (Rp)'], NULL, 'A'.$row);
        $sheet->getStyle('A'.$row.':G'.$row)->getFont()->setBold(true);
        $row++;
        if (!empty($data['laporan']['ppn_keluaran'])) {
            foreach ($data['laporan']['ppn_keluaran'] as $pk) {
                $sheet->fromArray([$pk['tanggal'], $pk['no_faktur'], $pk['entitas'], $pk['keterangan'], (float)$pk['dpp'], $pk['tarif_persen'] . '%', (float)$pk['nilai_pajak']], NULL, 'A'.$row);
                $row++;
            }
        } else {
            $sheet->setCellValue('A'.$row, 'Tidak ada transaksi PPN Keluaran pada periode ini');
            $row++;
        }
        $row += 2;

        // Rincian PPN Masukan
        $sheet->setCellValue('A'.$row, 'Rincian Faktur PPN Masukan (Pembelian Kena Pajak):')->getStyle('A'.$row)->getFont()->setBold(true);
        $row++;
        $sheet->fromArray(['Tanggal', 'No Faktur', 'Pemasok / Rekanan', 'Keterangan', 'DPP (Rp)', 'Tarif', 'PPN Masukan (Rp)'], NULL, 'A'.$row);
        $sheet->getStyle('A'.$row.':G'.$row)->getFont()->setBold(true);
        $row++;
        if (!empty($data['laporan']['ppn_masukan'])) {
            foreach ($data['laporan']['ppn_masukan'] as $pm) {
                $sheet->fromArray([$pm['tanggal'], $pm['no_faktur'], $pm['entitas'], $pm['keterangan'], (float)$pm['dpp'], $pm['tarif_persen'] . '%', (float)$pm['nilai_pajak']], NULL, 'A'.$row);
                $row++;
            }
        } else {
            $sheet->setCellValue('A'.$row, 'Tidak ada transaksi PPN Masukan pada periode ini');
            $row++;
        }
        $row += 2;

        // Bagian 2: Pemotongan PPh
        $sheet->setCellValue('A'.$row, 'II. REKAPITULASI PEMOTONGAN / PEMUNGUTAN PPH (WITHHOLDING TAX)')->getStyle('A'.$row)->getFont()->setBold(true);
        $row++;
        $sheet->fromArray(['Jenis PPh', 'Total Dipotong/Terutang (Rp)', 'Total Disetor (Rp)', 'Saldo Terutang (Rp)'], NULL, 'A'.$row);
        $sheet->getStyle('A'.$row.':D'.$row)->getFont()->setBold(true);
        $row++;
        foreach (($data['laporan']['pph_withholding'] ?? []) as $pphKey => $pphData) {
            $sheet->fromArray([$pphData['label'], (float)$pphData['total_potong'], (float)$pphData['total_setor'], (float)$pphData['saldo_utang']], NULL, 'A'.$row);
            $row++;
        }
        $row += 2;

        // Bagian 3: PPh Final UMKM PP 55/2022
        $sheet->setCellValue('A'.$row, 'III. REKAPITULASI OMZET & ESTIMASI PPH FINAL UMKM 0.5% (PP 55 TAHUN 2022)')->getStyle('A'.$row)->getFont()->setBold(true);
        $row++;
        $sheet->fromArray(['Masa Pajak', 'Omzet Bruto (Rp)', 'Akumulasi Omzet (Rp)', 'Tarif', 'Estimasi PPh Terutang (Rp)', 'Jatuh Tempo Setor'], NULL, 'A'.$row);
        $sheet->getStyle('A'.$row.':F'.$row)->getFont()->setBold(true);
        $row++;
        foreach (($data['laporan']['umkm_final']['rincian'] ?? []) as $uf) {
            $sheet->fromArray([$uf['periode'], (float)$uf['omzet'], (float)$uf['kumulatif'], $uf['tarif'], (float)$uf['pph_terutang'], $uf['jatuh_tempo']], NULL, 'A'.$row);
            $row++;
        }
        $sheet->fromArray(['TOTAL OMZET & PPH FINAL', (float)($data['laporan']['umkm_final']['total_omzet'] ?? 0), '', '', (float)($data['laporan']['umkm_final']['total_pph'] ?? 0), ''], NULL, 'A'.$row);
        $sheet->getStyle('A'.$row.':F'.$row)->getFont()->setBold(true);

        $sheet->getStyle('B6:C' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('E6:G' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        foreach(range('A','G') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);
        $this->_outputExcel($spreadsheet, 'Laporan_Pajak_' . date('Ymd'));
    }

    public function eksporKeuanganFiskal() {
        $tahun = (int)($_POST['tahun_pajak_export'] ?? date('Y'));
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai_export'] ?? ($tahun . '-01-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai_export'] ?? ($tahun . '-12-31'),
            'id_unit' => !empty($_POST['id_unit_export']) ? $_POST['id_unit_export'] : null
        ];
        $data = $this->_prepareLaporanData('getLaporanFiskal', $params, 'Pajak');
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekonsiliasi Fiskal');

        $c = $data['perusahaan'] ?? [];
        $fiskal = $data['laporan'] ?? [];

        $sheet->setCellValue('A1', $c['nama_perusahaan'] ?? 'Perusahaan')->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'LAPORAN KEUANGAN FISKAL & REKONSILIASI FISKAL (SPT 1771-I)')->getStyle('A2')->getFont()->setBold(true);
        $sheet->setCellValue('A3', 'Tahun Pajak: ' . $tahun . ' (Periode: ' . $data['periode_1'] . ')' . (!empty($c['npwp']) ? ' | NPWP: ' . $c['npwp'] : ''));

        $row = 5;
        $sheet->setCellValue('A'.$row, 'No')->setCellValue('B'.$row, 'Uraian Komponen Rekonsiliasi Fiskal')->setCellValue('C'.$row, 'Jumlah (Rp)');
        $sheet->getStyle('A'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;

        // I. Laba Komersial
        $sheet->setCellValue('A'.$row, 'I')->setCellValue('B'.$row, 'PENGHASILAN NETO KOMERSIAL (LABA SEBELUM PAJAK)')->setCellValue('C'.$row, (float)($fiskal['laba_komersial'] ?? 0));
        $sheet->getStyle('A'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;

        // II. Koreksi Positif
        $sheet->setCellValue('A'.$row, 'II')->setCellValue('B'.$row, 'PENYESUAIAN FISKAL POSITIF (KOREKSI POSITIF - PASAL 9 UU PPH)')->setCellValue('C'.$row, '');
        $sheet->getStyle('A'.$row.':B'.$row)->getFont()->setBold(true);
        $row++;
        $subNo = 1;
        foreach (($fiskal['rincian_positif'] ?? []) as $rp) {
            $sheet->setCellValue('A'.$row, '  '.$subNo)->setCellValue('B'.$row, $rp['label'])->setCellValue('C'.$row, (float)$rp['nilai']);
            $row++;
            $subNo++;
        }
        $sheet->setCellValue('B'.$row, 'TOTAL PENYESUAIAN FISKAL POSITIF')->setCellValue('C'.$row, (float)($fiskal['total_positif'] ?? 0));
        $sheet->getStyle('B'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;

        // III. Koreksi Negatif
        $sheet->setCellValue('A'.$row, 'III')->setCellValue('B'.$row, 'PENYESUAIAN FISKAL NEGATIF (KOREKSI NEGATIF - PASAL 4 UU PPH)')->setCellValue('C'.$row, '');
        $sheet->getStyle('A'.$row.':B'.$row)->getFont()->setBold(true);
        $row++;
        $subNo = 1;
        foreach (($fiskal['rincian_negatif'] ?? []) as $rn) {
            $sheet->setCellValue('A'.$row, '  '.$subNo)->setCellValue('B'.$row, $rn['label'])->setCellValue('C'.$row, (float)$rn['nilai']);
            $row++;
            $subNo++;
        }
        $sheet->setCellValue('B'.$row, 'TOTAL PENYESUAIAN FISKAL NEGATIF')->setCellValue('C'.$row, (float)($fiskal['total_negatif'] ?? 0));
        $sheet->getStyle('B'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;

        // IV. Penghasilan Neto Fiskal
        $sheet->setCellValue('A'.$row, 'IV')->setCellValue('B'.$row, 'PENGHASILAN NETO FISKAL (I + II - III)')->setCellValue('C'.$row, (float)($fiskal['penghasilan_neto_fiskal'] ?? 0));
        $sheet->getStyle('A'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;

        // V. Kompensasi Rugi
        $sheet->setCellValue('A'.$row, 'V')->setCellValue('B'.$row, 'KOMPENSASI KERUGIAN FISKAL TAHUN SEBELUMNYA')->setCellValue('C'.$row, (float)($fiskal['kompensasi_rugi'] ?? 0));
        $row++;

        // VI. PKP
        $sheet->setCellValue('A'.$row, 'VI')->setCellValue('B'.$row, 'PENGHASILAN KENA PAJAK (PKP) (IV - V) [Dibulatkan ke Ribuan]')->setCellValue('C'.$row, (float)($fiskal['pkp'] ?? 0));
        $sheet->getStyle('A'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;

        // VII. PPh Terutang
        $kalkulasiKet = $fiskal['kalkulasi_detail']['label'] ?? 'PPh Badan';
        $sheet->setCellValue('A'.$row, 'VII')->setCellValue('B'.$row, 'PPH TERUTANG (' . $kalkulasiKet . ')')->setCellValue('C'.$row, (float)($fiskal['pph_terutang'] ?? 0));
        $sheet->getStyle('A'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;

        // VIII. Kredit Pajak
        $sheet->setCellValue('A'.$row, 'VIII')->setCellValue('B'.$row, 'KREDIT PAJAK (PPh 22, 23, 25)')->setCellValue('C'.$row, '');
        $sheet->getStyle('A'.$row.':B'.$row)->getFont()->setBold(true);
        $row++;
        foreach (($fiskal['rincian_kredit'] ?? []) as $rk) {
            $sheet->setCellValue('A'.$row, '  -')->setCellValue('B'.$row, $rk['label'])->setCellValue('C'.$row, (float)$rk['nilai']);
            $row++;
        }
        $sheet->setCellValue('B'.$row, 'TOTAL KREDIT PAJAK')->setCellValue('C'.$row, (float)($fiskal['total_kredit'] ?? 0));
        $sheet->getStyle('B'.$row.':C'.$row)->getFont()->setBold(true);
        $row++;

        // IX. PPh Kurang / Lebih Bayar
        $sheet->setCellValue('A'.$row, 'IX')->setCellValue('B'.$row, 'STATUS AKHIR: ' . ($fiskal['status_kurang_bayar'] ?? 'PPh Terutang'))->setCellValue('C'.$row, (float)($fiskal['pph_kurang_bayar'] ?? 0));
        $sheet->getStyle('A'.$row.':C'.$row)->getFont()->setBold(true);

        $sheet->getStyle('C5:C'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
        foreach(range('A','C') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);
        $this->_outputExcel($spreadsheet, 'Laporan_Keuangan_Fiskal_' . $tahun);
    }

    // --- PDF EXPORT METHODS ---

    public function eksporPdfBukuBesar() {
        $params = [
            'kode_akun' => $_POST['kode_akun_export'],
            'tanggal_mulai' => $_POST['tanggal_mulai_export'],
            'tanggal_selesai' => $_POST['tanggal_selesai_export'],
        ];
        $data = $this->_prepareLaporanData('getBukuBesar', $params);
        $akun_info = $this->model('Akun')->getAkunByKode($params['kode_akun'], $this->tenantId());
        $data['nama_akun_terpilih'] = $akun_info['nama_akun'];
        $data['kode_akun_terpilih'] = $params['kode_akun'];
        $data['tanggal_mulai'] = $params['tanggal_mulai'];
        $this->_generatePdf('laporan/bukubesar_pdf', $data, 'BukuBesar_' . $params['kode_akun']);
    }

    public function eksporPdfLabaRugi() {
        $params = [
            'tanggal_mulai_1' => $_POST['tanggal_mulai_1_export'] ?? date('Y-m-01'),
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1_export'] ?? date('Y-m-t'),
            'tanggal_mulai_2' => !empty($_POST['tanggal_mulai_2_export']) ? $_POST['tanggal_mulai_2_export'] : null,
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2_export']) ? $_POST['tanggal_selesai_2_export'] : null,
            'id_unit' => $_POST['id_unit_export'] ?? null
        ];
        $data = $this->_prepareLaporanData('getLabaRugi', $params);
        $this->_generatePdf('laporan/labarugi_pdf', $data, 'LabaRugi');
    }

    public function eksporPdfPosisiKeuangan() {
        $params = [
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1_export'] ?? date('Y-m-t'),
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2_export']) ? $_POST['tanggal_selesai_2_export'] : null,
            'id_unit' => $_POST['id_unit_export'] ?? null
        ];
        $data = $this->_prepareLaporanData('getPosisiKeuangan', $params);
        $this->_generatePdf('laporan/posisikeuangan_pdf', $data, 'PosisiKeuangan');
    }

    public function eksporPdfArusKas() {
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai_export'],
            'tanggal_selesai' => $_POST['tanggal_selesai_export'],
            'metode' => $_POST['metode_export'] ?? 'indirect',
        ];
        $data = $this->_prepareLaporanData('getArusKas', $params);
        $this->_generatePdf('laporan/aruskas_pdf', $data, 'ArusKas');
    }

    public function eksporPdfNeracaSaldo() {
        $params = [
            'tanggal_selesai' => $_POST['tanggal_selesai_export'] ?? date('Y-m-d'),
            'id_unit' => $_POST['id_unit_export'] ?? null
        ];
        $data = $this->_prepareLaporanData('getNeracaSaldo', $params);
        $this->_generatePdf('laporan/neracasaldo_pdf', $data, 'NeracaSaldo');
    }

    public function eksporPdfNeracaLajur() {
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai_export'] ?? date('Y-01-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai_export'] ?? date('Y-m-t'),
            'id_unit' => $_POST['id_unit_export'] ?? null
        ];
        $data = $this->_prepareLaporanData('getNeracaLajurLengkap', $params);
        $this->_generatePdf('laporan/neracalajur_pdf', $data, 'NeracaLajur', 'landscape');
    }

    public function eksporPdfPerubahanEkuitas() {
        $params = [
            'tanggal_mulai_1' => $_POST['tanggal_mulai_1_export'] ?? date('Y-01-01'),
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1_export'] ?? date('Y-m-t'),
            'tanggal_mulai_2' => !empty($_POST['tanggal_mulai_2_export']) ? $_POST['tanggal_mulai_2_export'] : null,
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2_export']) ? $_POST['tanggal_selesai_2_export'] : null,
        ];
        $data = $this->_prepareLaporanData('getPerubahanEkuitas', $params);
        $this->_generatePdf('laporan/perubahanekuitas_pdf', $data, 'PerubahanEkuitas');
    }

    // --- DEDICATED AESTHETIC PRINT METHODS (PBS-ERP STANDARD) ---

    public function cetakLabaRugi() {
        $params = [
            'tanggal_mulai_1' => $_POST['tanggal_mulai_1'] ?? $_GET['tanggal_mulai_1'] ?? date('Y-m-01'),
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1'] ?? $_GET['tanggal_selesai_1'] ?? date('Y-m-t'),
            'tanggal_mulai_2' => !empty($_POST['tanggal_mulai_2']) ? $_POST['tanggal_mulai_2'] : (!empty($_GET['tanggal_mulai_2']) ? $_GET['tanggal_mulai_2'] : null),
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2']) ? $_POST['tanggal_selesai_2'] : (!empty($_GET['tanggal_selesai_2']) ? $_GET['tanggal_selesai_2'] : null),
            'id_unit' => $_POST['id_unit'] ?? $_GET['id_unit'] ?? null
        ];
        $data = $this->_prepareLaporanData('getLabaRugi', $params);
        $data = array_merge($data, $params);
        $this->view('laporan/cetak_labarugi', $data);
    }

    public function cetakPosisiKeuangan() {
        $params = [
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1'] ?? $_GET['tanggal_selesai_1'] ?? date('Y-m-t'),
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2']) ? $_POST['tanggal_selesai_2'] : (!empty($_GET['tanggal_selesai_2']) ? $_GET['tanggal_selesai_2'] : null),
            'id_unit' => $_POST['id_unit'] ?? $_GET['id_unit'] ?? null
        ];
        $data = $this->_prepareLaporanData('getPosisiKeuangan', $params);
        $data = array_merge($data, $params);
        $this->view('laporan/cetak_posisikeuangan', $data);
    }

    public function cetakBukuBesar() {
        $kode_akun = $_POST['kode_akun'] ?? $_GET['kode_akun'] ?? null;
        $tanggal_mulai = $_POST['tanggal_mulai'] ?? $_GET['tanggal_mulai'] ?? date('Y-m-01');
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? $_GET['tanggal_selesai'] ?? date('Y-m-t');
        $id_unit = $_POST['id_unit'] ?? $_GET['id_unit'] ?? null;
        $id_program = $_POST['id_program'] ?? $_GET['id_program'] ?? null;

        $params = [
            'kode_akun' => $kode_akun,
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_selesai' => $tanggal_selesai,
            'id_unit' => $id_unit,
            'id_program' => $id_program
        ];

        $data = $this->_prepareLaporanData('getBukuBesar', $params);
        if ($kode_akun) {
            $akun_info = $this->model('Akun')->getAkunByKode($kode_akun, $this->tenantId());
            $data['nama_akun_terpilih'] = $akun_info['nama_akun'] ?? 'Akun';
            $data['kode_akun_terpilih'] = $kode_akun;
        } else {
            $data['nama_akun_terpilih'] = 'Semua Akun';
            $data['kode_akun_terpilih'] = '-';
        }
        $data['tanggal_mulai'] = $tanggal_mulai;
        $data['tanggal_selesai'] = $tanggal_selesai;
        $this->view('laporan/cetak_bukubesar', $data);
    }

    public function cetakArusKas() {
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? $_GET['tanggal_mulai'] ?? date('Y-m-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? $_GET['tanggal_selesai'] ?? date('Y-m-t'),
            'metode' => $_POST['metode'] ?? $_GET['metode'] ?? 'indirect',
        ];
        $data = $this->_prepareLaporanData('getArusKas', $params);
        $data = array_merge($data, $params);
        $this->view('laporan/cetak_aruskas', $data);
    }

    public function cetakNeracaSaldo() {
        $params = [
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? $_GET['tanggal_selesai'] ?? date('Y-m-d'),
            'id_unit' => $_POST['id_unit'] ?? $_GET['id_unit'] ?? null
        ];
        $data = $this->_prepareLaporanData('getNeracaSaldo', $params);
        $data = array_merge($data, $params);
        $this->view('laporan/cetak_neracasaldo', $data);
    }

    public function cetakNeracaLajur() {
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? $_GET['tanggal_mulai'] ?? date('Y-01-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? $_GET['tanggal_selesai'] ?? date('Y-m-t'),
            'id_unit' => $_POST['id_unit'] ?? $_GET['id_unit'] ?? null
        ];
        $data = $this->_prepareLaporanData('getNeracaLajurLengkap', $params);
        $data = array_merge($data, $params);
        $this->view('laporan/cetak_neracalajur', $data);
    }

    public function cetakPerubahanEkuitas() {
        $params = [
            'tanggal_mulai_1' => $_POST['tanggal_mulai_1'] ?? $_GET['tanggal_mulai_1'] ?? date('Y-01-01'),
            'tanggal_selesai_1' => $_POST['tanggal_selesai_1'] ?? $_GET['tanggal_selesai_1'] ?? date('Y-m-t'),
            'tanggal_mulai_2' => !empty($_POST['tanggal_mulai_2']) ? $_POST['tanggal_mulai_2'] : (!empty($_GET['tanggal_mulai_2']) ? $_GET['tanggal_mulai_2'] : null),
            'tanggal_selesai_2' => !empty($_POST['tanggal_selesai_2']) ? $_POST['tanggal_selesai_2'] : (!empty($_GET['tanggal_selesai_2']) ? $_GET['tanggal_selesai_2'] : null),
        ];
        $data = $this->_prepareLaporanData('getPerubahanEkuitas', $params);
        $data = array_merge($data, $params);
        $this->view('laporan/cetak_perubahanekuitas', $data);
    }

    public function cetakPemakaianBahan() {
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? $_GET['tanggal_mulai'] ?? date('Y-m-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? $_GET['tanggal_selesai'] ?? date('Y-m-t'),
        ];
        $data = $this->_prepareLaporanData('getLaporanPemakaianBahan', $params, 'Produksi');
        $data = array_merge($data, $params);
        $this->view('laporan/cetak_pemakaianbahan', $data);
    }

    public function cetakProduksi() {
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? $_GET['tanggal_mulai'] ?? date('Y-m-01'),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? $_GET['tanggal_selesai'] ?? date('Y-m-t'),
        ];
        $data = $this->_prepareLaporanData('getLaporanProduksi', $params, 'Produksi');
        $data = array_merge($data, $params);
        $this->view('laporan/cetak_produksi', $data);
    }

    public function cetakPajak() {
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? ($_POST['tanggal_mulai_export'] ?? date('Y-01-01')),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? ($_POST['tanggal_selesai_export'] ?? date('Y-12-31')),
            'id_unit' => !empty($_POST['id_unit']) ? $_POST['id_unit'] : (!empty($_POST['id_unit_export']) ? $_POST['id_unit_export'] : null)
        ];
        $data = $this->_prepareLaporanData('getLaporanPajak', $params, 'Pajak');
        $data['tanggal_mulai'] = $params['tanggal_mulai'];
        $data['tanggal_selesai'] = $params['tanggal_selesai'];
        $data['id_unit'] = $params['id_unit'];
        $this->view('laporan/cetak_pajak', $data);
    }

    public function cetakKeuanganFiskal() {
        $tahun = (int)($_POST['tahun_pajak'] ?? ($_POST['tahun_pajak_export'] ?? date('Y')));
        $params = [
            'tanggal_mulai' => $_POST['tanggal_mulai'] ?? ($_POST['tanggal_mulai_export'] ?? ($tahun . '-01-01')),
            'tanggal_selesai' => $_POST['tanggal_selesai'] ?? ($_POST['tanggal_selesai_export'] ?? ($tahun . '-12-31')),
            'id_unit' => !empty($_POST['id_unit']) ? $_POST['id_unit'] : (!empty($_POST['id_unit_export']) ? $_POST['id_unit_export'] : null)
        ];
        $data = $this->_prepareLaporanData('getLaporanFiskal', $params, 'Pajak');
        $data['tahun_pajak'] = $tahun;
        $data['tanggal_mulai'] = $params['tanggal_mulai'];
        $data['tanggal_selesai'] = $params['tanggal_selesai'];
        $data['id_unit'] = $params['id_unit'];
        $this->view('laporan/cetak_keuanganfiskal', $data);
    }


    public function eksporPenjualan() {
        $data = $this->_prepareTradeReport('penjualan');
        $this->_exportTradeExcel('penjualan', $data);
    }

    public function eksporPembelian() {
        $data = $this->_prepareTradeReport('pembelian');
        $this->_exportTradeExcel('pembelian', $data);
    }

    public function eksporPdfPenjualan() {
        $data = $this->_prepareTradeReport('penjualan');
        $this->_generatePdf('laporan/penjualan_pdf', $data, 'LaporanPenjualan', 'landscape');
    }

    public function eksporPdfPembelian() {
        $data = $this->_prepareTradeReport('pembelian');
        $this->_generatePdf('laporan/pembelian_pdf', $data, 'LaporanPembelian', 'landscape');
    }

    public function cetakPenjualan() {
        $data = $this->_prepareTradeReport('penjualan');
        $this->view('laporan/cetak_penjualan', $data);
    }

    public function cetakPembelian() {
        $data = $this->_prepareTradeReport('pembelian');
        $this->view('laporan/cetak_pembelian', $data);
    }

    public function eksporPersediaan() {
        $data = $this->_preparePersediaanReport();
        $this->_exportPersediaanExcel($data);
    }

    public function eksporPdfPersediaan() {
        $data = $this->_preparePersediaanReport();
        $this->_generatePdf('laporan/persediaan_pdf', $data, 'LaporanPersediaan', 'landscape');
    }

    public function cetakPersediaan() {
        $data = $this->_preparePersediaanReport();
        $this->view('laporan/cetak_persediaan', $data);
    }

    public function eksporMutasiPersediaan() {
        $data = $this->_prepareMutasiPersediaanReport();
        $this->_exportMutasiPersediaanExcel($data);
    }

    public function eksporPdfMutasiPersediaan() {
        $data = $this->_prepareMutasiPersediaanReport();
        $this->_generatePdf('laporan/mutasi_persediaan_pdf', $data, 'LaporanMutasiPersediaan', 'landscape');
    }

    public function cetakMutasiPersediaan() {
        $data = $this->_prepareMutasiPersediaanReport();
        $this->view('laporan/cetak_mutasi_persediaan', $data);
    }

    public function audit() {
        if (!Auth::canAccessAuditTrail()) {
            Flash::setFlash('Akses Ditolak', 'Hanya Admin atau Superadmin yang dapat melihat Audit Trail.', 'danger');
            header('Location: ' . BASEURL . '/laporan');
            exit;
        }
        header('Location: ' . BASEURL . '/audit');
        exit;
    }

    // --- HELPERS ---

    private function _prepareTradeReport($type) {
        $isPenjualan = ($type === 'penjualan');
        $tenant_id = $this->tenantId();

        $tanggal_mulai = $_POST['tanggal_mulai'] ?? $_POST['tanggal_mulai_export'] ?? $_GET['tanggal_mulai'] ?? date('Y-m-01');
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? $_POST['tanggal_selesai_export'] ?? $_GET['tanggal_selesai'] ?? date('Y-m-t');
        $partner_id = $_POST['partner_id'] ?? $_POST['partner_id_export'] ?? $_GET['partner_id'] ?? null;
        $partner_id = ($partner_id !== '' && $partner_id !== null) ? (int)$partner_id : null;
        $metode_pembayaran = $_POST['metode_pembayaran'] ?? $_POST['metode_pembayaran_export'] ?? $_GET['metode_pembayaran'] ?? null;
        $metode_pembayaran = in_array($metode_pembayaran, ['Tunai', 'Kredit'], true) ? $metode_pembayaran : null;
        $status_pembayaran = $_POST['status_pembayaran'] ?? $_POST['status_pembayaran_export'] ?? $_GET['status_pembayaran'] ?? null;
        $status_pembayaran = in_array($status_pembayaran, ['Lunas', 'Belum Lunas'], true) ? $status_pembayaran : null;

        $data = $this->_prepareLaporanData(null, [
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_selesai' => $tanggal_selesai
        ]);

        if ($isPenjualan) {
            $rows = $this->model('Penjualan')->getLaporanPenjualan(
                $tanggal_mulai,
                $tanggal_selesai,
                $partner_id,
                $metode_pembayaran,
                $status_pembayaran,
                $tenant_id
            );
            $data['partners'] = $this->model('Pelanggan')->getAllPelanggan($tenant_id);
        } else {
            $rows = $this->model('Pembelian')->getLaporanPembelian(
                $tanggal_mulai,
                $tanggal_selesai,
                $partner_id,
                $metode_pembayaran,
                $status_pembayaran,
                $tenant_id
            );
            $data['partners'] = $this->model('Pemasok')->getAllPemasok($tenant_id);
        }

        $rows = is_array($rows) ? $rows : [];
        $summary = [
            'count' => count($rows),
            'total_qty' => 0.0,
            'subtotal' => 0.0,
            'diskon' => 0.0,
            'pajak' => 0.0,
            'total' => 0.0,
            'terbayar' => 0.0,
            'sisa_tagihan' => 0.0,
            'lunas_count' => 0,
            'belum_lunas_count' => 0,
        ];

        foreach ($rows as &$row) {
            $total = (float)($row['total'] ?? 0);
            $pajak = (float)($row['pajak'] ?? 0);
            $diskon = (float)($row['diskon'] ?? 0);
            $sisa = (float)($row['sisa_tagihan'] ?? 0);
            $subtotal = $total - $pajak + $diskon;
            $terbayar = max(0.0, $total - $sisa);

            $row['subtotal_calc'] = $subtotal;
            $row['terbayar_calc'] = $terbayar;

            $summary['total_qty'] += (float)($row['total_qty'] ?? 0);
            $summary['subtotal'] += $subtotal;
            $summary['diskon'] += $diskon;
            $summary['pajak'] += $pajak;
            $summary['total'] += $total;
            $summary['terbayar'] += $terbayar;
            $summary['sisa_tagihan'] += $sisa;
            if (($row['status_pembayaran'] ?? '') === 'Lunas') {
                $summary['lunas_count']++;
            } else {
                $summary['belum_lunas_count']++;
            }
        }
        unset($row);

        $data['laporan'] = $rows;
        $data['summary'] = $summary;
        $data['tanggal_mulai'] = $tanggal_mulai;
        $data['tanggal_selesai'] = $tanggal_selesai;
        $data['partner_id'] = $partner_id;
        $data['metode_pembayaran'] = $metode_pembayaran;
        $data['status_pembayaran'] = $status_pembayaran;
        $data['trade_type'] = $type;

        return $data;
    }

    private function _exportTradeExcel($type, array $data) {
        $isPenjualan = ($type === 'penjualan');
        $title = $isPenjualan ? 'LAPORAN PENJUALAN' : 'LAPORAN PEMBELIAN';
        $partnerLabel = $isPenjualan ? 'Pelanggan' : 'Pemasok';
        $partnerKey = $isPenjualan ? 'nama_pelanggan' : 'nama_pemasok';
        $invoiceKey = $isPenjualan ? 'no_faktur' : 'no_faktur_pembelian';
        $paidLabel = $isPenjualan ? 'Terbayar' : 'Dibayar';
        $dueLabel = $isPenjualan ? 'Sisa Piutang' : 'Sisa Utang';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', $data['perusahaan']['nama_perusahaan'] ?? 'SimpleAkunting')->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', $title)->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->setCellValue('A3', 'Periode: ' . ($data['periode_1'] ?? '-'));

        $row = 5;
        $headers = ['No', 'Tanggal', 'No. Faktur', $partnerLabel, 'Rincian Item', 'Metode', 'Status', 'Subtotal', 'Diskon', 'Pajak', 'Total', $paidLabel, $dueLabel];
        $sheet->fromArray($headers, NULL, 'A' . $row);
        $sheet->getStyle("A{$row}:M{$row}")->getFont()->setBold(true);
        $row++;

        $no = 1;
        foreach ($data['laporan'] as $item) {
            $sheet->fromArray([
                $no++,
                date('d/m/Y', strtotime($item['tanggal_faktur'])),
                $item[$invoiceKey] ?? '-',
                $item[$partnerKey] ?? '-',
                $item['item_summary'] ?? '-',
                $item['metode_pembayaran'] ?? '-',
                $item['status_pembayaran'] ?? '-',
                (float)($item['subtotal_calc'] ?? 0),
                (float)($item['diskon'] ?? 0),
                (float)($item['pajak'] ?? 0),
                (float)($item['total'] ?? 0),
                (float)($item['terbayar_calc'] ?? 0),
                (float)($item['sisa_tagihan'] ?? 0),
            ], NULL, 'A' . $row);
            $row++;
        }

        $summary = $data['summary'];
        $sheet->setCellValue("A{$row}", 'TOTAL');
        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->setCellValue("H{$row}", $summary['subtotal']);
        $sheet->setCellValue("I{$row}", $summary['diskon']);
        $sheet->setCellValue("J{$row}", $summary['pajak']);
        $sheet->setCellValue("K{$row}", $summary['total']);
        $sheet->setCellValue("L{$row}", $summary['terbayar']);
        $sheet->setCellValue("M{$row}", $summary['sisa_tagihan']);
        $sheet->getStyle("A{$row}:M{$row}")->getFont()->setBold(true);
        $sheet->getStyle("H6:M{$row}")->getNumberFormat()->setFormatCode('#,##0.00');

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = $isPenjualan ? 'Laporan_Penjualan' : 'Laporan_Pembelian';
        $this->_outputExcel($spreadsheet, $filename);
    }

    private function _preparePersediaanReport() {
        $tenant_id = $this->tenantId();
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? $_POST['tanggal_selesai_export'] ?? $_GET['tanggal_selesai'] ?? date('Y-m-d');
        $kategori = trim((string)($_POST['kategori'] ?? $_POST['kategori_export'] ?? $_GET['kategori'] ?? ''));
        $kategori = ($kategori !== '') ? $kategori : null;
        $status_stok = $_POST['status_stok'] ?? $_POST['status_stok_export'] ?? $_GET['status_stok'] ?? '';
        $status_stok = in_array($status_stok, ['tersedia', 'menipis', 'habis'], true) ? $status_stok : null;
        $search = trim((string)($_POST['search'] ?? $_POST['search_export'] ?? $_GET['search'] ?? ''));
        $search = ($search !== '') ? $search : null;

        $data = $this->_prepareLaporanData(null, [
            'tanggal_selesai' => $tanggal_selesai
        ]);

        $persediaanModel = $this->model('Persediaan');
        $rows = $persediaanModel->getLaporanPersediaan($tanggal_selesai, $kategori, $status_stok, $search, $tenant_id);
        $rows = is_array($rows) ? $rows : [];

        $summary = [
            'count' => count($rows),
            'total_qty' => 0.0,
            'total_nilai_beli' => 0.0,
            'total_nilai_jual' => 0.0,
            'total_potensi_laba' => 0.0,
            'stok_menipis_count' => 0,
            'stok_habis_count' => 0,
        ];

        foreach ($rows as $r) {
            $stok = (float)($r['stok_posisi'] ?? 0);
            $summary['total_qty'] += $stok;
            $summary['total_nilai_beli'] += (float)($r['nilai_persediaan'] ?? 0);
            $summary['total_nilai_jual'] += (float)($r['nilai_jual'] ?? 0);
            $summary['total_potensi_laba'] += (float)($r['potensi_laba'] ?? 0);
            if ($stok <= 0) {
                $summary['stok_habis_count']++;
            } elseif ($stok <= 5) {
                $summary['stok_menipis_count']++;
            }
        }

        $data['laporan'] = $rows;
        $data['summary'] = $summary;
        $data['categories'] = $persediaanModel->getKategoriList($tenant_id);
        $data['tanggal_selesai'] = $tanggal_selesai;
        $data['kategori'] = $kategori;
        $data['status_stok'] = $status_stok;
        $data['search'] = $search;

        return $data;
    }

    private function _prepareMutasiPersediaanReport() {
        $tenant_id = $this->tenantId();
        $tanggal_mulai = $_POST['tanggal_mulai'] ?? $_POST['tanggal_mulai_export'] ?? $_GET['tanggal_mulai'] ?? date('Y-m-01');
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? $_POST['tanggal_selesai_export'] ?? $_GET['tanggal_selesai'] ?? date('Y-m-t');
        $id_barang = $_POST['id_barang'] ?? $_POST['id_barang_export'] ?? $_GET['id_barang'] ?? null;
        $id_barang = ($id_barang !== '' && $id_barang !== null) ? (int)$id_barang : null;
        $kategori = trim((string)($_POST['kategori'] ?? $_POST['kategori_export'] ?? $_GET['kategori'] ?? ''));
        $kategori = ($kategori !== '') ? $kategori : null;
        $jenis_mutasi = $_POST['jenis_mutasi'] ?? $_POST['jenis_mutasi_export'] ?? $_GET['jenis_mutasi'] ?? '';
        $jenis_mutasi = in_array($jenis_mutasi, ['IN', 'OUT', 'aktif'], true) ? $jenis_mutasi : null;
        $mode = $_POST['mode'] ?? $_POST['mode_export'] ?? $_GET['mode'] ?? 'rekap';
        $mode = in_array($mode, ['rekap', 'kartu'], true) ? $mode : 'rekap';

        $data = $this->_prepareLaporanData(null, [
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_selesai' => $tanggal_selesai
        ]);

        $persediaanModel = $this->model('Persediaan');
        $mutasi = $persediaanModel->getLaporanMutasiPersediaan(
            $tanggal_mulai,
            $tanggal_selesai,
            $id_barang,
            $kategori,
            $jenis_mutasi,
            $tenant_id
        );

        $rekap = $mutasi['rekap'] ?? [];
        $kartu = $mutasi['kartu'] ?? [];

        $summary = [
            'item_count' => count($rekap),
            'trx_count' => count($kartu),
            'total_awal_qty' => 0.0,
            'total_masuk_qty' => 0.0,
            'total_keluar_qty' => 0.0,
            'total_akhir_qty' => 0.0,
            'total_awal_nilai' => 0.0,
            'total_masuk_nilai' => 0.0,
            'total_keluar_nilai' => 0.0,
            'total_akhir_nilai' => 0.0,
        ];

        foreach ($rekap as $row) {
            $summary['total_awal_qty'] += (float)$row['stok_awal_periode'];
            $summary['total_masuk_qty'] += (float)$row['total_masuk'];
            $summary['total_keluar_qty'] += (float)$row['total_keluar'];
            $summary['total_akhir_qty'] += (float)$row['stok_akhir_periode'];
            $summary['total_awal_nilai'] += (float)$row['nilai_awal'];
            $summary['total_masuk_nilai'] += (float)$row['nilai_masuk'];
            $summary['total_keluar_nilai'] += (float)$row['nilai_keluar'];
            $summary['total_akhir_nilai'] += (float)$row['nilai_akhir'];
        }

        $selectedBarang = null;
        if (!empty($id_barang)) {
            $selectedBarang = $persediaanModel->getBarangById($id_barang, $tenant_id);
        }

        $data['rekap'] = $rekap;
        $data['kartu'] = $kartu;
        $data['saldo_awal_selected'] = $mutasi['saldo_awal_selected'] ?? null;
        $data['saldo_akhir_selected'] = $mutasi['saldo_akhir_selected'] ?? null;
        $data['selected_barang'] = $selectedBarang;
        $data['summary'] = $summary;
        $data['all_barang'] = $persediaanModel->getAllBarang($tenant_id);
        $data['categories'] = $persediaanModel->getKategoriList($tenant_id);
        $data['tanggal_mulai'] = $tanggal_mulai;
        $data['tanggal_selesai'] = $tanggal_selesai;
        $data['id_barang'] = $id_barang;
        $data['kategori'] = $kategori;
        $data['jenis_mutasi'] = $jenis_mutasi;
        $data['mode'] = $mode;

        return $data;
    }

    private function _exportPersediaanExcel(array $data) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Persediaan');
        $sheet->setCellValue('A1', $data['perusahaan']['nama_perusahaan'] ?? 'SimpleAkunting')->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'LAPORAN POSISI & VALUASI PERSEDIAAN')->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->setCellValue('A3', 'Per Tanggal: ' . ($data['periode_1'] ?? '-'));

        $row = 5;
        $headers = ['No', 'Kode Barang', 'Nama Barang', 'Kategori', 'Satuan', 'Stok Awal', 'Total Masuk', 'Total Keluar', 'Stok Akhir', 'Harga Beli', 'Harga Jual', 'Nilai Persediaan (HPP)', 'Potensi Nilai Jual'];
        $sheet->fromArray($headers, NULL, 'A' . $row);
        $sheet->getStyle("A{$row}:M{$row}")->getFont()->setBold(true);
        $row++;

        $no = 1;
        foreach (($data['laporan'] ?? []) as $item) {
            $sheet->fromArray([
                $no++,
                $item['kode_barang'] ?? '-',
                $item['nama_barang'] ?? '-',
                $item['kategori'] ?? '-',
                $item['satuan'] ?? '-',
                (float)($item['stok_awal'] ?? 0),
                (float)($item['total_masuk_sd'] ?? 0),
                (float)($item['total_keluar_sd'] ?? 0),
                (float)($item['stok_posisi'] ?? 0),
                (float)($item['harga_beli'] ?? 0),
                (float)($item['harga_jual'] ?? 0),
                (float)($item['nilai_persediaan'] ?? 0),
                (float)($item['nilai_jual'] ?? 0),
            ], NULL, 'A' . $row);
            $row++;
        }

        $summary = $data['summary'] ?? [];
        $sheet->setCellValue("A{$row}", 'TOTAL');
        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("I{$row}", (float)($summary['total_qty'] ?? 0));
        $sheet->setCellValue("L{$row}", (float)($summary['total_nilai_beli'] ?? 0));
        $sheet->setCellValue("M{$row}", (float)($summary['total_nilai_jual'] ?? 0));
        $sheet->getStyle("A{$row}:M{$row}")->getFont()->setBold(true);
        $sheet->getStyle("F6:M{$row}")->getNumberFormat()->setFormatCode('#,##0.00');

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $this->_outputExcel($spreadsheet, 'Laporan_Persediaan');
    }

    private function _exportMutasiPersediaanExcel(array $data) {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Rekapitulasi Mutasi per Barang
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Mutasi');
        $sheet->setCellValue('A1', $data['perusahaan']['nama_perusahaan'] ?? 'SimpleAkunting')->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'LAPORAN MUTASI PERSEDIAAN (REKAP PER BARANG)')->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->setCellValue('A3', 'Periode: ' . ($data['periode_1'] ?? '-'));

        $row = 5;
        $headers = ['No', 'Kode Barang', 'Nama Barang', 'Kategori', 'Satuan', 'Stok Awal', 'Masuk (Beli)', 'Masuk (Produksi)', 'Total Masuk', 'Keluar (Jual)', 'Keluar (Produksi)', 'Total Keluar', 'Stok Akhir', 'Harga Beli', 'Nilai Akhir'];
        $sheet->fromArray($headers, NULL, 'A' . $row);
        $sheet->getStyle("A{$row}:O{$row}")->getFont()->setBold(true);
        $row++;

        $no = 1;
        foreach (($data['rekap'] ?? []) as $item) {
            $sheet->fromArray([
                $no++,
                $item['kode_barang'] ?? '-',
                $item['nama_barang'] ?? '-',
                $item['kategori'] ?? '-',
                $item['satuan'] ?? '-',
                (float)$item['stok_awal_periode'],
                (float)$item['masuk_beli'],
                (float)$item['masuk_produksi'],
                (float)$item['total_masuk'],
                (float)$item['keluar_jual'],
                (float)$item['keluar_produksi'],
                (float)$item['total_keluar'],
                (float)$item['stok_akhir_periode'],
                (float)$item['harga_beli'],
                (float)$item['nilai_akhir'],
            ], NULL, 'A' . $row);
            $row++;
        }

        $summary = $data['summary'] ?? [];
        $sheet->setCellValue("A{$row}", 'TOTAL');
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("F{$row}", (float)($summary['total_awal_qty'] ?? 0));
        $sheet->setCellValue("I{$row}", (float)($summary['total_masuk_qty'] ?? 0));
        $sheet->setCellValue("L{$row}", (float)($summary['total_keluar_qty'] ?? 0));
        $sheet->setCellValue("M{$row}", (float)($summary['total_akhir_qty'] ?? 0));
        $sheet->setCellValue("O{$row}", (float)($summary['total_akhir_nilai'] ?? 0));
        $sheet->getStyle("A{$row}:O{$row}")->getFont()->setBold(true);
        $sheet->getStyle("F6:O{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
        foreach (range('A', 'O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Rincian Transaksi Mutasi
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rincian Mutasi');
        $sheet2->setCellValue('A1', $data['perusahaan']['nama_perusahaan'] ?? 'SimpleAkunting')->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->setCellValue('A2', 'RINCIAN TRANSAKSI MUTASI PERSEDIAAN')->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet2->setCellValue('A3', 'Periode: ' . ($data['periode_1'] ?? '-'));

        $r2 = 5;
        $headers2 = ['No', 'Tanggal', 'No. Dokumen', 'Sumber', 'Tipe', 'Kode Barang', 'Nama Barang', 'Satuan', 'Masuk', 'Keluar', 'Saldo Setelah', 'Keterangan'];
        $sheet2->fromArray($headers2, NULL, 'A' . $r2);
        $sheet2->getStyle("A{$r2}:L{$r2}")->getFont()->setBold(true);
        $r2++;

        $no2 = 1;
        foreach (($data['kartu'] ?? []) as $mov) {
            $sheet2->fromArray([
                $no2++,
                date('d/m/Y', strtotime($mov['tanggal'])),
                $mov['no_dokumen'] ?? '-',
                $mov['sumber'] ?? '-',
                $mov['tipe_mutasi'] ?? '-',
                $mov['kode_barang'] ?? '-',
                $mov['nama_barang'] ?? '-',
                $mov['satuan'] ?? '-',
                (float)($mov['qty_masuk'] ?? 0),
                (float)($mov['qty_keluar'] ?? 0),
                (float)($mov['saldo_setelah'] ?? 0),
                $mov['keterangan'] ?? '-',
            ], NULL, 'A' . $r2);
            $r2++;
        }
        if ($r2 > 6) {
            $sheet2->getStyle("I6:K" . ($r2 - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        }
        foreach (range('A', 'L') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $this->_outputExcel($spreadsheet, 'Laporan_Mutasi_Persediaan');
    }

    private function _prepareLaporanData($modelFunction, $params, $modelName = 'Jurnal') {
        $tenant_id = $this->tenantId();
        
        // Extract dimensions
        $id_unit = $params['id_unit'] ?? null;
        $id_program = $params['id_program'] ?? null;
        unset($params['id_unit'], $params['id_program']);
        
        $call_params = array_values($params);
        $call_params[] = $tenant_id;
        $call_params[] = $id_unit;
        $call_params[] = $id_program;
        
        if ($modelFunction) $data['laporan'] = call_user_func_array([$this->model($modelName), $modelFunction], $call_params);
        
        $data['units'] = $this->model('Unit')->getAllUnits($tenant_id);
        $data['programs'] = $this->model('Program')->getAllPrograms($tenant_id);
        $data['id_unit'] = $id_unit;
        $data['id_program'] = $id_program;
        
        $data['perusahaan'] = $this->model('Perusahaan')->getPerusahaan($tenant_id);
        if (!$data['perusahaan']) {
            $data['perusahaan'] = [
                'nama_perusahaan' => '(Perusahaan Belum Diatur)',
                'alamat' => '',
                'telepon' => '',
                'email' => '',
                'kota_laporan' => 'Mojokerto',
                'penandatangan_1_id' => null,
                'penandatangan_2_id' => null
            ];
        }
        $userModel = $this->model('User');
        
        $p1_id = $data['perusahaan']['penandatangan_1_id'] ?? null;
        $user1 = $p1_id ? $userModel->getUserById($p1_id, $tenant_id) : ['nama_user' => '(Belum Diatur)', 'jabatan' => 'Pimpinan'];
        if (!empty($user1['nama_lengkap'])) $user1['nama_user'] = $user1['nama_lengkap'];
        $data['penandatangan_1'] = $user1;
        
        $p2_id = $data['perusahaan']['penandatangan_2_id'] ?? null;
        $user2 = $p2_id ? $userModel->getUserById($p2_id, $tenant_id) : ['nama_user' => '(Belum Diatur)', 'jabatan' => 'Bendahara'];
        if (!empty($user2['nama_lengkap'])) $user2['nama_user'] = $user2['nama_lengkap'];
        $data['penandatangan_2'] = $user2;
        
        $data['kota_laporan'] = $data['perusahaan']['kota_laporan'] ?? 'Mojokerto';
        
        // Periode strings
        $data['periode_1'] = '';
        $data['periode_2'] = null;
        if (isset($params['tanggal_mulai_1'])) {
            $data['periode_1'] = date('d/m/Y', strtotime($params['tanggal_mulai_1'])) . ' - ' . date('d/m/Y', strtotime($params['tanggal_selesai_1']));
            if (!empty($params['tanggal_mulai_2']) && !empty($params['tanggal_selesai_2'])) {
                $data['periode_2'] = date('d/m/Y', strtotime($params['tanggal_mulai_2'])) . ' - ' . date('d/m/Y', strtotime($params['tanggal_selesai_2']));
            }
        } elseif (isset($params['tanggal_mulai'])) {
            $data['periode_1'] = date('d/m/Y', strtotime($params['tanggal_mulai'])) . ' - ' . date('d/m/Y', strtotime($params['tanggal_selesai']));
        } elseif (isset($params['tanggal_selesai_1'])) {
            $data['periode_1'] = date('d/m/Y', strtotime($params['tanggal_selesai_1']));
            if (!empty($params['tanggal_selesai_2'])) {
                $data['periode_2'] = date('d/m/Y', strtotime($params['tanggal_selesai_2']));
            }
        } elseif (isset($params['tanggal_selesai'])) {
            $data['periode_1'] = date('d/m/Y', strtotime($params['tanggal_selesai']));
        }
        return $data;
    }

    private function _generatePdf($view, $data, $filename, $orientation = 'portrait') {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        ob_start();
        $this->view($view, $data);
        $html = ob_get_clean();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();
        if (ob_get_length()) ob_end_clean();
        $dompdf->stream($filename . ".pdf", ["Attachment" => 0]);
        exit;
    }

    private function _outputExcel($spreadsheet, $filename) {
        if (ob_get_length()) ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '_' . date('Ymd') . '.xlsx"');
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    // --- LAPORAN ASET, PELANGGAN, PEMASOK (KOLOM KUSTOM) ---

    public function aset() {
        $data = $this->_prepareMasterCustomReport('aset');
        $this->view('templates/header', $data);
        $this->view('laporan/master_custom', $data);
        $this->view('templates/footer');
    }

    public function cetakAset() {
        $data = $this->_prepareMasterCustomReport('aset');
        $this->view('laporan/cetak_master_custom', $data);
    }

    public function eksporAset() {
        $data = $this->_prepareMasterCustomReport('aset');
        $this->_exportMasterCustomExcel($data);
    }

    public function pelanggan() {
        $data = $this->_prepareMasterCustomReport('pelanggan');
        $this->view('templates/header', $data);
        $this->view('laporan/master_custom', $data);
        $this->view('templates/footer');
    }

    public function cetakPelanggan() {
        $data = $this->_prepareMasterCustomReport('pelanggan');
        $this->view('laporan/cetak_master_custom', $data);
    }

    public function eksporPelanggan() {
        $data = $this->_prepareMasterCustomReport('pelanggan');
        $this->_exportMasterCustomExcel($data);
    }

    public function pemasok() {
        $data = $this->_prepareMasterCustomReport('pemasok');
        $this->view('templates/header', $data);
        $this->view('laporan/master_custom', $data);
        $this->view('templates/footer');
    }

    public function cetakPemasok() {
        $data = $this->_prepareMasterCustomReport('pemasok');
        $this->view('laporan/cetak_master_custom', $data);
    }

    public function eksporPemasok() {
        $data = $this->_prepareMasterCustomReport('pemasok');
        $this->_exportMasterCustomExcel($data);
    }

    private function _prepareMasterCustomReport($type) {
        $tenantId = Auth::getTenantId();
        $search = trim($_GET['q'] ?? '');
        $statusFilter = trim($_GET['status'] ?? '');

        $configs = [
            'aset' => [
                'judul' => 'Laporan Aset Tetap',
                'subtitle' => 'Daftar inventaris dan parameter penyusutan aset tetap',
                'badge' => 'LAPORAN ASET TETAP',
                'slug' => 'aset',
                'cetak_method' => 'cetakAset',
                'ekspor_method' => 'eksporAset',
                'filename' => 'LaporanAsetTetap',
                'columns' => [
                    'kode_aset' => ['label' => 'Kode Aset', 'type' => 'text', 'default' => true],
                    'nama_aset' => ['label' => 'Nama Aset', 'type' => 'text', 'default' => true],
                    'kategori' => ['label' => 'Kategori', 'type' => 'text', 'default' => true],
                    'tanggal_perolehan' => ['label' => 'Tgl Perolehan', 'type' => 'date', 'default' => true],
                    'harga_perolehan' => ['label' => 'Harga Perolehan', 'type' => 'currency', 'default' => true, 'total' => true],
                    'nilai_residu' => ['label' => 'Nilai Residu', 'type' => 'currency', 'default' => true, 'total' => true],
                    'umur_ekonomis' => ['label' => 'Umur Ekonomis (Thn)', 'type' => 'number', 'default' => true],
                    'metode_penyusutan' => ['label' => 'Metode Penyusutan', 'type' => 'text', 'default' => true],
                    'akun_aset' => ['label' => 'Akun Aset', 'type' => 'text', 'default' => false],
                    'akun_akumulasi' => ['label' => 'Akun Akumulasi', 'type' => 'text', 'default' => false],
                    'akun_beban' => ['label' => 'Akun Beban', 'type' => 'text', 'default' => false],
                    'status' => ['label' => 'Status', 'type' => 'badge', 'default' => true],
                ],
            ],
            'pelanggan' => [
                'judul' => 'Laporan Data Pelanggan',
                'subtitle' => 'Rekapitulasi master data pelanggan dan saldo piutang',
                'badge' => 'LAPORAN PELANGGAN',
                'slug' => 'pelanggan',
                'cetak_method' => 'cetakPelanggan',
                'ekspor_method' => 'eksporPelanggan',
                'filename' => 'LaporanPelanggan',
                'columns' => [
                    'nama_pelanggan' => ['label' => 'Nama Pelanggan', 'type' => 'text', 'default' => true],
                    'nama_unit' => ['label' => 'Unit Usaha', 'type' => 'text', 'default' => true],
                    'telepon' => ['label' => 'Telepon', 'type' => 'text', 'default' => true],
                    'email' => ['label' => 'Email', 'type' => 'text', 'default' => true],
                    'alamat' => ['label' => 'Alamat', 'type' => 'text', 'default' => true],
                    'saldo_awal_piutang' => ['label' => 'Saldo Awal Piutang', 'type' => 'currency', 'default' => true, 'total' => true],
                    'saldo_terkini_piutang' => ['label' => 'Saldo Terkini Piutang', 'type' => 'currency', 'default' => true, 'total' => true],
                ],
            ],
            'pemasok' => [
                'judul' => 'Laporan Data Pemasok',
                'subtitle' => 'Rekapitulasi master data pemasok dan saldo utang',
                'badge' => 'LAPORAN PEMASOK',
                'slug' => 'pemasok',
                'cetak_method' => 'cetakPemasok',
                'ekspor_method' => 'eksporPemasok',
                'filename' => 'LaporanPemasok',
                'columns' => [
                    'nama_pemasok' => ['label' => 'Nama Pemasok', 'type' => 'text', 'default' => true],
                    'nama_unit' => ['label' => 'Unit Usaha', 'type' => 'text', 'default' => true],
                    'telepon' => ['label' => 'Telepon', 'type' => 'text', 'default' => true],
                    'email' => ['label' => 'Email', 'type' => 'text', 'default' => true],
                    'alamat' => ['label' => 'Alamat', 'type' => 'text', 'default' => true],
                    'saldo_awal_hutang' => ['label' => 'Saldo Awal Utang', 'type' => 'currency', 'default' => true, 'total' => true],
                    'saldo_terkini_hutang' => ['label' => 'Saldo Terkini Utang', 'type' => 'currency', 'default' => true, 'total' => true],
                ],
            ],
        ];

        $cfg = $configs[$type];
        $allColumns = $cfg['columns'];
        $defaultCols = array_keys(array_filter($allColumns, function ($c) { return !empty($c['default']); }));

        $requestedCols = $_GET['cols'] ?? null;
        if (is_array($requestedCols) && !empty($requestedCols)) {
            $selectedCols = array_values(array_intersect($requestedCols, array_keys($allColumns)));
            if (empty($selectedCols)) {
                $selectedCols = $defaultCols;
            }
        } else {
            $selectedCols = $defaultCols;
        }

        if ($type === 'aset') {
            $rows = $this->model('Aset_model')->getAllAset($tenantId);
        } elseif ($type === 'pelanggan') {
            $rows = $this->model('Pelanggan_model')->getAllPelanggan($tenantId);
        } else {
            $rows = $this->model('Pemasok_model')->getAllPemasok($tenantId);
        }

        if ($search !== '' || ($type === 'aset' && $statusFilter !== '')) {
            $needle = mb_strtolower($search);
            $rows = array_values(array_filter($rows, function ($row) use ($needle, $type, $statusFilter) {
                if ($type === 'aset' && $statusFilter !== '' && ($row['status'] ?? '') !== $statusFilter) {
                    return false;
                }
                if ($needle !== '') {
                    $haystack = mb_strtolower(implode(' ', array_map(function ($v) {
                        return is_scalar($v) ? (string)$v : '';
                    }, $row)));
                    return mb_strpos($haystack, $needle) !== false;
                }
                return true;
            }));
        }

        $totals = [];
        foreach ($selectedCols as $colKey) {
            if (!empty($allColumns[$colKey]['total'])) {
                $totals[$colKey] = 0.0;
                foreach ($rows as $r) {
                    $totals[$colKey] += (float)($r[$colKey] ?? 0);
                }
            }
        }

        return [
            'judul' => $cfg['judul'],
            'subtitle' => $cfg['subtitle'],
            'badge' => $cfg['badge'],
            'type' => $type,
            'slug' => $cfg['slug'],
            'cetak_method' => $cfg['cetak_method'],
            'ekspor_method' => $cfg['ekspor_method'],
            'filename' => $cfg['filename'],
            'all_columns' => $allColumns,
            'selected_cols' => $selectedCols,
            'default_cols' => $defaultCols,
            'rows' => $rows,
            'totals' => $totals,
            'search' => $search,
            'status_filter' => $statusFilter,
            'perusahaan' => $this->model('Perusahaan_model')->getPerusahaan($tenantId),
        ];
    }

    private function _exportMasterCustomExcel($data) {
        if (ob_get_length()) ob_end_clean();
        $filename = $data['filename'] . '_' . date('Ymd') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        echo "\xEF\xBB\xBF";
        echo '<html><head><meta charset="UTF-8"></head><body>';
        echo '<h3>' . htmlspecialchars($data['judul']) . '</h3>';
        echo '<p>Dicetak pada: ' . date('d/m/Y H:i') . '</p>';
        echo '<table border="1" cellspacing="0" cellpadding="4">';
        echo '<thead><tr><th>No</th>';
        foreach ($data['selected_cols'] as $colKey) {
            echo '<th>' . htmlspecialchars($data['all_columns'][$colKey]['label']) . '</th>';
        }
        echo '</tr></thead><tbody>';

        $no = 1;
        foreach ($data['rows'] as $row) {
            echo '<tr><td>' . ($no++) . '</td>';
            foreach ($data['selected_cols'] as $colKey) {
                $colDef = $data['all_columns'][$colKey];
                $val = $row[$colKey] ?? '';
                if ($colDef['type'] === 'currency') {
                    echo '<td style="text-align:right;">' . number_format((float)$val, 2, ',', '.') . '</td>';
                } elseif ($colDef['type'] === 'date' && !empty($val)) {
                    echo '<td>' . date('d/m/Y', strtotime($val)) . '</td>';
                } else {
                    echo '<td>' . htmlspecialchars((string)$val) . '</td>';
                }
            }
            echo '</tr>';
        }

        if (!empty($data['totals'])) {
            echo '<tr style="font-weight:bold;"><td colspan="1">TOTAL</td>';
            foreach ($data['selected_cols'] as $colKey) {
                if (isset($data['totals'][$colKey])) {
                    echo '<td style="text-align:right;">' . number_format($data['totals'][$colKey], 2, ',', '.') . '</td>';
                } else {
                    echo '<td></td>';
                }
            }
            echo '</tr>';
        }

        echo '</tbody></table></body></html>';
        exit;
    }
}