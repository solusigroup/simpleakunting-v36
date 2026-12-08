<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Audit extends Controller {
    public function __construct() {
        parent::__construct();

        if (!Auth::canAccessAuditTrail()) {
            Flash::setFlash('Akses Ditolak', 'Fitur Audit Trail hanya dapat diakses oleh pengguna dengan role Admin atau Superadmin.', 'danger');
            header('Location: ' . BASEURL . '/dashboard');
            exit;
        }
    }

    /**
     * Menentukan cakupan tenant untuk audit trail:
     * - Admin: wajib terkunci ke tenant_id miliknya
     * - Superadmin pada tenant context / impersonate: terkunci ke tenant aktif
     * - Superadmin pada Central (tenant_id === null): akses global seluruh sistem + semua tenant
     */
    private function resolveScope() {
        $isSuperadmin = Auth::isSuperadmin();
        $currentTenantId = $this->tenantId();

        if (!$isSuperadmin) {
            return [
                'is_superadmin'    => false,
                'is_global'        => false,
                'locked_tenant_id' => $currentTenantId !== null ? (int)$currentTenantId : -1,
            ];
        }

        if ($currentTenantId !== null) {
            return [
                'is_superadmin'    => true,
                'is_global'        => false,
                'locked_tenant_id' => (int)$currentTenantId,
            ];
        }

        return [
            'is_superadmin'    => true,
            'is_global'        => true,
            'locked_tenant_id' => null,
        ];
    }

    private function collectFilters($scope) {
        return [
            'locked_tenant_id' => $scope['locked_tenant_id'],
            'tenant_filter'    => $scope['is_global'] ? trim($_GET['tenant_id'] ?? '') : '',
            'user_role'        => trim($_GET['user_role'] ?? ''),
            'user_id'          => trim($_GET['user_id'] ?? ''),
            'module'           => trim($_GET['module'] ?? ''),
            'action'           => trim($_GET['action'] ?? ''),
            'tanggal_mulai'    => trim($_GET['tanggal_mulai'] ?? ''),
            'tanggal_selesai'  => trim($_GET['tanggal_selesai'] ?? ''),
            'search'           => trim($_GET['search'] ?? ''),
        ];
    }

    public function index() {
        $scope = $this->resolveScope();
        $filters = $this->collectFilters($scope);

        $perPage = (int)($_GET['per_page'] ?? 25);
        if (!in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }
        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $auditModel = $this->model('Audit');
        $total = $auditModel->countLogs($filters);
        $totalPages = max(1, (int)ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $data['judul'] = $scope['is_global'] ? 'Audit Trail Global (Superadmin)' : 'Audit Trail Aktivitas';
        $data['scope'] = $scope;
        $data['filters'] = $filters;
        $data['logs'] = $auditModel->getLogs($filters, $perPage, $offset);
        $data['stats'] = $auditModel->getStats($filters);
        $data['filter_options'] = $auditModel->getFilterOptions($scope['locked_tenant_id']);
        $data['tenants'] = $scope['is_global'] ? $this->model('Tenants')->getAllTenants() : [];
        $data['pagination'] = [
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => $total,
            'total_pages' => $totalPages,
        ];

        $this->view('templates/header', $data);
        $this->view('audit/index', $data);
        $this->view('templates/footer');
    }

    public function detail($id) {
        header('Content-Type: application/json; charset=utf-8');
        $scope = $this->resolveScope();
        $log = $this->model('Audit')->getLogById($id, $scope['locked_tenant_id']);

        if (!$log) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Log aktivitas tidak ditemukan atau di luar cakupan akses Anda.']);
            exit;
        }

        $oldParsed = null;
        if (!empty($log['old_values'])) {
            $decodedOld = json_decode($log['old_values'], true);
            $oldParsed = (json_last_error() === JSON_ERROR_NONE) ? $decodedOld : $log['old_values'];
        }

        $newParsed = null;
        if (!empty($log['new_values'])) {
            $decodedNew = json_decode($log['new_values'], true);
            $newParsed = (json_last_error() === JSON_ERROR_NONE) ? $decodedNew : $log['new_values'];
        }

        $log['old_parsed'] = $oldParsed;
        $log['new_parsed'] = $newParsed;
        $log['formatted_time'] = date('d/m/Y H:i:s', strtotime($log['created_at']));

        echo json_encode(['success' => true, 'data' => $log], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function ekspor() {
        $scope = $this->resolveScope();
        $filters = $this->collectFilters($scope);
        $logs = $this->model('Audit')->getLogs($filters, 5000, 0);

        Logger::log(
            'EXPORT_AUDIT_LOG',
            'Audit Trail',
            'Mengekspor ' . count($logs) . ' baris log audit trail ke Excel.',
            ['new_values' => array_filter($filters, function($v) { return $v !== '' && $v !== null; })]
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Audit Trail');

        $sheet->setCellValue('A1', 'LAPORAN AUDIT TRAIL - SIMPLE AKUNTING v3.6');
        $sheet->mergeCells('A1:K1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->setCellValue('A2', 'Diekspor oleh: ' . (Auth::user()['name'] ?? '-') . ' (' . (Auth::user()['role'] ?? '-') . ') pada ' . date('d/m/Y H:i:s'));
        $sheet->mergeCells('A2:K2');

        $headers = [
            'A4' => 'ID',
            'B4' => 'Waktu',
            'C4' => 'Tenant',
            'D4' => 'User',
            'E4' => 'Role',
            'F4' => 'Impersonated By',
            'G4' => 'Modul',
            'H4' => 'Aksi',
            'I4' => 'Record ID',
            'J4' => 'Deskripsi',
            'K4' => 'IP Address',
        ];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }
        $sheet->getStyle('A4:K4')->getFont()->setBold(true);

        $rowNum = 5;
        foreach ($logs as $log) {
            $tenantLabel = !empty($log['tenant_name']) ? $log['tenant_name'] : ($log['tenant_id'] ? 'Tenant #' . $log['tenant_id'] : 'SYSTEM CENTRAL');
            $sheet->setCellValue('A' . $rowNum, $log['id']);
            $sheet->setCellValue('B' . $rowNum, date('d/m/Y H:i:s', strtotime($log['created_at'])));
            $sheet->setCellValue('C' . $rowNum, $tenantLabel);
            $sheet->setCellValue('D' . $rowNum, $log['user_name']);
            $sheet->setCellValue('E' . $rowNum, $log['user_role'] ?? '-');
            $sheet->setCellValue('F' . $rowNum, $log['impersonated_by'] ?? '-');
            $sheet->setCellValue('G' . $rowNum, $log['module']);
            $sheet->setCellValue('H' . $rowNum, $log['action']);
            $sheet->setCellValue('I' . $rowNum, $log['record_id'] ?? '-');
            $sheet->setCellValue('J' . $rowNum, $log['description']);
            $sheet->setCellValue('K' . $rowNum, $log['ip_address']);
            $rowNum++;
        }

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Audit_Trail_' . date('Y-m-d_His') . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function cetak() {
        $scope = $this->resolveScope();
        $filters = $this->collectFilters($scope);
        $data['judul'] = 'Cetak Audit Trail';
        $data['scope'] = $scope;
        $data['filters'] = $filters;
        $data['logs'] = $this->model('Audit')->getLogs($filters, 500, 0);
        $data['perusahaan'] = $scope['locked_tenant_id']
            ? $this->model('Perusahaan')->getPerusahaan($scope['locked_tenant_id'])
            : null;

        $this->view('audit/cetak', $data);
    }
}
