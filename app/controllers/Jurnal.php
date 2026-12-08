<?php

class Jurnal extends Controller {
    use PeriodLockTrait;

    public function __construct()
    {
        parent::__construct();

        // RBAC: Hanya Superadmin, Admin, atau pengguna dengan izin fin_jurnal yang diizinkan mengakses modul Jurnal
        if (!Auth::isAdmin() && !Auth::hasRole('Superadmin') && !Auth::hasPermission('fin_jurnal')) {
            Flash::setFlash('Akses Ditolak: Anda tidak memiliki hak akses untuk modul Jurnal.', 'danger');
            header('Location: ' . BASEURL . '/dashboard');
            exit;
        }
    }

    public function index()
    {
        $data['judul'] = 'Riwayat Jurnal';
        $id_unit = $_GET['id_unit'] ?? null;
        $data['jurnal'] = $this->model('Jurnal')->getAllJurnal($this->tenantId(), $id_unit);
        $data['units'] = $this->model('Unit')->getAllUnits($this->tenantId());
        $data['selected_unit'] = $id_unit;
        
        $this->view('templates/header', $data);
        $this->view('jurnal/index', $data);
        $this->view('templates/footer');
    }

    public function detail($id)
    {
        $data['judul'] = 'Detail Entri Jurnal';
        $data['jurnal'] = $this->model('Jurnal')->getJurnalWithDetailsById($id, $this->tenantId());
        
        if ($data['jurnal'] === null) {
            Flash::setFlash('Gagal! Entri jurnal tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/jurnal');
            exit;
        }

        $this->view('templates/header', $data);
        $this->view('jurnal/detail', $data);
        $this->view('templates/footer');
    }

    public function cetak($id)
    {
        $data['jurnal'] = $this->model('Jurnal')->getJurnalWithDetailsById($id, $this->tenantId());
        if ($data['jurnal'] === null) {
            Flash::setFlash('Gagal! Entri jurnal tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/jurnal');
            exit;
        }
        $data['perusahaan'] = $this->model('Perusahaan')->getPerusahaan($this->tenantId());
        $this->view('jurnal/cetak', $data);
    }



    public function tambah()
    {
        $data['judul'] = 'Tambah Entri Jurnal';
        $data['akun'] = $this->model('Akun')->getAllAkun($this->tenantId());
        $data['programs'] = $this->model('Program')->getAllPrograms($this->tenantId());
        $data['units'] = $this->model('Unit')->getAllUnits($this->tenantId());
        $data['no_transaksi'] = $this->model('Jurnal')->generateNoTransaksi($this->tenantId());

        $this->view('templates/header', $data);
        $this->view('jurnal/tambah', $data);
        $this->view('templates/footer');
    }

