<?php

class Aset extends Controller {

    public function __construct() {
        parent::__construct();
        if (!Auth::isLoggedIn()) {
            header('Location: ' . BASEURL . '/login');
            exit;
        }
    }

    public function index() {
        $data['judul'] = 'Daftar Aset Tetap';
        $data['aset'] = $this->model('Aset')->getAllAset($this->tenantId());
        $data['akun'] = $this->model('Akun')->getAllAkun($this->tenantId());
        $data['incomplete_coa'] = $this->model('Aset')->getAsetWithIncompleteCoa($this->tenantId());
        
        $this->view('templates/header', $data);
        $this->view('aset/index', $data);
        $this->view('templates/footer');
    }

    public function tambah() {
        $data['judul'] = 'Tambah Aset Tetap';
        $data['akun'] = $this->model('Akun')->getAllAkun($this->tenantId());
        $data['kode_otomatis'] = $this->generateAutoNumber('AST', 'aset_tetap', 'kode_aset', $this->tenantId());
        
        // Ambil pengaturan default dari perusahaan
        $data['perusahaan'] = $this->model('Perusahaan')->getPerusahaan($this->tenantId());

        $this->view('templates/header', $data);
        $this->view('aset/tambah', $data);
        $this->view('templates/footer');
    }

    public function simpan() {
        if (empty($_POST['akun_aset']) || empty($_POST['akun_akumulasi']) || empty($_POST['akun_beban'])) {
            Flash::setFlash('Gagal menambahkan aset: Seluruh parameter COA (Akun Aset, Akun Akumulasi, dan Akun Beban) wajib diisi oleh pengguna!', 'danger');
            header('Location: ' . BASEURL . '/aset/tambah');
            exit;
        }

        if ($this->model('Aset')->simpanAset($_POST, $this->tenantId()) > 0) {
            Logger::log('CREATE_ASET', 'Aset Tetap', "Menambahkan aset tetap '" . ($_POST['nama_aset'] ?? '-') . "' (" . ($_POST['kode_aset'] ?? '-') . ").", [
                'record_id' => $_POST['kode_aset'] ?? null,
                'new_values' => $_POST
            ]);
            Flash::setFlash('Aset tetap berhasil ditambahkan dengan parameter COA lengkap.', 'success');
        } else {
            Flash::setFlash('Gagal menambahkan aset tetap.', 'danger');
        }
        header('Location: ' . BASEURL . '/aset');
        exit;
    }

    public function edit($id) {
        $data['judul'] = 'Edit Aset Tetap';
        $data['aset'] = $this->model('Aset')->getAsetById($id, $this->tenantId());
        if (!$data['aset']) {
            Flash::setFlash('Data aset tetap tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/aset');
            exit;
        }
        $data['akun'] = $this->model('Akun')->getAllAkun($this->tenantId());

        $this->view('templates/header', $data);
        $this->view('aset/edit', $data);
        $this->view('templates/footer');
    }

    public function update() {
        $akun_aset = $_POST['akun_aset'] ?? '';
        $akun_akumulasi = $_POST['akun_akumulasi'] ?? $_POST['akun_akumulasi_depresiasi'] ?? '';
        $akun_beban = $_POST['akun_beban'] ?? $_POST['akun_beban_depresiasi'] ?? '';
        $id = $_POST['id'] ?? $_POST['id_aset'] ?? '';

        if (empty($akun_aset) || empty($akun_akumulasi) || empty($akun_beban)) {
            Flash::setFlash('Gagal memperbarui aset: Seluruh parameter COA (Akun Aset, Akun Akumulasi, dan Akun Beban) wajib diisi oleh pengguna!', 'danger');
            header('Location: ' . BASEURL . '/aset/edit/' . $id);
            exit;
        }

        $oldAset = $id ? $this->model('Aset')->getAsetById($id, $this->tenantId()) : null;
        if ($this->model('Aset')->updateAset($_POST, $this->tenantId()) > 0) {
            Logger::log('UPDATE_ASET', 'Aset Tetap', "Memperbarui aset tetap '" . ($_POST['nama_aset'] ?? "ID #{$id}") . "'.", [
                'record_id' => $id,
                'old_values' => $oldAset,
                'new_values' => $_POST
            ]);
            Flash::setFlash('Aset tetap dan parameter COA berhasil diperbarui.', 'success');
        } else {
            Flash::setFlash('Tidak ada perubahan pada data aset tetap.', 'info');
        }
        header('Location: ' . BASEURL . '/aset');
        exit;
    }

    public function settingCoa() {
        $id = $_POST['id_aset'] ?? $_POST['id'] ?? null;
        $akun_aset = trim($_POST['akun_aset'] ?? '');
        $akun_akumulasi = trim($_POST['akun_akumulasi'] ?? '');
        $akun_beban = trim($_POST['akun_beban'] ?? '');

        if (!$id || empty($akun_aset) || empty($akun_akumulasi) || empty($akun_beban)) {
            Flash::setFlash('Gagal menyimpan parameter COA: Seluruh parameter COA (Akun Aset, Akun Akumulasi, dan Akun Beban) wajib diisi oleh pengguna!', 'danger');
            header('Location: ' . BASEURL . '/aset');
            exit;
        }

        $oldAset = $this->model('Aset')->getAsetById($id, $this->tenantId());
        $result = $this->model('Aset')->updateCoaParameter($id, $akun_aset, $akun_akumulasi, $akun_beban, $this->tenantId());
        if ($result) {
            Logger::log('UPDATE_ASET_COA', 'Aset Tetap', "Memperbarui parameter COA aset ID #{$id}.", [
                'record_id' => $id,
                'old_values' => $oldAset,
                'new_values' => $_POST
            ]);
            Flash::setFlash('Setting parameter COA aset berhasil diperbarui.', 'success');
        } else {
            Flash::setFlash('Gagal memperbarui parameter COA aset.', 'danger');
        }
        header('Location: ' . BASEURL . '/aset');
        exit;
    }

