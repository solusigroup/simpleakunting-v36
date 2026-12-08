<?php

class Pelanggan extends Controller {
    private function sanitizeUnitInput($id_unit) {
        if (empty($id_unit)) {
            return null;
        }
        $unit = $this->model('Unit')->getUnitById((int)$id_unit, $this->tenantId());
        return $unit ? (int)$unit['id_unit'] : false;
    }

    public function index() {
        $id_unit = $_GET['id_unit'] ?? null;
        $data['judul'] = 'Data Pelanggan';
        $data['units'] = $this->model('Unit')->getAllUnits($this->tenantId());
        $data['selected_unit'] = $id_unit;
        $data['pelanggan'] = $this->model('Pelanggan')->getAllPelanggan($this->tenantId(), $id_unit);
        $this->view('templates/header', $data);
        $this->view('pelanggan/index', $data);
        $this->view('templates/footer');
    }

    public function tambah() {
        $data['judul'] = 'Tambah Data Pelanggan';
        $data['units'] = $this->model('Unit')->getAllUnits($this->tenantId());
        $this->view('templates/header', $data);
        $this->view('pelanggan/tambah', $data);
        $this->view('templates/footer');
    }

    public function simpan() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASEURL . '/pelanggan');
            exit;
        }

        $unitId = $this->sanitizeUnitInput($_POST['id_unit'] ?? null);
        if ($unitId === false) {
            Flash::setFlash('Unit usaha yang dipilih tidak valid.', 'danger');
            header('Location: ' . BASEURL . '/pelanggan/tambah');
            exit;
        }
        $_POST['id_unit'] = $unitId;

        if ($this->model('Pelanggan')->tambahDataPelanggan($_POST, $this->tenantId()) > 0) {
            Logger::log('CREATE_PELANGGAN', 'Pelanggan', "Menambahkan pelanggan '" . ($_POST['nama_pelanggan'] ?? '-') . "'.", [
                'new_values' => $_POST
            ]);
            Flash::setFlash('Data pelanggan berhasil ditambahkan.', 'success');
        } else {
            Flash::setFlash('Gagal menambahkan data pelanggan.', 'danger');
        }
        header('Location: ' . BASEURL . '/pelanggan');
        exit;
    }

    public function edit($id) {
        $data['judul'] = 'Edit Data Pelanggan';
        $data['pelanggan'] = $this->model('Pelanggan')->getPelangganById($id, $this->tenantId());
        if (!$data['pelanggan']) {
            Flash::setFlash('Data pelanggan tidak ditemukan.', 'danger');
            header('Location: ' . BASEURL . '/pelanggan');
            exit;
        }
        $data['units'] = $this->model('Unit')->getAllUnits($this->tenantId());
        $this->view('templates/header', $data);
        $this->view('pelanggan/edit', $data);
        $this->view('templates/footer');
    }

    public function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASEURL . '/pelanggan');
            exit;
        }

        $unitId = $this->sanitizeUnitInput($_POST['id_unit'] ?? null);
        if ($unitId === false) {
            Flash::setFlash('Unit usaha yang dipilih tidak valid.', 'danger');
            header('Location: ' . BASEURL . '/pelanggan/edit/' . ($_POST['id_pelanggan'] ?? ''));
            exit;
        }
        $_POST['id_unit'] = $unitId;

        $oldPelanggan = !empty($_POST['id_pelanggan']) ? $this->model('Pelanggan')->getPelangganById($_POST['id_pelanggan'], $this->tenantId()) : null;
        $affected = $this->model('Pelanggan')->ubahDataPelanggan($_POST, $this->tenantId());
        if ($affected > 0) {
            Logger::log('UPDATE_PELANGGAN', 'Pelanggan', "Memperbarui data pelanggan '" . ($_POST['nama_pelanggan'] ?? '-') . "'.", [
                'record_id' => $_POST['id_pelanggan'] ?? null,
                'old_values' => $oldPelanggan,
                'new_values' => $_POST
            ]);
            Flash::setFlash('Data pelanggan berhasil diubah.', 'success');
        } elseif ($this->model('Pelanggan')->getPelangganById($_POST['id_pelanggan'] ?? 0, $this->tenantId())) {
            Flash::setFlash('Tidak ada perubahan pada data pelanggan.', 'info');
        } else {
            Flash::setFlash('Gagal mengubah data pelanggan.', 'danger');
        }
        header('Location: ' . BASEURL . '/pelanggan');
        exit;
    }

    public function hapus($id) {
        // STANDARISASI: Hanya Admin atau Manager yang boleh menghapus
        if (!Auth::isAdmin() && !Auth::isManager()) {
            Flash::setFlash('Anda tidak memiliki hak akses untuk tindakan ini.', 'danger');
            header('Location: ' . BASEURL . '/pelanggan');
            exit;
        }
        
        $oldPelanggan = $this->model('Pelanggan')->getPelangganById($id, $this->tenantId());
        if ($this->model('Pelanggan')->hapusDataPelanggan($id, $this->tenantId()) > 0) {
            Logger::log('DELETE_PELANGGAN', 'Pelanggan', "Menghapus pelanggan '" . ($oldPelanggan['nama_pelanggan'] ?? "ID #{$id}") . "'.", [
                'record_id' => $id,
                'old_values' => $oldPelanggan
            ]);
            Flash::setFlash('Data pelanggan berhasil dihapus.', 'success');
        } else {
            Flash::setFlash('Gagal menghapus data pelanggan.', 'danger');
        }
        header('Location: ' . BASEURL . '/pelanggan');
        exit;
    }

    public function cetak() {
        $id_unit = $_GET['id_unit'] ?? null;
        $tenantId = $this->tenantId();
        $meta = $this->preparePrintMetadata($tenantId);

        $data = array_merge($meta, [
            'judul'         => 'Daftar Data Pelanggan',
            'selected_unit' => $id_unit,
            'unit_label'    => $this->resolveUnitFilterLabel($id_unit, $tenantId),
            'pelanggan'     => $this->model('Pelanggan')->getAllPelanggan($tenantId, $id_unit),
        ]);

        $this->view('pelanggan/cetak', $data);
    }

    public function ekspor() {
        $id_unit = $_GET['id_unit'] ?? null;
        $tenantId = $this->tenantId();
        $pelanggan = $this->model('Pelanggan')->getAllPelanggan($tenantId, $id_unit);
        $perusahaan = $this->model('Perusahaan')->getPerusahaan($tenantId);
        $unitLabel = $this->resolveUnitFilterLabel($id_unit, $tenantId);

        Logger::log('EXPORT_PELANGGAN', 'Pelanggan', 'Mengekspor ' . count($pelanggan) . ' data pelanggan ke Excel.', [
            'new_values' => ['id_unit' => $id_unit, 'unit_label' => $unitLabel, 'jumlah' => count($pelanggan)]
        ]);

        $rows = [];
        $totalAwal = 0;
        $totalTerkini = 0;
        foreach ($pelanggan as $idx => $plg) {
            $awal = (float)($plg['saldo_awal_piutang'] ?? 0);
            $terkini = (float)($plg['saldo_terkini_piutang'] ?? 0);
            $totalAwal += $awal;
            $totalTerkini += $terkini;
            $rows[] = [
                $idx + 1,
                $plg['nama_pelanggan'] ?? '',
                !empty($plg['nama_unit']) ? $plg['nama_unit'] : 'Umum',
                $plg['telepon'] ?? '',
                $plg['email'] ?? '',
                $plg['alamat'] ?? '',
                $awal,
                $terkini,
            ];
        }

        $this->exportToExcel(
            'Daftar_Pelanggan_' . date('Y-m-d') . '.xlsx',
            'Data Pelanggan',
            'DAFTAR DATA PELANGGAN - ' . strtoupper($perusahaan['nama_perusahaan'] ?? 'SIMPLE AKUNTING'),
            'Filter Unit Usaha: ' . $unitLabel . ' | Diekspor: ' . date('d/m/Y H:i:s'),
            ['No', 'Nama Pelanggan', 'Unit Usaha', 'Telepon', 'Email', 'Alamat', 'Saldo Awal Piutang', 'Saldo Terkini Piutang'],
            $rows,
            ['G', 'H'],
            ['label' => 'TOTAL PIUTANG PELANGGAN', 'label_colspan' => 6, 'values' => ['G' => $totalAwal, 'H' => $totalTerkini]]
        );
    }
}

