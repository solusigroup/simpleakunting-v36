<?php

class Pembelian extends Controller {
    use PeriodLockTrait;

    public function __construct() {
        parent::__construct();
    }

    public function index() {
        $data['judul'] = 'Jurnal Pembelian';
        $data['pembelian'] = $this->model('Pembelian')->getAllPembelian($this->tenantId());
        $this->view('templates/header', $data);
        $this->view('pembelian/index', $data);
        $this->view('templates/footer');
    }

    public function tambah() {
        $data['judul'] = 'Tambah Pembelian Baru';
        $data['pemasok'] = $this->model('Pemasok')->getAllPemasok($this->tenantId());
        $data['barang'] = $this->model('Persediaan')->getAllBarang($this->tenantId());
        $data['akun_kas'] = $this->model('Akun')->getAkunKasBank($this->tenantId());
        $data['perusahaan'] = $this->model('Perusahaan')->getPerusahaan($this->tenantId());
        $data['no_faktur_pembelian'] = $this->generateAutoNumber('PB', 'pembelian', 'no_faktur_pembelian', $this->tenantId());

        $this->view('templates/header', $data);
        $this->view('pembelian/tambah', $data);
        $this->view('templates/footer');
    }

    public function simpan() {
        // PERLINDUNGAN: Periksa tanggal transaksi sebelum menyimpan
        $this->checkPeriodLock($_POST['tanggal_faktur'], BASEURL . '/pembelian');

        $pemasok = $this->model('Pemasok')->getPemasokById($_POST['id_pemasok'], $this->tenantId());
        $_POST['nama_pemasok'] = $pemasok['nama_pemasok'];
        if ($this->model('Pembelian')->simpanPembelian($_POST, $this->tenantId())) {
            Logger::log('CREATE_PEMBELIAN', 'Pembelian', "Mencatat faktur pembelian '" . ($_POST['no_faktur_pembelian'] ?? '-') . "'.", [
                'record_id' => $_POST['no_faktur_pembelian'] ?? null,
                'new_values' => $_POST
            ]);
            Flash::setFlash('Transaksi pembelian berhasil disimpan dan dijurnal.', 'success');
            header('Location: ' . BASEURL . '/pembelian');
            exit;
        } else {
            header('Location: ' . BASEURL . '/pembelian/tambah');
            exit;
        }
    }
    
    public function lihat($id) {
        $data['judul'] = 'Detail Faktur Pembelian';
        $data['pembelian'] = $this->model('Pembelian')->getPembelianByIdWithDetails($id, $this->tenantId());

        if (!$data['pembelian']) {
            Flash::setFlash('Faktur pembelian tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/pembelian');
            exit;
        }

        $this->view('templates/header', $data);
        $this->view('pembelian/lihat', $data);
        $this->view('templates/footer');
    }

    public function cetak($id) {
        $data['pembelian'] = $this->model('Pembelian')->getPembelianByIdWithDetails($id, $this->tenantId());
        if (!$data['pembelian']) {
            Flash::setFlash('Faktur pembelian tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/pembelian');
            exit;
        }
        $data['perusahaan'] = $this->model('Perusahaan')->getPerusahaan($this->tenantId());
        $this->view('pembelian/cetak', $data);
    }


    public function hapus($id) {
        if (!Auth::isAdmin() && !Auth::isManager()) {
            Flash::setFlash('Anda tidak memiliki hak akses untuk tindakan ini.', 'danger');
            header('Location: ' . BASEURL . '/pembelian');
            exit;
        }

        // PERLINDUNGAN: Ambil data pembelian untuk mendapatkan tanggalnya, lalu periksa
        $pembelian = $this->model('Pembelian')->getPembelianByIdWithDetails($id, $this->tenantId());
        if ($pembelian) {
            $this->checkPeriodLock($pembelian['tanggal_faktur'], BASEURL . '/pembelian');
        }
        
        if ($this->model('Pembelian')->hapusPembelian($id, $this->tenantId())) {
            Logger::log('DELETE_PEMBELIAN', 'Pembelian', "Membatalkan faktur pembelian '" . ($pembelian['no_faktur_pembelian'] ?? "ID #{$id}") . "'.", [
                'record_id' => $id,
                'old_values' => $pembelian
            ]);
            Flash::setFlash('Transaksi pembelian berhasil dibatalkan.', 'success');
        }
        header('Location: ' . BASEURL . '/pembelian');
        exit;
    }
}