    public function hapus($id) {
        $oldAset = $this->model('Aset')->getAsetById($id, $this->tenantId());
        if ($this->model('Aset')->hapusAset($id, $this->tenantId()) > 0) {
            Logger::log('DELETE_ASET', 'Aset Tetap', "Menghapus aset tetap '" . ($oldAset['nama_aset'] ?? "ID #{$id}") . "'.", [
                'record_id' => $id,
                'old_values' => $oldAset
            ]);
            Flash::setFlash('Aset tetap berhasil dihapus.', 'success');
        }
        header('Location: ' . BASEURL . '/aset');
        exit;
    }

    public function susutkan() {
        $bulan = $_POST['bulan'] ?? date('m');
        $tahun = $_POST['tahun'] ?? date('Y');
        
        $result = $this->model('Aset')->prosesPenyusutan($bulan, $tahun, $this->tenantId());
        $count = is_array($result) ? $result['success_count'] : (int)$result;
        $skipped = is_array($result) ? $result['skipped_coa'] : 0;
        if ($count > 0) {
            Logger::log('DEPRECIATION_ASET', 'Aset Tetap', "Memproses penyusutan {$count} aset periode {$bulan}/{$tahun}.", [
                'new_values' => ['bulan' => $bulan, 'tahun' => $tahun, 'count' => $count, 'skipped' => $skipped]
            ]);
        }
        
        if ($count > 0 && $skipped > 0) {
            Flash::setFlash($count . ' aset berhasil disusutkan untuk periode ' . $bulan . '/' . $tahun . '. Catatan: Terdapat ' . $skipped . ' aset dilewati karena parameter COA belum diatur pengguna.', 'warning');
        } elseif ($count > 0) {
            Flash::setFlash($count . ' aset berhasil disusutkan untuk periode ' . $bulan . '/' . $tahun . '.', 'success');
        } elseif ($skipped > 0) {
            Flash::setFlash('Penyusutan tidak dapat diproses: Terdapat ' . $skipped . ' aset aktif yang parameter COA-nya belum lengkap. Harap atur parameter COA pada daftar aset terlebih dahulu.', 'danger');
        } else {
            Flash::setFlash('Tidak ada aset yang perlu disusutkan atau semua aset sudah disusutkan untuk periode ini.', 'info');
        }
        header('Location: ' . BASEURL . '/aset');
        exit;
    }

    public function cetak() {
        $tenantId = $this->tenantId();
        $meta = $this->preparePrintMetadata($tenantId);

        $data = array_merge($meta, [
            'judul' => 'Daftar Aset Tetap',
            'aset'  => $this->model('Aset')->getAllAset($tenantId),
            'akun'  => $this->model('Akun')->getAllAkun($tenantId),
        ]);

        $this->view('aset/cetak', $data);
    }

    public function ekspor() {
        $tenantId = $this->tenantId();
        $aset = $this->model('Aset')->getAllAset($tenantId);
        $perusahaan = $this->model('Perusahaan')->getPerusahaan($tenantId);

        Logger::log('EXPORT_ASET', 'Aset Tetap', 'Mengekspor ' . count($aset) . ' data aset tetap ke Excel.', [
            'new_values' => ['jumlah' => count($aset)]
        ]);

        $rows = [];
        $totalHarga = 0;
        $totalResidu = 0;
        foreach ($aset as $idx => $row) {
            $harga = (float)($row['harga_perolehan'] ?? 0);
            $residu = (float)($row['nilai_residu'] ?? 0);
            $totalHarga += $harga;
            $totalResidu += $residu;

            $rows[] = [
                $idx + 1,
                $row['kode_aset'] ?? '',
                $row['nama_aset'] ?? '',
                !empty($row['tanggal_perolehan']) ? date('d/m/Y', strtotime($row['tanggal_perolehan'])) : '-',
                $harga,
                $residu,
                (int)($row['umur_ekonomis'] ?? 0),
                $row['metode_penyusutan'] ?? 'Garis Lurus',
                $row['akun_aset'] ?? '',
                $row['akun_akumulasi'] ?? '',
                $row['akun_beban'] ?? '',
                $row['status'] ?? 'Aktif',
                $row['keterangan'] ?? '',
            ];
        }

        $this->exportToExcel(
            'Daftar_Aset_Tetap_' . date('Y-m-d') . '.xlsx',
            'Aset Tetap',
            'DAFTAR ASET TETAP - ' . strtoupper($perusahaan['nama_perusahaan'] ?? 'SIMPLE AKUNTING'),
            'Diekspor pada: ' . date('d/m/Y H:i:s'),
            [
                'No', 'Kode Aset', 'Nama Aset', 'Tanggal Perolehan',
                'Harga Perolehan', 'Nilai Residu', 'Umur (Bulan)', 'Metode Penyusutan',
                'Akun Aset', 'Akun Akumulasi', 'Akun Beban', 'Status', 'Keterangan'
            ],
            $rows,
            ['E', 'F'],
            ['label' => 'TOTAL NILAI PEROLEHAN & RESIDU', 'label_colspan' => 4, 'values' => ['E' => $totalHarga, 'F' => $totalResidu]]
        );
    }
}
