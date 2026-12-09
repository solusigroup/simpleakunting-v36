<?php
$isPenjualan = ($data['trade_type'] ?? 'penjualan') === 'penjualan';
$title = $isPenjualan ? 'Laporan Penjualan' : 'Laporan Pembelian';
$subtitle = $isPenjualan
    ? 'Rekapitulasi transaksi penjualan, rincian item, pajak, dan status pelunasan piutang.'
    : 'Rekapitulasi transaksi pembelian, rincian item, pajak, dan status pelunasan utang.';
$routeBase = $isPenjualan ? 'penjualan' : 'pembelian';
$actionReport = BASEURL . '/laporan/' . ($isPenjualan ? 'penjualan' : 'pembelian');
$actionExportExcel = BASEURL . '/laporan/' . ($isPenjualan ? 'eksporPenjualan' : 'eksporPembelian');
$actionExportPdf = BASEURL . '/laporan/' . ($isPenjualan ? 'eksporPdfPenjualan' : 'eksporPdfPembelian');
$actionCetak = BASEURL . '/laporan/' . ($isPenjualan ? 'cetakPenjualan' : 'cetakPembelian');

$partnerLabel = $isPenjualan ? 'Pelanggan' : 'Pemasok';
$partnerIdKey = $isPenjualan ? 'id_pelanggan' : 'id_pemasok';
$partnerNameKey = $isPenjualan ? 'nama_pelanggan' : 'nama_pemasok';
$invoiceKey = $isPenjualan ? 'no_faktur' : 'no_faktur_pembelian';
$rowIdKey = $isPenjualan ? 'id_penjualan' : 'id_pembelian';
$paidLabel = $isPenjualan ? 'Sudah Diterima' : 'Sudah Dibayar';
$dueLabel = $isPenjualan ? 'Sisa Piutang' : 'Sisa Utang';
$accentClass = $isPenjualan ? 'primary' : 'danger';

