<?php

class Programs extends Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Auth::isLoggedIn()) {
            header('Location: ' . BASEURL . '/login');
            exit;
        }
    }

    public function index()
    {
        if (!Auth::hasPermission('menu_programs') && !Auth::isAdmin() && !Auth::isManager()) {
            Flash::setFlash('Akses Ditolak', 'Anda tidak memiliki izin untuk mengakses menu ini', 'danger');
            header('Location: ' . BASEURL . '/dashboard');
            exit;
        }
        $data['judul'] = 'Manajemen Program & Sumber Dana';
        $data['programs'] = $this->model('Program')->getAllPrograms($this->tenantId());

        $this->view('templates/header', $data);
        $this->view('programs/index', $data);
        $this->view('templates/footer');
    }

    public function tambah()
    {
        if (!Auth::hasPermission('trx_programs_manage') && !Auth::isAdmin() && !Auth::isManager()) {
            Flash::setFlash('Akses Ditolak', 'Anda tidak memiliki izin untuk mengelola data program', 'danger');
            header('Location: ' . BASEURL . '/programs');
            exit;
        }
        if ($this->model('Program')->tambahProgram($_POST, $this->tenantId()) > 0) {
            Logger::log('CREATE_PROGRAM', 'Program & Dana', "Menambahkan program '" . ($_POST['nama_program'] ?? '-') . "'.", [
                'new_values' => $_POST
            ]);
            Flash::setFlash('Berhasil', 'Program baru telah ditambahkan', 'success');
        } else {
            Flash::setFlash('Gagal', 'Terjadi kesalahan saat menambah program', 'danger');
        }
        header('Location: ' . BASEURL . '/programs');
    }

    public function ubah()
    {
        if (!Auth::hasPermission('trx_programs_manage') && !Auth::isAdmin() && !Auth::isManager()) {
            Flash::setFlash('Akses Ditolak', 'Anda tidak memiliki izin untuk mengelola data program', 'danger');
            header('Location: ' . BASEURL . '/programs');
            exit;
        }
        $oldProgram = !empty($_POST['id_program']) ? $this->model('Program')->getProgramById($_POST['id_program'], $this->tenantId()) : null;
        if ($this->model('Program')->ubahProgram($_POST, $this->tenantId()) > 0) {
            Logger::log('UPDATE_PROGRAM', 'Program & Dana', "Memperbarui program '" . ($_POST['nama_program'] ?? '-') . "'.", [
                'record_id' => $_POST['id_program'] ?? null,
                'old_values' => $oldProgram,
                'new_values' => $_POST
            ]);
            Flash::setFlash('Berhasil', 'Data program telah diperbarui', 'success');
        } else {
            Flash::setFlash('Gagal', 'Tidak ada perubahan data', 'info');
        }
        header('Location: ' . BASEURL . '/programs');
    }

    public function hapus($id)
    {
        if (!Auth::hasPermission('trx_programs_manage') && !Auth::isAdmin() && !Auth::isManager()) {
            Flash::setFlash('Akses Ditolak', 'Anda tidak memiliki izin untuk mengelola data program', 'danger');
            header('Location: ' . BASEURL . '/programs');
            exit;
        }
        $oldProgram = $this->model('Program')->getProgramById($id, $this->tenantId());
        if ($this->model('Program')->hapusProgram($id, $this->tenantId()) > 0) {
            Logger::log('DELETE_PROGRAM', 'Program & Dana', "Menghapus program '" . ($oldProgram['nama_program'] ?? "ID #{$id}") . "'.", [
                'record_id' => $id,
                'old_values' => $oldProgram
            ]);
            Flash::setFlash('Berhasil', 'Program telah dihapus', 'success');
        } else {
            Flash::setFlash('Gagal', 'Gagal menghapus program', 'danger');
        }
        header('Location: ' . BASEURL . '/programs');
    }

    public function realisasi($id)
    {
        if (!Auth::hasPermission('rep_programs_realization') && !Auth::isAdmin() && !Auth::isManager()) {
            Flash::setFlash('Akses Ditolak', 'Anda tidak memiliki izin untuk melihat laporan realisasi program', 'danger');
            header('Location: ' . BASEURL . '/programs');
            exit;
        }
        $data['judul'] = 'Laporan Realisasi Penggunaan Dana';
        $data['realisasi'] = $this->model('Program')->getProgramRealization($id, $this->tenantId());

        if (!$data['realisasi']) {
            Flash::setFlash('Gagal', 'Program tidak ditemukan', 'danger');
            header('Location: ' . BASEURL . '/programs');
            exit;
        }

        $data['perusahaan'] = $this->model('Perusahaan')->getPerusahaan($this->tenantId());

        $this->view('templates/header', $data);
        $this->view('programs/realisasi', $data);
        $this->view('templates/footer');
    }
}
