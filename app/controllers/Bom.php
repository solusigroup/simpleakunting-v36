<?php

class Bom extends Controller {
    public function __construct() {
        parent::__construct();
    }

    public function index() {
        $data['judul'] = 'Bill of Materials (BOM)';
        $data['bom'] = $this->model('Bom')->getAllBOM($this->tenantId());
        $this->view('templates/header', $data);
        $this->view('bom/index', $data);
        $this->view('templates/footer');
    }

    public function tambah() {
        $data['judul'] = 'Tambah BOM Baru';
        $data['produk'] = $this->model('Persediaan')->getAllBarang($this->tenantId());
        $this->view('templates/header', $data);
        $this->view('bom/tambah', $data);
        $this->view('templates/footer');
    }

    public function simpan() {
        if ($this->model('Bom')->tambahBOM($_POST, $this->tenantId())) {
            Logger::log('CREATE_BOM', 'Manufacturing', "Membuat Bill of Materials '" . ($_POST['nama_bom'] ?? '-') . "'.", [
                'new_values' => $_POST
            ]);
            Flash::setFlash('BOM berhasil disimpan.', 'success');
            header('Location: ' . BASEURL . '/bom');
            exit;
        } else {
            Flash::setFlash('Gagal menyimpan BOM.', 'danger');
            header('Location: ' . BASEURL . '/bom/tambah');
            exit;
        }
    }

    public function lihat($id) {
        $data['judul'] = 'Detail BOM';
        $data['bom'] = $this->model('Bom')->getBOMById($id, $this->tenantId());
        if (!$data['bom']) {
            Flash::setFlash('BOM tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/bom');
            exit;
        }
        $this->view('templates/header', $data);
        $this->view('bom/lihat', $data);
        $this->view('templates/footer');
    }

    public function cetak($id) {
        $data['bom'] = $this->model('Bom')->getBOMById($id, $this->tenantId());
        if (!$data['bom']) {
            Flash::setFlash('BOM tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/bom');
            exit;
        }
        $data['perusahaan'] = $this->model('Perusahaan')->getPerusahaan($this->tenantId());
        $this->view('bom/cetak', $data);
    }


    public function hapus($id) {
        $oldBom = $this->model('Bom')->getBOMById($id, $this->tenantId());
        if ($this->model('Bom')->hapusBOM($id, $this->tenantId())) {
            Logger::log('DELETE_BOM', 'Manufacturing', "Menghapus BOM '" . ($oldBom['nama_bom'] ?? "ID #{$id}") . "'.", [
                'record_id' => $id,
                'old_values' => $oldBom
            ]);
            Flash::setFlash('BOM berhasil dihapus.', 'success');
        }
        header('Location: ' . BASEURL . '/bom');
        exit;
    }
}
