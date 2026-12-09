<?php
$companyPrint = get_perusahaan_print_info($data['perusahaan'] ?? null);
$isGlobal = !empty($data['scope']['is_global']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($data['judul']); ?> - <?php echo htmlspecialchars($isGlobal ? 'Sistem Pusat' : $companyPrint['nama']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 12px; color: #111827; }
        .print-header { border-bottom: 2px solid #111827; padding-bottom: 10px; margin-bottom: 16px; }
        @media print {
            .no-print { display: none !important; }
            @page { size: A4 landscape; margin: 12mm; }
        }
    </style>
</head>
<body class="p-4">
    <div class="no-print mb-3 d-flex justify-content-between align-items-center">
        <a href="<?php echo BASEURL; ?>/audit" class="btn btn-sm btn-outline-secondary">&larr; Kembali ke Audit Trail</a>
        <button onclick="window.print()" class="btn btn-sm btn-dark">Cetak / Simpan PDF</button>
    </div>

    <div class="print-header d-flex justify-content-between align-items-end">
        <div class="d-flex align-items-center gap-3">
            <?php if (!$isGlobal && $companyPrint['has_logo']): ?>
                <img src="<?php echo htmlspecialchars($companyPrint['logo_url']); ?>" alt="Logo Perusahaan" style="width: 52px; height: 52px; object-fit: contain;" onerror="this.onerror=null;this.src='<?php echo BASEURL; ?>/img/icon-512.png'">
            <?php endif; ?>
            <div>
                <h4 class="fw-bold mb-1">LAPORAN AUDIT TRAIL AKTIVITAS</h4>
                <div class="text-muted">
                    <?php if ($isGlobal): ?>
                        Cakupan: Global Seluruh Sistem &amp; Tenant (Superadmin)
                    <?php else: ?>
                        <strong><?php echo htmlspecialchars($companyPrint['nama']); ?></strong>
                        <?php if ($companyPrint['alamat'] !== '' && $companyPrint['alamat'] !== '-'): ?>
                            &bull; <?php echo htmlspecialchars($companyPrint['alamat']); ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="text-end small">
            <div>Dicetak oleh: <strong><?php echo htmlspecialchars(Auth::user()['name'] ?? '-'); ?></strong> (<?php echo htmlspecialchars(Auth::user()['role'] ?? '-'); ?>)</div>
            <div>Tanggal Cetak: <?php echo date('d/m/Y H:i:s'); ?></div>
        </div>
    </div>

    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>Waktu</th>
                <th>User</th>
                <th>Role</th>
                <?php if ($data['scope']['is_global']): ?><th>Tenant</th><?php endif; ?>
                <th>Modul</th>
                <th>Aksi</th>
                <th>Record ID</th>
                <th>Deskripsi</th>
                <th>IP Address</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data['logs'])): ?>
                <tr><td colspan="<?php echo $data['scope']['is_global'] ? 9 : 8; ?>" class="text-center py-3">Tidak ada data audit trail.</td></tr>
            <?php else: ?>
                <?php foreach ($data['logs'] as $log): ?>
                <tr>
                    <td class="text-nowrap"><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                    <td>
                        <?php echo htmlspecialchars($log['user_name'] ?? 'System'); ?>
                        <?php if (!empty($log['impersonated_by'])): ?>
                            <div class="text-muted" style="font-size: 10px;">via <?php echo htmlspecialchars($log['impersonated_by']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($log['user_role'] ?? '-'); ?></td>
                    <?php if ($data['scope']['is_global']): ?>
                        <td><?php echo htmlspecialchars($log['tenant_name'] ?? ($log['tenant_id'] ? 'Tenant #' . $log['tenant_id'] : 'SYSTEM CENTRAL')); ?></td>
                    <?php endif; ?>
                    <td><?php echo htmlspecialchars($log['module'] ?? '-'); ?></td>
                    <td><strong><?php echo htmlspecialchars($log['action'] ?? '-'); ?></strong></td>
                    <td><?php echo htmlspecialchars($log['record_id'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($log['description'] ?? '-'); ?></td>
                    <td class="text-nowrap"><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
