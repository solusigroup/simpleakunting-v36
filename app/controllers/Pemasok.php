<?php

class Pemasok extends Controller {
    private function sanitizeUnitInput($id_unit) {
        if (empty($id_unit)) {
            return null;
        }
        $unit = $this->model('Unit')->getUnitById((int)$id_unit, $this->tenantId());
        return $unit ? (int)$unit['id_unit'] : false;
    }

    public function index() {
        $id_unit = $_GET['id_unit'] ?? null;
        $data['judul'] = 'Data Pemasok';
        $data['units'] = $this->model('Unit')->getAllUnits($this->tenantId());
        $data['selected_unit'] = $id_unit;
        $data['pemasok'] = $this->model('Pemasok')->getAllPemasok($this->tenantId(), $id_unit);
        $this->view('templates/header', $data);
        $this->view('pemasok/index', $data);
        $this->view('templates/footer');
    }

    public function tambah() {
        $data['judul'] = 'Tambah Data Pemasok';
        $data['units'] = $this->model('Unit')->getAllUnits($this->tenantId());
        $this->view('templates/header', $data);
        $this->view('pemasok/tambah', $data);
        $this->view('templates/footer');
    }

    public function simpan() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASEURL . '/pemasok');
            exit;
        }

        $unitId = $this->sanitizeUnitInput($_POST['id_unit'] ?? null);
        if ($unitId === false) {
            Flash::setFlash('Unit usaha yang dipilih tidak valid.', 'danger');
            header('Location: ' . BASEURL . '/pemasok/tambah');
            exit;
        }
        $_POST['id_unit'] = $unitId;

        if ($this->model('Pemasok')->tambahDataPemasok($_POST, $this->tenantId()) > 0) {
            Logger::log('CREATE_PEMASOK', 'Pemasok', "Menambahkan pemasok '" . ($_POST['nama_pemasok'] ?? '-') . "'.", [
                'new_values' => $_POST
            ]);
            Flash::setFlash('Data pemasok berhasil ditambahkan.', 'success');
        } else {
            Flash::setFlash('Gagal menambahkan data pemasok.', 'danger');
        }
        header('Location: ' . BASEURL . '/pemasok');
        exit;
    }

    public function edit($id) {
        $data['judul'] = 'Edit Data Pemasok';
        $data['pemasok'] = $this->model('Pemasok')->getPemasokById($id, $this->tenantId());
        if (!$data['pemasok']) {
            Flash::setFlash('Data pemasok tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/pemasok');
            exit;
        }
        $data['units'] = $this->model('Unit')->getAllUnits($this->tenantId());
        $this->view('templates/header', $data);
        $this->view('pemasok/edit', $data);
        $this->view('templates/footer');
    }

    public function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASEURL . '/pemasok');
            exit;
        }

        $unitId = $this->sanitizeUnitInput($_POST['id_unit'] ?? null);
        if ($unitId === false) {
            Flash::setFlash('Unit usaha yang dipilih tidak valid.', 'danger');
            header('Location: ' . BASEURL . '/pemasok/edit/' . ($_POST['id_pemasok'] ?? ''));
            exit;
        }
        $_POST['id_unit'] = $unitId;

        $oldPemasok = !empty($_POST['id_pemasok']) ? $this->model('Pemasok')->getPemasokById($_POST['id_pemasok'], $this->tenantId()) : null;
        $affected = $this->model('Pemasok')->ubahDataPemasok($_POST, $this->tenantId());
        if ($affected > 0) {
            Logger::log('UPDATE_PEMASOK', 'Pemasok', "Memperbarui data pemasok '" . ($_POST['nama_pemasok'] ?? '-') . "'.", [
                'record_id' => $_POST['id_pemasok'] ?? null,
                'old_values' => $oldPemasok,
                'new_values' => $_POST
            ]);
            Flash::setFlash('Data pemasok berhasil diubah.', 'success');
        } elseif ($this->model('Pemasok')->getPemasokById($_POST['id_pemasok'] ?? 0, $this->tenantId())) {
            Flash::setFlash('Tidak ada perubahan pada data pemasok.', 'info');
        } else {
            Flash::setFlash('Gagal mengubah data pemasok.', 'danger');
        }
        header('Location: ' . BASEURL . '/pemasok');
        exit;
    }

    public function hapus($id) {
        if (!Auth::isAdmin() && !Auth::isManager()) {
            Flash::setFlash('Anda tidak memiliki hak akses untuk tindakan ini.', 'danger');
            header('Location: ' . BASEURL . '/pemasok');
            exit;
        }
        
        $oldPemasok = $this->model('Pemasok')->getPemasokById($id, $this->tenantId());
        if ($this->model('Pemasok')->hapusDataPemasok($id, $this->tenantId()) > 0) {
            Logger::log('DELETE_PEMASOK', 'Pemasok', "Menghapus pemasok '" . ($oldPemasok['nama_pemasok'] ?? "ID #{$id}") . "'.", [
                'record_id' => $id,
                'old_values' => $oldPemasok
            ]);
            Flash::setFlash('Data pemasok berhasil dihapus.', 'success');
        } else {
            Flash::setFlash('Gagal menghapus data pemasok.', 'danger');
        }
        header('Location: ' . BASEURL . '/pemasok');
        exit;
    }

    public function cetak() {
        $id_unit = $_GET['id_unit'] ?? null;
        $tenantId = $this->tenantId();
        $meta = $this->preparePrintMetadata($tenantId);

        $data = array_merge($meta, [
            'judul'         => 'Daftar Data Pemasok',
            'selected_unit' => $id_unit,
            'unit_label'    => $this->resolveUnitFilterLabel($id_unit, $tenantId),
            'pemasok'       => $this->model('Pemasok')->getAllPemasok($tenantId, $id_unit),
        ]);

        $this->view('pemasok/cetak', $data);
    }

    public function ekspor() {
        $id_unit = $_GET['id_unit'] ?? null;
        $tenantId = $this->tenantId();
        $pemasok = $this->model('Pemasok')->getAllPemasok($tenantId, $id_unit);
        $perusahaan = $this->model('Perusahaan')->getPerusahaan($tenantId);
        $unitLabel = $this->resolveUnitFilterLabel($id_unit, $tenantId);

        Logger::log('EXPORT_PEMASOK', 'Pemasok', 'Mengekspor ' . count($pemasok) . ' data pemasok ke Excel.', [
            'new_values' => ['id_unit' => $id_unit, 'unit_label' => $unitLabel, 'jumlah' => count($pemasok)]
        ]);

        $rows = [];
        $totalAwal = 0;
        $totalTerkini = 0;
        foreach ($pemasok as $idx => $pms) {
            $awal = (float)($pms['saldo_awal_hutang'] ?? 0);
            $terkini = (float)($pms['saldo_terkini_hutang'] ?? 0);
            $totalAwal += $awal;
            $totalTerkini += $terkini;
            $rows[] = [
                $idx + 1,
                $pms['nama_pemasok'] ?? '',
                !empty($pms['nama_unit']) ? $pms['nama_unit'] : 'Umum',
                $pms['telepon'] ?? '',
                $pms['email'] ?? '',
                $pms['alamat'] ?? '',
                $awal,
                $terkini,
            ];
        }

        $this->exportToExcel(
            'Daftar_Pemasok_' . date('Y-m-d') . '.xlsx',
            'Data Pemasok',
            'DAFTAR DATA PEMASOK - ' . strtoupper($perusahaan['nama_perusahaan'] ?? 'SIMPLE AKUNTING'),
            'Filter Unit Usaha: ' . $unitLabel . ' | Diekspor: ' . date('d/m/Y H:i:s'),
            ['No', 'Nama Pemasok', 'Unit Usaha', 'Telepon', 'Email', 'Alamat', 'Saldo Awal Hutang', 'Saldo Terkini Hutang'],
            $rows,
            ['G', 'H'],
            ['label' => 'TOTAL HUTANG PEMASOK', 'label_colspan' => 6, 'values' => ['G' => $totalAwal, 'H' => $totalTerkini]]
        );
    }
}
