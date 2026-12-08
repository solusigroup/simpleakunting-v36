<?php
$scope = $data['scope'];
$filters = $data['filters'];
$stats = $data['stats'];
$opts = $data['filter_options'];
$pagination = $data['pagination'];

$queryParams = array_filter([
    'search'          => $filters['search'],
    'tenant_id'       => $filters['tenant_filter'],
    'user_role'       => $filters['user_role'],
    'user_id'         => $filters['user_id'],
    'module'          => $filters['module'],
    'action'          => $filters['action'],
    'tanggal_mulai'   => $filters['tanggal_mulai'],
    'tanggal_selesai' => $filters['tanggal_selesai'],
    'per_page'        => $pagination['per_page'],
], function($v) { return $v !== '' && $v !== null; });

$exportQuery = http_build_query($queryParams);
$exportUrl = BASEURL . '/audit/ekspor' . ($exportQuery ? '?' . $exportQuery : '');
$printUrl  = BASEURL . '/audit/cetak' . ($exportQuery ? '?' . $exportQuery : '');
?>

<div class="container-fluid px-0">
    <!-- Header -->
    <div class="row mb-4 align-items-center g-3">
        <div class="col-lg-7">
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <h3 class="fw-bold mb-0">
                    <i class="bi bi-shield-check text-primary me-2"></i><?php echo htmlspecialchars($data['judul']); ?>
                </h3>
                <?php if ($scope['is_global']): ?>
                    <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">
                        <i class="bi bi-globe me-1"></i>Superadmin Global
                    </span>
                <?php else: ?>
                    <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                        <i class="bi bi-building me-1"></i><?php echo htmlspecialchars(Auth::user()['tenant_name'] ?? ('Tenant #' . $scope['locked_tenant_id'])); ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-muted small mb-0">
                Rekam jejak seluruh aktivitas pengguna, perubahan data (before/after), serta peristiwa keamanan untuk kebutuhan audit internal.
            </p>
        </div>
        <div class="col-lg-5 text-lg-end d-flex justify-content-lg-end gap-2 flex-wrap">
            <?php if ($scope['is_superadmin'] && !$scope['is_global']): ?>
                <a href="<?php echo BASEURL; ?>/tenants/central" class="btn btn-outline-secondary rounded-pill px-3">
                    <i class="bi bi-arrow-left-circle me-1"></i>Audit Global
                </a>
            <?php endif; ?>
            <a href="<?php echo htmlspecialchars($exportUrl); ?>" class="btn btn-success rounded-pill px-3 shadow-sm">
                <i class="bi bi-file-earmark-excel me-1"></i>Ekspor Excel
            </a>
            <a href="<?php echo htmlspecialchars($printUrl); ?>" target="_blank" class="btn btn-dark rounded-pill px-3 shadow-sm">
                <i class="bi bi-printer me-1"></i>Cetak Log
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Log (Filter)</div>
                        <div class="h4 fw-bold mb-0 mt-1"><?php echo number_format($stats['total_logs'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                        <i class="bi bi-journal-text fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Aktivitas Hari Ini</div>
                        <div class="h4 fw-bold mb-0 mt-1 text-success"><?php echo number_format($stats['today_logs'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                        <i class="bi bi-calendar-event fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Aksi Kritis / Hapus</div>
                        <div class="h4 fw-bold mb-0 mt-1 text-warning"><?php echo number_format($stats['critical_logs'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                        <i class="bi bi-exclamation-diamond fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Login Gagal</div>
                        <div class="h4 fw-bold mb-0 mt-1 text-danger"><?php echo number_format($stats['failed_logins'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="rounded-circle bg-danger-subtle text-danger d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                        <i class="bi bi-shield-exclamation fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Pengguna Aktif Unik</div>
                        <div class="h4 fw-bold mb-0 mt-1 text-info"><?php echo number_format($stats['unique_users'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                        <i class="bi bi-people fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Panel -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="<?php echo BASEURL; ?>/audit" class="row g-3 align-items-end">
                <div class="col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted mb-1">Pencarian</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-start-0" placeholder="User, deskripsi, IP, ID record..." value="<?php echo htmlspecialchars($filters['search']); ?>">
                    </div>
                </div>

                <?php if ($scope['is_global']): ?>
                <div class="col-md-4 col-lg-2">
                    <label class="form-label small fw-bold text-muted mb-1">Tenant / Cakupan</label>
                    <select name="tenant_id" class="form-select form-select-sm bg-light">
                        <option value="">Semua Tenant &amp; Central</option>
                        <option value="central" <?php echo ($filters['tenant_filter'] === 'central') ? 'selected' : ''; ?>>SYSTEM CENTRAL</option>
                        <?php foreach ($data['tenants'] as $t): ?>
                            <option value="<?php echo (int)$t['id']; ?>" <?php echo ($filters['tenant_filter'] === (string)$t['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($t['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small fw-bold text-muted mb-1">Role User</label>
                    <select name="user_role" class="form-select form-select-sm bg-light">
                        <option value="">Semua Role</option>
                        <?php foreach ($opts['roles'] as $r): ?>
                            <option value="<?php echo htmlspecialchars($r); ?>" <?php echo ($filters['user_role'] === $r) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($r); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small fw-bold text-muted mb-1">Pengguna</label>
                    <select name="user_id" class="form-select form-select-sm bg-light">
                        <option value="">Semua User</option>
                        <?php foreach ($opts['users'] as $u): ?>
                            <option value="<?php echo (int)$u['user_id']; ?>" <?php echo ($filters['user_id'] === (string)$u['user_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['user_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small fw-bold text-muted mb-1">Modul</label>
                    <select name="module" class="form-select form-select-sm bg-light">
                        <option value="">Semua Modul</option>
                        <?php foreach ($opts['modules'] as $m): ?>
                            <option value="<?php echo htmlspecialchars($m); ?>" <?php echo ($filters['module'] === $m) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($m); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small fw-bold text-muted mb-1">Aksi</label>
                    <select name="action" class="form-select form-select-sm bg-light">
                        <option value="">Semua Aksi</option>
                        <?php foreach ($opts['actions'] as $a): ?>
                            <option value="<?php echo htmlspecialchars($a); ?>" <?php echo ($filters['action'] === $a) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($a); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-bold text-muted mb-1">Dari Tanggal</label>
                    <input type="date" name="tanggal_mulai" class="form-control form-control-sm bg-light" value="<?php echo htmlspecialchars($filters['tanggal_mulai']); ?>">
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-bold text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" name="tanggal_selesai" class="form-control form-control-sm bg-light" value="<?php echo htmlspecialchars($filters['tanggal_selesai']); ?>">
                </div>

                <div class="col-6 col-md-2 col-lg-1">
                    <label class="form-label small fw-bold text-muted mb-1">Baris</label>
                    <select name="per_page" class="form-select form-select-sm bg-light">
                        <?php foreach ([25, 50, 100] as $pp): ?>
                            <option value="<?php echo $pp; ?>" <?php echo ($pagination['per_page'] === $pp) ? 'selected' : ''; ?>><?php echo $pp; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                        <i class="bi bi-funnel me-1"></i>Terapkan
                    </button>
                    <a href="<?php echo BASEURL; ?>/audit" class="btn btn-light btn-sm rounded-pill px-3 border">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Audit Table -->
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 py-3">Waktu</th>
                            <th class="py-3">Pengguna &amp; Role</th>
                            <?php if ($scope['is_global']): ?>
                            <th class="py-3">Tenant</th>
                            <?php endif; ?>
                            <th class="py-3">Modul / Record</th>
                            <th class="py-3">Aksi</th>
                            <th class="py-3">Deskripsi</th>
                            <th class="py-3">IP Address</th>
                            <th class="pe-4 py-3 text-end">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data['logs'])): ?>
                            <tr>
                                <td colspan="<?php echo $scope['is_global'] ? 8 : 7; ?>" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                    Belum ada catatan aktivitas yang sesuai dengan filter.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($data['logs'] as $log):
                                $action = $log['action'] ?? '';
                                $badgeClass = 'bg-primary-subtle text-primary border-primary-subtle';
                                if (strpos($action, 'DELETE') !== false || strpos($action, 'HAPUS') !== false || $action === 'LOGIN_FAILED') {
                                    $badgeClass = 'bg-danger-subtle text-danger border-danger-subtle';
                                } elseif (strpos($action, 'UPDATE') !== false || strpos($action, 'REOPEN') !== false || strpos($action, 'FIX') !== false) {
                                    $badgeClass = 'bg-warning-subtle text-warning border-warning-subtle';
                                } elseif (strpos($action, 'CREATE') !== false || strpos($action, 'TAMBAH') !== false || strpos($action, 'FINISH') !== false || strpos($action, 'APPROVE') !== false) {
                                    $badgeClass = 'bg-success-subtle text-success border-success-subtle';
                                } elseif (strpos($action, 'IMPERSONATE') !== false || strpos($action, 'SWITCH') !== false || strpos($action, 'CLOSE') !== false) {
                                    $badgeClass = 'bg-dark text-white border-dark';
                                } elseif ($action === 'LOGIN' || $action === 'LOGOUT' || strpos($action, 'EXPORT') !== false) {
                                    $badgeClass = 'bg-info-subtle text-info border-info-subtle';
                                }

                                $roleName = $log['user_role'] ?? '-';
                                $roleBadge = 'bg-secondary-subtle text-secondary';
                                if ($roleName === 'Superadmin') $roleBadge = 'bg-danger text-white';
                                elseif ($roleName === 'Admin') $roleBadge = 'bg-primary text-white';
                                elseif ($roleName === 'Manager') $roleBadge = 'bg-info-subtle text-info';
                                elseif ($roleName === 'Penyelia Wilayah') $roleBadge = 'bg-warning text-dark';

                                $hasDiff = !empty($log['old_values']) || !empty($log['new_values']);
                            ?>
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    <div class="fw-semibold small"><?php echo date('d/m/Y', strtotime($log['created_at'])); ?></div>
                                    <div class="text-muted" style="font-size: 0.78rem;"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                            <?php echo htmlspecialchars(strtoupper(substr($log['user_name'] ?? 'S', 0, 1))); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold small"><?php echo htmlspecialchars($log['user_name'] ?? 'System'); ?></div>
                                            <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                                <span class="badge rounded-pill <?php echo $roleBadge; ?>" style="font-size: 0.65rem;">
                                                    <?php echo htmlspecialchars($roleName); ?>
                                                </span>
                                                <?php if (!empty($log['impersonated_by'])): ?>
                                                    <span class="badge rounded-pill bg-warning text-dark" style="font-size: 0.65rem;" title="Dilakukan saat impersonate">
                                                        <i class="bi bi-eye-fill me-1"></i>via <?php echo htmlspecialchars($log['impersonated_by']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <?php if ($scope['is_global']): ?>
                                <td>
                                    <?php if (!empty($log['tenant_name'])): ?>
                                        <span class="badge bg-light text-dark border fw-medium">
                                            <?php echo htmlspecialchars($log['tenant_name']); ?>
                                        </span>
                                    <?php elseif (!empty($log['tenant_id'])): ?>
                                        <span class="badge bg-light text-muted border">Tenant #<?php echo (int)$log['tenant_id']; ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-dark-subtle text-dark border">SYSTEM CENTRAL</span>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                                <td>
                                    <div class="fw-semibold small"><?php echo htmlspecialchars($log['module'] ?? '-'); ?></div>
                                    <?php if (!empty($log['record_id'])): ?>
                                        <code class="small text-muted">#<?php echo htmlspecialchars($log['record_id']); ?></code>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge rounded-pill border px-2 py-1 <?php echo $badgeClass; ?>" style="font-size: 0.7rem;">
                                        <?php echo htmlspecialchars($action); ?>
                                    </span>
                                </td>
                                <td style="max-width: 320px;">
                                    <div class="small text-muted text-truncate" title="<?php echo htmlspecialchars($log['description'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($log['description'] ?? '-'); ?>
                                    </div>
                                    <?php if ($hasDiff): ?>
                                        <span class="badge bg-light text-primary border border-primary-subtle mt-1" style="font-size: 0.65rem;">
                                            <i class="bi bi-code-square me-1"></i>Snapshot Data
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted text-nowrap">
                                    <div><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></div>
                                    <?php if (!empty($log['request_method'])): ?>
                                        <span class="text-muted opacity-75" style="font-size: 0.7rem;"><?php echo htmlspecialchars($log['request_method']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 btn-audit-detail" data-id="<?php echo (int)$log['id']; ?>">
                                        <i class="bi bi-search me-1"></i>Detail
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total'] > 0): ?>
        <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <?php
            $startItem = (($pagination['page'] - 1) * $pagination['per_page']) + 1;
            $endItem = min($pagination['total'], $pagination['page'] * $pagination['per_page']);
            ?>
            <div class="small text-muted">
                Menampilkan <strong><?php echo $startItem; ?>–<?php echo $endItem; ?></strong> dari <strong><?php echo number_format($pagination['total'], 0, ',', '.'); ?></strong> log aktivitas
            </div>
            <?php if ($pagination['total_pages'] > 1): ?>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php
                    $buildPageUrl = function($p) use ($queryParams) {
                        $params = $queryParams;
                        $params['page'] = $p;
                        return BASEURL . '/audit?' . http_build_query($params);
                    };
                    $cur = $pagination['page'];
                    $tot = $pagination['total_pages'];
                    $startP = max(1, $cur - 2);
                    $endP = min($tot, $cur + 2);
                    ?>
                    <li class="page-item <?php echo ($cur <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo htmlspecialchars($buildPageUrl(max(1, $cur - 1))); ?>">&laquo;</a>
                    </li>
                    <?php if ($startP > 1): ?>
                        <li class="page-item"><a class="page-link" href="<?php echo htmlspecialchars($buildPageUrl(1)); ?>">1</a></li>
                        <?php if ($startP > 2): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                    <?php endif; ?>
                    <?php for ($i = $startP; $i <= $endP; $i++): ?>
                        <li class="page-item <?php echo ($i === $cur) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo htmlspecialchars($buildPageUrl($i)); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($endP < $tot): ?>
                        <?php if ($endP < $tot - 1): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                        <li class="page-item"><a class="page-link" href="<?php echo htmlspecialchars($buildPageUrl($tot)); ?>"><?php echo $tot; ?></a></li>
                    <?php endif; ?>
                    <li class="page-item <?php echo ($cur >= $tot) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo htmlspecialchars($buildPageUrl(min($tot, $cur + 1))); ?>">&raquo;</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Detail Audit -->
<div class="modal fade" id="auditDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-shield-check me-2"></i>Detail Jejak Audit #<span id="detail_id">-</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="auditDetailLoading" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">Memuat detail audit...</div>
                </div>
                <div id="auditDetailContent" class="d-none">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light h-100">
                                <div class="small text-muted fw-bold text-uppercase mb-2">Informasi Aktor</div>
                                <div class="mb-1"><strong>User:</strong> <span id="detail_user">-</span></div>
                                <div class="mb-1"><strong>Role:</strong> <span id="detail_role">-</span></div>
                                <div class="mb-1"><strong>Tenant:</strong> <span id="detail_tenant">-</span></div>
                                <div id="detail_impersonate_wrap" class="d-none"><strong>Impersonated By:</strong> <span id="detail_impersonate" class="badge bg-warning text-dark"></span></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light h-100">
                                <div class="small text-muted fw-bold text-uppercase mb-2">Konteks Teknis</div>
                                <div class="mb-1"><strong>Waktu:</strong> <span id="detail_time">-</span></div>
                                <div class="mb-1"><strong>Modul / Aksi:</strong> <span id="detail_module_action">-</span></div>
                                <div class="mb-1"><strong>Record ID:</strong> <code id="detail_record_id">-</code></div>
                                <div class="mb-1"><strong>IP &amp; Method:</strong> <span id="detail_ip_method">-</span></div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted fw-bold text-uppercase mb-1">Deskripsi Aktivitas</div>
                        <div class="p-3 rounded-3 border bg-white small" id="detail_description">-</div>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted fw-bold text-uppercase mb-1">Request URL &amp; User Agent</div>
                        <div class="p-2 rounded-3 bg-light small text-break">
                            <div><strong>URL:</strong> <code id="detail_url">-</code></div>
                            <div class="text-muted mt-1"><strong>Agent:</strong> <span id="detail_ua">-</span></div>
                        </div>
                    </div>

                    <div id="detail_diff_section" class="d-none">
                        <div class="small text-muted fw-bold text-uppercase mb-2">Perbandingan Data (Before / After)</div>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm table-bordered mb-0 small" id="detail_diff_table">
                                <thead class="bg-light">
                                    <tr>
                                        <th style="width: 24%;">Field</th>
                                        <th style="width: 38%;">Nilai Sebelum (Old)</th>
                                        <th style="width: 38%;">Nilai Sesudah (New)</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<style>
    .table thead th {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        border-bottom: 2px solid #eef0f3;
    }
    .diff-changed {
        background-color: rgba(245, 158, 11, 0.08);
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('auditDetailModal');
    const modal = new bootstrap.Modal(modalEl);
    const loadingEl = document.getElementById('auditDetailLoading');
    const contentEl = document.getElementById('auditDetailContent');

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatValue(val) {
        if (val === null || val === undefined) return '<span class="text-muted fst-italic">null</span>';
        if (typeof val === 'object') {
            return '<pre class="mb-0 small text-break" style="white-space: pre-wrap;">' + escapeHtml(JSON.stringify(val, null, 2)) + '</pre>';
        }
        return escapeHtml(val);
    }

    document.querySelectorAll('.btn-audit-detail').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            document.getElementById('detail_id').textContent = id;
            loadingEl.classList.remove('d-none');
            contentEl.classList.add('d-none');
            modal.show();

            fetch(window.BASEURL + '/audit/detail/' + encodeURIComponent(id))
                .then(res => res.json())
                .then(json => {
                    loadingEl.classList.add('d-none');
                    if (!json.success) {
                        contentEl.classList.remove('d-none');
                        document.getElementById('detail_description').textContent = json.message || 'Gagal memuat detail.';
                        return;
                    }
                    const d = json.data;
                    contentEl.classList.remove('d-none');

                    document.getElementById('detail_user').textContent = (d.user_name || 'System') + (d.user_id ? ' (ID #' + d.user_id + ')' : '');
                    document.getElementById('detail_role').textContent = d.user_role || '-';
                    document.getElementById('detail_tenant').textContent = d.tenant_name ? d.tenant_name : (d.tenant_id ? 'Tenant #' + d.tenant_id : 'SYSTEM CENTRAL');

                    const impWrap = document.getElementById('detail_impersonate_wrap');
                    if (d.impersonated_by) {
                        impWrap.classList.remove('d-none');
                        document.getElementById('detail_impersonate').textContent = d.impersonated_by;
                    } else {
                        impWrap.classList.add('d-none');
                    }

                    document.getElementById('detail_time').textContent = d.formatted_time || d.created_at;
                    document.getElementById('detail_module_action').textContent = (d.module || '-') + ' / ' + (d.action || '-');
                    document.getElementById('detail_record_id').textContent = d.record_id || '-';
                    document.getElementById('detail_ip_method').textContent = (d.ip_address || '-') + ' (' + (d.request_method || '-') + ')';
                    document.getElementById('detail_description').textContent = d.description || '-';
                    document.getElementById('detail_url').textContent = d.request_url || '-';
                    document.getElementById('detail_ua').textContent = d.user_agent || '-';

                    const diffSection = document.getElementById('detail_diff_section');
                    const diffTbody = document.querySelector('#detail_diff_table tbody');
                    diffTbody.innerHTML = '';

                    const oldObj = (d.old_parsed && typeof d.old_parsed === 'object' && !Array.isArray(d.old_parsed)) ? d.old_parsed : null;
                    const newObj = (d.new_parsed && typeof d.new_parsed === 'object' && !Array.isArray(d.new_parsed)) ? d.new_parsed : null;

                    if (oldObj || newObj) {
                        diffSection.classList.remove('d-none');
                        const keys = Array.from(new Set([
                            ...(oldObj ? Object.keys(oldObj) : []),
                            ...(newObj ? Object.keys(newObj) : [])
                        ]));
                        keys.forEach(k => {
                            const oVal = oldObj ? oldObj[k] : undefined;
                            const nVal = newObj ? newObj[k] : undefined;
                            const changed = JSON.stringify(oVal) !== JSON.stringify(nVal);
                            const tr = document.createElement('tr');
                            if (changed && oldObj && newObj) tr.classList.add('diff-changed');
                            tr.innerHTML = `
                                <td class="fw-semibold text-break">${escapeHtml(k)}</td>
                                <td class="text-break">${oVal === undefined ? '<span class="text-muted">-</span>' : formatValue(oVal)}</td>
                                <td class="text-break">${nVal === undefined ? '<span class="text-muted">-</span>' : formatValue(nVal)}</td>
                            `;
                            diffTbody.appendChild(tr);
                        });
                    } else if (d.old_values || d.new_values) {
                        diffSection.classList.remove('d-none');
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td class="fw-semibold">Payload</td>
                            <td class="text-break">${d.old_values ? formatValue(d.old_parsed ?? d.old_values) : '<span class="text-muted">-</span>'}</td>
                            <td class="text-break">${d.new_values ? formatValue(d.new_parsed ?? d.new_values) : '<span class="text-muted">-</span>'}</td>
                        `;
                        diffTbody.appendChild(tr);
                    } else {
                        diffSection.classList.add('d-none');
                    }
                })
                .catch(() => {
                    loadingEl.classList.add('d-none');
                    contentEl.classList.remove('d-none');
                    document.getElementById('detail_description').textContent = 'Terjadi kesalahan saat mengambil detail log.';
                });
        });
    });
});
</script>
