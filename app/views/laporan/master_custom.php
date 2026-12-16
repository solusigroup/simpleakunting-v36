<?php
$allColumns = $data['all_columns'] ?? [];
$selectedCols = $data['selected_cols'] ?? [];
$defaultCols = $data['default_cols'] ?? [];
$rows = $data['rows'] ?? [];
$totals = $data['totals'] ?? [];
$slug = $data['slug'] ?? 'aset';

$queryParams = [];
if (!empty($data['search'])) {
    $queryParams['q'] = $data['search'];
}
if (!empty($data['status_filter'])) {
    $queryParams['status'] = $data['status_filter'];
}
$queryParams['cols'] = $selectedCols;
$queryString = http_build_query($queryParams);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1"><?php echo htmlspecialchars($data['judul']); ?></h3>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($data['subtitle']); ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo BASEURL; ?>/laporan" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Pusat Laporan
        </a>
        <a href="<?php echo BASEURL; ?>/laporan/<?php echo $data['ekspor_method']; ?>?<?php echo $queryString; ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
        </a>
        <a href="<?php echo BASEURL; ?>/laporan/<?php echo $data['cetak_method']; ?>?<?php echo $queryString; ?>" target="_blank" class="btn btn-primary btn-sm">
            <i class="bi bi-printer me-1"></i> Cetak / PDF
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-sliders me-2 text-primary"></i>Filter &amp; Kustomisasi Kolom</h6>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-xs" id="btnSelectAllCols">Pilih Semua</button>
            <button type="button" class="btn btn-outline-secondary btn-xs" id="btnResetDefaultCols">Reset Default</button>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="<?php echo BASEURL; ?>/laporan/<?php echo $slug; ?>" id="customReportForm">
            <div class="row g-3 mb-3">
                <div class="col-md-5">
                    <label class="form-label small fw-bold">Pencarian</label>
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari data..." value="<?php echo htmlspecialchars($data['search'] ?? ''); ?>">
                </div>
                <?php if ($slug === 'aset'): ?>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Status Aset</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="Aktif" <?php echo ($data['status_filter'] ?? '') === 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="Non-Aktif" <?php echo ($data['status_filter'] ?? '') === 'Non-Aktif' ? 'selected' : ''; ?>>Non-Aktif</option>
                        <option value="Dihapuskan" <?php echo ($data['status_filter'] ?? '') === 'Dihapuskan' ? 'selected' : ''; ?>>Dihapuskan</option>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-funnel me-1"></i> Terapkan
                    </button>
                </div>
            </div>

            <div class="border-top pt-3">
                <label class="form-label small fw-bold d-block mb-2">Pilih Kolom yang Ditampilkan &amp; Dicetak:</label>
                <div class="d-flex flex-wrap gap-3">
                    <?php foreach ($allColumns as $colKey => $colDef): ?>
                        <?php $checked = in_array($colKey, $selectedCols, true) ? 'checked' : ''; ?>
                        <div class="form-check">
                            <input class="form-check-input col-checkbox" type="checkbox" name="cols[]" value="<?php echo htmlspecialchars($colKey); ?>" id="col_<?php echo htmlspecialchars($colKey); ?>" <?php echo $checked; ?>>
                            <label class="form-check-label small" for="col_<?php echo htmlspecialchars($colKey); ?>">
                                <?php echo htmlspecialchars($colDef['label']); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold small text-muted">Menampilkan <?php echo count($rows); ?> data (<?php echo count($selectedCols); ?> kolom aktif)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 50px;">No</th>
                        <?php foreach ($selectedCols as $colKey): ?>
                            <?php $colDef = $allColumns[$colKey]; ?>
                            <th class="<?php echo $colDef['type'] === 'currency' ? 'text-end' : ''; ?>">
                                <?php echo htmlspecialchars($colDef['label']); ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="<?php echo count($selectedCols) + 1; ?>" class="text-center py-4 text-muted">
                                Tidak ada data yang sesuai dengan filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($rows as $row): ?>
                            <tr>
                                <td class="text-center"><?php echo $no++; ?></td>
                                <?php foreach ($selectedCols as $colKey): ?>
                                    <?php
                                        $colDef = $allColumns[$colKey];
                                        $val = $row[$colKey] ?? '';
                                    ?>
                                    <?php if ($colDef['type'] === 'currency'): ?>
                                        <td class="text-end font-monospace">Rp <?php echo number_format((float)$val, 0, ',', '.'); ?></td>
                                    <?php elseif ($colDef['type'] === 'date'): ?>
                                        <td><?php echo !empty($val) ? date('d/m/Y', strtotime($val)) : '-'; ?></td>
                                    <?php elseif ($colDef['type'] === 'badge'): ?>
                                        <td>
                                            <?php
                                                $badgeClass = 'bg-secondary';
                                                if ($val === 'Aktif') $badgeClass = 'bg-success';
                                                elseif ($val === 'Non-Aktif') $badgeClass = 'bg-warning text-dark';
                                                elseif ($val === 'Dihapuskan') $badgeClass = 'bg-danger';
                                            ?>
                                            <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars((string)$val); ?></span>
                                        </td>
                                    <?php else: ?>
                                        <td><?php echo htmlspecialchars((string)($val !== '' ? $val : '-')); ?></td>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($rows) && !empty($totals)): ?>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td class="text-center">TOTAL</td>
                        <?php foreach ($selectedCols as $colKey): ?>
                            <?php if (isset($totals[$colKey])): ?>
                                <td class="text-end font-monospace">Rp <?php echo number_format($totals[$colKey], 0, ',', '.'); ?></td>
                            <?php else: ?>
                                <td></td>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkboxes = document.querySelectorAll('.col-checkbox');
    const defaultCols = <?php echo json_encode($defaultCols); ?>;

    document.getElementById('btnSelectAllCols').addEventListener('click', function () {
        checkboxes.forEach(cb => cb.checked = true);
    });

    document.getElementById('btnResetDefaultCols').addEventListener('click', function () {
        checkboxes.forEach(cb => {
            cb.checked = defaultCols.includes(cb.value);
        });
    });

    document.getElementById('customReportForm').addEventListener('submit', function (e) {
        const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
        if (!anyChecked) {
            e.preventDefault();
            alert('Pilih minimal satu kolom untuk ditampilkan.');
        }
    });
});
</script>
