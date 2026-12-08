<?php
$unitQuery = !empty($data['selected_unit']) ? '?id_unit=' . urlencode($data['selected_unit']) : '';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="mb-0">Data Pemasok</h3>
        <p class="text-muted small mb-0">Kelola data pemasok, unit usaha terkait, dan saldo hutang.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <form action="<?php echo BASEURL; ?>/pemasok" method="GET" class="d-flex gap-2">
            <select name="id_unit" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 210px;" aria-label="Filter Unit Usaha">
                <option value="">-- Semua Unit Usaha --</option>
                <option value="umum" <?php echo (($data['selected_unit'] ?? '') === 'umum') ? 'selected' : ''; ?>>-- Umum / Tanpa Unit --</option>
                <?php foreach ($data['units'] ?? [] as $u): ?>
                    <option value="<?php echo htmlspecialchars($u['id_unit'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo ((string)($data['selected_unit'] ?? '') === (string)$u['id_unit']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($u['nama_unit'], ENT_QUOTES, 'UTF-8'); ?><?php echo !empty($u['kode_unit']) ? ' (' . htmlspecialchars($u['kode_unit'], ENT_QUOTES, 'UTF-8') . ')' : ''; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <div class="btn-group">
            <a href="<?php echo BASEURL; ?>/pemasok/cetak<?php echo $unitQuery; ?>" target="_blank" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1"></i> Cetak
            </a>
            <a href="<?php echo BASEURL; ?>/pemasok/ekspor<?php echo $unitQuery; ?>" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
            </a>
            <?php if (Auth::isAdmin() || Auth::isManager()): // Tampilkan tombol hanya untuk Admin & Manajer ?>
                <a href="<?php echo BASEURL; ?>/pemasok/tambah" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Pemasok
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Nama</th>
                        <th>Unit Usaha</th>
                        <th>Telepon</th>
                        <th class="text-end">Saldo Awal Hutang</th>
                        <th class="text-end">Saldo Terkini Hutang</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $totalSaldoAwal = 0;
                        $totalSaldoTerkini = 0;
                    ?>
                    <?php if (empty($data['pemasok'])): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data pemasok.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data['pemasok'] as $pms): ?>
                        <?php
                            $totalSaldoAwal += (float)($pms['saldo_awal_hutang'] ?? 0);
                            $totalSaldoTerkini += (float)($pms['saldo_terkini_hutang'] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($pms['nama_pemasok'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                                <?php if (!empty($pms['email']) || !empty($pms['alamat'])): ?>
                                    <div class="text-muted small">
                                        <?php echo htmlspecialchars($pms['alamat'] ?: $pms['email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($pms['nama_unit'])): ?>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                        <i class="bi bi-diagram-3 me-1"></i><?php echo htmlspecialchars($pms['nama_unit'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">Umum</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo !empty($pms['telepon']) ? htmlspecialchars($pms['telepon'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">-</span>'; ?></td>
                            <td class="text-end"><?php echo number_format((float)($pms['saldo_awal_hutang'] ?? 0), 2, ',', '.'); ?></td>
                            <td class="text-end"><strong><?php echo number_format((float)($pms['saldo_terkini_hutang'] ?? 0), 2, ',', '.'); ?></strong></td>
                            <td>
                                <?php if (Auth::isAdmin() || Auth::isManager()): // Tampilkan tombol hanya untuk Admin & Manajer ?>
                                    <a href="<?php echo BASEURL; ?>/pemasok/edit/<?php echo htmlspecialchars($pms['id_pemasok'], ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <form action="<?php echo BASEURL; ?>/pemasok/hapus/<?php echo htmlspecialchars($pms['id_pemasok'], ENT_QUOTES, 'UTF-8'); ?>" method="post" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data pemasok ini?');">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($data['pemasok'])): ?>
                <tfoot class="table-light">
                    <tr class="fw-bold">
                        <td colspan="3" class="text-end">Total Hutang Pemasok</td>
                        <td class="text-end"><?php echo number_format($totalSaldoAwal, 2, ',', '.'); ?></td>
                        <td class="text-end"><?php echo number_format($totalSaldoTerkini, 2, ',', '.'); ?></td>
                        <td></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

