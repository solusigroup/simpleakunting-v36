<?php

class Perusahaan extends Controller {

    public function __construct()
    {
        parent::__construct();

        // RBAC: Hanya Superadmin, Admin, atau pengguna dengan hak akses sys_user_management yang diizinkan mengakses pengaturan perusahaan
        if (!Auth::isAdmin() && !Auth::hasRole('Superadmin') && !Auth::hasPermission('sys_user_management')) {
            Flash::setFlash('Akses Ditolak: Anda tidak memiliki hak akses untuk Pengaturan Perusahaan.', 'danger');
            header('Location: ' . BASEURL . '/dashboard');
            exit;
        }
    }

    /**
     * Menampilkan halaman utama Pengaturan Perusahaan.
     * Versi ini juga mengambil daftar pengguna dan daftar akun untuk dropdown.
     */
    public function index() {
        $data['judul'] = 'Pengaturan Perusahaan';
        // Ambil data perusahaan saat ini
        $data['perusahaan'] = $this->model('Perusahaan')->getPerusahaan($this->tenantId());
        // Ambil SEMUA pengguna untuk mengisi pilihan penandatangan
        $data['users'] = $this->model('User')->getAllUsers($this->tenantId());
        // **PERUBAHAN: Ambil SEMUA akun untuk mengisi pilihan akun kontrol**
        $data['akun'] = $this->model('Akun')->getAllAkun($this->tenantId());
        
        $this->view('templates/header', $data);
        $this->view('perusahaan/index', $data);
        $this->view('templates/footer');
    }

    /**
     * Memproses pembaruan data perusahaan, termasuk upload logo.
     */
    public function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASEURL . '/perusahaan');
            exit;
        }

        $logo_path = null;
        
        // Cek apakah ada file logo baru yang diunggah dan valid
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['logo'];
            
            // Validasi ekstensi dan tipe MIME untuk keamanan (Mencegah RCE)
            $allowedExtensions = ['jpg', 'jpeg', 'png'];
            $allowedMimeTypes = ['image/jpeg', 'image/png'];
            $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $fileMimeType = mime_content_type($file['tmp_name']);
            
            if (!in_array($fileExtension, $allowedExtensions) || !in_array($fileMimeType, $allowedMimeTypes)) {
                Flash::setFlash('Gagal mengunggah logo. Format file harus JPG atau PNG.', 'danger');
                header('Location: ' . BASEURL . '/perusahaan');
                exit;
            }
            
            if ($file['size'] > 2 * 1024 * 1024) { // 2MB
                Flash::setFlash('Gagal mengunggah logo. Ukuran file maksimal 2MB.', 'danger');
                header('Location: ' . BASEURL . '/perusahaan');
                exit;
            }

            $target_dir = "img/logos/"; // Pastikan folder public/img/logos ada
            
            // Buat nama file yang unik untuk menghindari penimpaan file
            $target_file = $target_dir . uniqid() . '_' . basename($file["name"]);

            // Pastikan direktori tujuan ada, jika tidak, buat
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            // Pindahkan file yang diunggah ke direktori tujuan
            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                $logo_path = $target_file;
            } else {
                Flash::setFlash('Gagal mengunggah file logo.', 'danger');
                header('Location: ' . BASEURL . '/perusahaan');
                exit;
            }
        }

        $oldPerusahaan = $this->model('Perusahaan')->getPerusahaan($this->tenantId());
        // Panggil model untuk memperbarui data di database
        if ($this->model('Perusahaan')->updatePerusahaan($_POST, $logo_path, $this->tenantId()) > 0) {
            Logger::log('UPDATE_SETTINGS', 'Pengaturan Perusahaan', 'Memperbarui profil & parameter akuntansi perusahaan.', [
                'record_id' => $oldPerusahaan['id'] ?? $this->tenantId(),
                'old_values' => $oldPerusahaan,
                'new_values' => array_merge($_POST, $logo_path ? ['path_logo' => $logo_path] : [])
            ]);
            Flash::setFlash('Data perusahaan berhasil diperbarui.', 'success');
        } else {
            // Jika tidak ada baris yang terpengaruh, berarti tidak ada perubahan data
            Flash::setFlash('Tidak ada perubahan data yang disimpan.', 'info');
        }
        header('Location: ' . BASEURL . '/perusahaan');
        exit;
    }
}