    public function simpan()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASEURL . '/jurnal/tambah');
            exit;
        }

        $this->checkPeriodLock($_POST['tanggal'], BASEURL . '/jurnal/tambah');

        $totalDebit = isset($_POST['details']['debit']) ? array_sum($_POST['details']['debit']) : 0;
        $totalKredit = isset($_POST['details']['kredit']) ? array_sum($_POST['details']['kredit']) : 0;

        if ($totalDebit !== $totalKredit || $totalDebit == 0) {
            Flash::setFlash('Gagal! Total Debit dan Kredit harus sama dan tidak boleh nol.', 'danger');
            header('Location: ' . BASEURL . '/jurnal/tambah');
            exit;
        }

        $formattedData = [
            'no_transaksi' => $_POST['no_transaksi'],
            'tanggal' => $_POST['tanggal'],
            'deskripsi' => $_POST['deskripsi'],
            'id_program' => !empty($_POST['id_program']) ? $_POST['id_program'] : null,
            'id_unit' => !empty($_POST['id_unit']) ? $_POST['id_unit'] : null,
            'details' => []
        ];

        if (isset($_POST['details']['kode_akun'])) {
            foreach ($_POST['details']['kode_akun'] as $index => $kode_akun) {
                $formattedData['details'][] = [
                    'kode_akun' => $kode_akun,
                    'debit' => $_POST['details']['debit'][$index] ?? 0,
                    'kredit' => $_POST['details']['kredit'][$index] ?? 0
                ];
            }
        }

        try {
            if ($this->model('Jurnal')->simpanJurnal($formattedData, $this->tenantId()) > 0) {
                Logger::log('CREATE_JOURNAL', 'Jurnal Umum', "Membuat entri jurnal '{$_POST['no_transaksi']}' ({$_POST['tanggal']}).", [
                    'record_id' => $_POST['no_transaksi'],
                    'new_values' => $formattedData
                ]);
                Flash::setFlash('Entri jurnal berhasil disimpan.', 'success');
                header('Location: ' . BASEURL . '/jurnal');
                exit;
            } else {
                Flash::setFlash('Gagal menyimpan entri jurnal.', 'danger');
                header('Location: ' . BASEURL . '/jurnal/tambah');
                exit;
            }
        } catch (\Throwable $e) {
            Flash::setFlash($e->getMessage(), 'danger');
            header('Location: ' . BASEURL . '/jurnal/tambah');
            exit;
        }
    }

    /**
     * Menampilkan form untuk mengedit jurnal dengan logika yang lebih cerdas.
     */
    public function edit($id)
    {
        $data['judul'] = 'Edit Entri Jurnal';
        $jurnal_model = $this->model('Jurnal');
        $data['jurnal'] = $jurnal_model->getJurnalWithDetailsById($id, $this->tenantId());
        $data['akun'] = $this->model('Akun')->getAllAkun($this->tenantId());
        $data['programs'] = $this->model('Program')->getAllPrograms($this->tenantId());
        $data['units'] = $this->model('Unit')->getAllUnits($this->tenantId());

        // PERBAIKAN: Cek apakah jurnal ditemukan SEBELUM melanjutkan
        if ($data['jurnal'] === null) {
            Flash::setFlash('Gagal! Entri jurnal dengan ID tersebut tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/jurnal');
            exit;
        }

        // Cek jika periode akuntansi sudah ditutup
        $this->checkPeriodLock($data['jurnal']['tanggal'], BASEURL . '/jurnal');

        // Cek jika jurnal terkunci (logika ini sekarang aman)
        if ($data['jurnal']['is_locked']) {
            Flash::setFlash('Gagal! Jurnal ini terkunci dan tidak dapat diubah.', 'warning');
            header('Location: ' . BASEURL . '/jurnal');
            exit;
        }

        $this->view('templates/header', $data);
        $this->view('jurnal/edit', $data);
        $this->view('templates/footer');
    }

    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASEURL . '/jurnal');
            exit;
        }

        $this->checkPeriodLock($_POST['tanggal'], BASEURL . '/jurnal/edit/' . ($_POST['id_jurnal'] ?? ''));

        $totalDebit = isset($_POST['details']['debit']) ? array_sum($_POST['details']['debit']) : 0;
        $totalKredit = isset($_POST['details']['kredit']) ? array_sum($_POST['details']['kredit']) : 0;

        if ($totalDebit !== $totalKredit || $totalDebit == 0) {
            Flash::setFlash('Gagal! Total Debit dan Kredit harus sama dan tidak boleh nol.', 'danger');
            header('Location: ' . BASEURL . '/jurnal/edit/' . $_POST['id_jurnal']);
            exit;
        }
        
        $formattedData = [
            'id_jurnal' => $_POST['id_jurnal'],
            'no_transaksi' => $_POST['no_transaksi'],
            'tanggal' => $_POST['tanggal'],
            'deskripsi' => $_POST['deskripsi'],
            'id_program' => !empty($_POST['id_program']) ? $_POST['id_program'] : null,
            'id_unit' => !empty($_POST['id_unit']) ? $_POST['id_unit'] : null,
            'details' => []
        ];
        
        if (isset($_POST['details']['kode_akun'])) {
            foreach ($_POST['details']['kode_akun'] as $index => $kode_akun) {
                $formattedData['details'][] = [
                    'kode_akun' => $kode_akun,
                    'debit' => $_POST['details']['debit'][$index] ?? 0,
                    'kredit' => $_POST['details']['kredit'][$index] ?? 0
                ];
            }
        }

        try {
            $oldJurnal = $this->model('Jurnal')->getJurnalWithDetailsById($_POST['id_jurnal'], $this->tenantId());
            $result = $this->model('Jurnal')->updateJurnal($formattedData, $this->tenantId());

            if ($result > 0) {
                Logger::log('UPDATE_JOURNAL', 'Jurnal Umum', "Memperbarui entri jurnal '{$_POST['no_transaksi']}' (ID: {$_POST['id_jurnal']}).", [
                    'record_id' => $_POST['id_jurnal'],
                    'old_values' => $oldJurnal,
                    'new_values' => $formattedData
                ]);
                Flash::setFlash('Entri jurnal berhasil diperbarui.', 'success');
            } elseif ($result < 0) {
                Flash::setFlash('Gagal! Jurnal ini terkunci dan tidak dapat diubah.', 'warning');
            } else {
                Flash::setFlash('Gagal memperbarui entri jurnal.', 'danger');
            }
        } catch (\Throwable $e) {
            Flash::setFlash($e->getMessage(), 'danger');
            header('Location: ' . BASEURL . '/jurnal/edit/' . $_POST['id_jurnal']);
            exit;
        }
        header('Location: ' . BASEURL . '/jurnal');
        exit;
    }

    public function hapus($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            Flash::setFlash('Metode tidak diizinkan. Penghapusan jurnal harus menggunakan metode HTTP POST.', 'danger');
            header('Location: ' . BASEURL . '/jurnal');
            exit;
        }

        $jurnal = $this->model('Jurnal')->getJurnalWithDetailsById($id, $this->tenantId());
        if ($jurnal) {
            $this->checkPeriodLock($jurnal['tanggal'], BASEURL . '/jurnal');
        }

        if ($this->model('Jurnal')->hapusJurnal($id, $this->tenantId()) > 0) {
            Logger::log('DELETE_JOURNAL', 'Jurnal Umum', "Menghapus entri jurnal '" . ($jurnal['no_transaksi'] ?? "ID #{$id}") . "'.", [
                'record_id' => $id,
                'old_values' => $jurnal
            ]);
            Flash::setFlash('Entri jurnal berhasil dihapus.', 'success');
        } else {
            Flash::setFlash('Gagal menghapus entri jurnal. Kemungkinan jurnal ini terkunci.', 'danger');
        }
        header('Location: ' . BASEURL . '/jurnal');
        exit;
    }

    public function isPeriodClosed($tanggal) {
        return $this->model('TutupBuku')->isPeriodClosed($tanggal, $this->tenantId());
    }
}