$summary = $data['summary'] ?? [];
$rows = $data['laporan'] ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="fw-bold mb-1"><?php echo $title; ?></h3>
        <p class="text-muted small mb-0"><?php echo $subtitle; ?></p>
    </div>
    <a href="<?php echo BASEURL; ?>/laporan" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Pusat Laporan
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <form id="laporan-form" action="<?php echo $actionReport; ?>" method="post">
            <?php echo csrf_field(); ?>
            <div class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label for="tanggal_mulai" class="form-label small fw-bold">Dari Tanggal</label>
                    <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control" value="<?php echo htmlspecialchars($data['tanggal_mulai'] ?? ''); ?>">
                </div>
                <div class="col-md-2">
                    <label for="tanggal_selesai" class="form-label small fw-bold">Sampai Tanggal</label>
                    <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control" value="<?php echo htmlspecialchars($data['tanggal_selesai'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <label for="partner_id" class="form-label small fw-bold"><?php echo $partnerLabel; ?></label>
                    <select name="partner_id" id="partner_id" class="form-select">
                        <option value="">-- Semua <?php echo $partnerLabel; ?> --</option>
                        <?php foreach (($data['partners'] ?? []) as $partner): ?>
                            <?php $pid = $partner[$partnerIdKey] ?? ''; ?>
                            <option value="<?php echo htmlspecialchars((string)$pid); ?>" <?php echo ((string)($data['partner_id'] ?? '') === (string)$pid) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($partner[$partnerNameKey] ?? '-'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="metode_pembayaran" class="form-label small fw-bold">Metode</label>
                    <select name="metode_pembayaran" id="metode_pembayaran" class="form-select">
                        <option value="">Semua</option>
                        <option value="Tunai" <?php echo (($data['metode_pembayaran'] ?? '') === 'Tunai') ? 'selected' : ''; ?>>Tunai</option>
                        <option value="Kredit" <?php echo (($data['metode_pembayaran'] ?? '') === 'Kredit') ? 'selected' : ''; ?>>Kredit</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="status_pembayaran" class="form-label small fw-bold">Status Pembayaran</label>
                    <select name="status_pembayaran" id="status_pembayaran" class="form-select">
                        <option value="">Semua</option>
                        <option value="Lunas" <?php echo (($data['status_pembayaran'] ?? '') === 'Lunas') ? 'selected' : ''; ?>>Lunas</option>
                        <option value="Belum Lunas" <?php echo (($data['status_pembayaran'] ?? '') === 'Belum Lunas') ? 'selected' : ''; ?>>Belum Lunas</option>
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2 justify-content-end">
                    <button type="submit" class="btn btn-<?php echo $accentClass; ?> px-4">
                        <i class="bi bi-search me-1"></i> Tampilkan
                    </button>
                    <button type="button" id="btn-cetak-estetik" class="btn btn-dark text-nowrap" title="Cetak Dokumen Estetik">
                        <i class="fas fa-print me-1"></i> Cetak
                    </button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Ekspor</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><button type="button" id="export-excel" class="dropdown-item"><i class="fas fa-file-excel text-success me-2"></i>ke Excel</button></li>
                            <li><button type="button" id="export-pdf" class="dropdown-item"><i class="fas fa-file-pdf text-danger me-2"></i>ke PDF (Dompdf)</button></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><button type="button" id="dropdown-cetak-estetik" class="dropdown-item"><i class="fas fa-print text-dark me-2"></i>Cetak Dokumen (Estetik)</button></li>
                        </ul>
                    </div>
                </div>
            </div>
            <input type="hidden" name="tanggal_mulai_export" id="tanggal_mulai_export">
            <input type="hidden" name="tanggal_selesai_export" id="tanggal_selesai_export">
            <input type="hidden" name="partner_id_export" id="partner_id_export">
            <input type="hidden" name="metode_pembayaran_export" id="metode_pembayaran_export">
            <input type="hidden" name="status_pembayaran_export" id="status_pembayaran_export">
        </form>
    </div>
</div>

<!-- Ringkasan KPI -->
<div class="row g-3 mt-2">
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Total Transaksi</div>
                <h4 class="fw-bold mb-1 mt-1"><?php echo number_format($summary['count'] ?? 0, 0, ',', '.'); ?> <small class="fs-6 text-muted fw-normal">Faktur</small></h4>
                <div class="small text-muted">Lunas: <?php echo (int)($summary['lunas_count'] ?? 0); ?> &bull; Belum: <?php echo (int)($summary['belum_lunas_count'] ?? 0); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Total <?php echo $isPenjualan ? 'Penjualan' : 'Pembelian'; ?></div>
                <h4 class="fw-bold mb-1 mt-1 text-<?php echo $accentClass; ?>">Rp <?php echo number_format($summary['total'] ?? 0, 0, ',', '.'); ?></h4>
                <div class="small text-muted">Pajak: Rp <?php echo number_format($summary['pajak'] ?? 0, 0, ',', '.'); ?> &bull; Diskon: Rp <?php echo number_format($summary['diskon'] ?? 0, 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase"><?php echo $paidLabel; ?></div>
                <h4 class="fw-bold mb-1 mt-1 text-success">Rp <?php echo number_format($summary['terbayar'] ?? 0, 0, ',', '.'); ?></h4>
                <div class="small text-muted">Akumulasi pembayaran masuk/keluar</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase"><?php echo $dueLabel; ?></div>
                <h4 class="fw-bold mb-1 mt-1 text-warning-emphasis">Rp <?php echo number_format($summary['sisa_tagihan'] ?? 0, 0, ',', '.'); ?></h4>
                <div class="small text-muted">Saldo tagihan berjalan periode ini</div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Detail -->
<div class="card shadow-sm border-0 mt-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0 fw-bold"><?php echo $title; ?></h5>
            <small class="text-muted">Periode: <?php echo htmlspecialchars($data['periode_1'] ?? '-'); ?></small>
        </div>
        <span class="badge bg-light text-dark border"><?php echo count($rows); ?> Transaksi</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 45px;">No</th>
                        <th>Tanggal</th>
                        <th>No. Faktur</th>
                        <th><?php echo $partnerLabel; ?></th>
                        <th>Rincian Item</th>
                        <th class="text-center">Metode</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Diskon</th>
                        <th class="text-end">Pajak</th>
                        <th class="text-end">Total</th>
                        <th class="text-end"><?php echo $dueLabel; ?></th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted">
                                Tidak ada data <?php echo strtolower($isPenjualan ? 'penjualan' : 'pembelian'); ?> pada periode dan filter yang dipilih.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($rows as $row): ?>
                        <tr>
                            <td class="text-center text-muted"><?php echo $no++; ?></td>
                            <td class="text-nowrap"><?php echo date('d/m/Y', strtotime($row['tanggal_faktur'])); ?></td>
                            <td class="text-nowrap">
                                <a href="<?php echo BASEURL; ?>/<?php echo $routeBase; ?>/lihat/<?php echo (int)$row[$rowIdKey]; ?>" class="fw-bold text-decoration-none">
                                    <?php echo htmlspecialchars($row[$invoiceKey] ?? '-'); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($row[$partnerNameKey] ?? '-'); ?></td>
                            <td class="small text-muted" style="max-width: 240px;">
                                <?php echo htmlspecialchars($row['item_summary'] ?? '-'); ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?php echo ($row['metode_pembayaran'] === 'Tunai') ? 'bg-info-subtle text-info-emphasis' : 'bg-secondary-subtle text-secondary-emphasis'; ?>">
                                    <?php echo htmlspecialchars($row['metode_pembayaran'] ?? '-'); ?>
                                </span>
                            </td>
                            <td class="text-end font-monospace"><?php echo number_format($row['subtotal_calc'] ?? 0, 0, ',', '.'); ?></td>
                            <td class="text-end font-monospace text-success"><?php echo ($row['diskon'] > 0) ? number_format($row['diskon'], 0, ',', '.') : '-'; ?></td>
                            <td class="text-end font-monospace text-danger"><?php echo ($row['pajak'] > 0) ? number_format($row['pajak'], 0, ',', '.') : '-'; ?></td>
                            <td class="text-end font-monospace fw-bold"><?php echo number_format($row['total'] ?? 0, 0, ',', '.'); ?></td>
                            <td class="text-end font-monospace"><?php echo ($row['sisa_tagihan'] > 0) ? number_format($row['sisa_tagihan'], 0, ',', '.') : '-'; ?></td>
                            <td class="text-center">
                                <?php if (($row['status_pembayaran'] ?? '') === 'Lunas'): ?>
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2">Lunas</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2">Belum Lunas</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($rows)): ?>
                <tfoot class="table-dark fw-bold">
                    <tr>
                        <th colspan="6" class="text-end">GRAND TOTAL</th>
                        <th class="text-end font-monospace"><?php echo number_format($summary['subtotal'] ?? 0, 0, ',', '.'); ?></th>
                        <th class="text-end font-monospace"><?php echo number_format($summary['diskon'] ?? 0, 0, ',', '.'); ?></th>
                        <th class="text-end font-monospace"><?php echo number_format($summary['pajak'] ?? 0, 0, ',', '.'); ?></th>
                        <th class="text-end font-monospace"><?php echo number_format($summary['total'] ?? 0, 0, ',', '.'); ?></th>
                        <th class="text-end font-monospace"><?php echo number_format($summary['sisa_tagihan'] ?? 0, 0, ',', '.'); ?></th>
                        <th></th>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>

        <div class="row mt-5" style="page-break-inside: avoid;">
            <div class="col-12 text-start mb-2 fw-semibold">
                <?php echo htmlspecialchars($data['kota_laporan'] ?? 'Mojokerto'); ?>, <?php echo tanggal_indo(date('Y-m-d')); ?>
            </div>
            <div class="col-6 text-center">
                <p><?php echo htmlspecialchars($data['penandatangan_1']['jabatan'] ?? ''); ?></p>
                <br><br><br><br>
                <p class="fw-bold mb-0"><u><?php echo htmlspecialchars($data['penandatangan_1']['nama_user'] ?? ''); ?></u></p>
            </div>
            <div class="col-6 text-center">
                <p><?php echo htmlspecialchars($data['penandatangan_2']['jabatan'] ?? ''); ?></p>
                <br><br><br><br>
                <p class="fw-bold mb-0"><u><?php echo htmlspecialchars($data['penandatangan_2']['nama_user'] ?? ''); ?></u></p>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('laporan-form');
        const exportExcelBtn = document.getElementById('export-excel');
        const exportPdfBtn = document.getElementById('export-pdf');
        const cetakEstetikBtn = document.getElementById('btn-cetak-estetik');
        const dropdownCetakBtn = document.getElementById('dropdown-cetak-estetik');

        function prepareExportData() {
            document.getElementById('tanggal_mulai_export').value = document.getElementById('tanggal_mulai').value;
            document.getElementById('tanggal_selesai_export').value = document.getElementById('tanggal_selesai').value;
            document.getElementById('partner_id_export').value = document.getElementById('partner_id').value;
            document.getElementById('metode_pembayaran_export').value = document.getElementById('metode_pembayaran').value;
            document.getElementById('status_pembayaran_export').value = document.getElementById('status_pembayaran').value;
        }

        if (exportExcelBtn) {
            exportExcelBtn.addEventListener('click', function() {
                prepareExportData();
                form.action = "<?php echo $actionExportExcel; ?>";
                form.target = "_self";
                form.submit();
                form.action = "<?php echo $actionReport; ?>";
            });
        }

        if (exportPdfBtn) {
            exportPdfBtn.addEventListener('click', function() {
                prepareExportData();
                form.action = "<?php echo $actionExportPdf; ?>";
                form.target = "_blank";
                form.submit();
                form.action = "<?php echo $actionReport; ?>";
                form.target = "_self";
            });
        }

        function triggerCetakEstetik() {
            prepareExportData();
            form.action = "<?php echo $actionCetak; ?>";
            form.target = "_blank";
            form.submit();
            form.action = "<?php echo $actionReport; ?>";
            form.target = "_self";
        }

        if (cetakEstetikBtn) cetakEstetikBtn.addEventListener('click', triggerCetakEstetik);
        if (dropdownCetakBtn) dropdownCetakBtn.addEventListener('click', triggerCetakEstetik);
    });
</script>
