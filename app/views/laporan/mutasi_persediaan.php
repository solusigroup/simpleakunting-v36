<?php
$summary = $data['summary'] ?? [];
$rekap = $data['rekap'] ?? [];
$kartu = $data['kartu'] ?? [];
$allBarang = $data['all_barang'] ?? [];
$categories = $data['categories'] ?? [];
$mode = $data['mode'] ?? 'rekap';
$isKartu = ($mode === 'kartu');
$selectedBarang = $data['selected_barang'] ?? null;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Laporan Mutasi Persediaan</h3>
        <p class="text-muted small mb-0">Rekapitulasi stok awal, barang masuk, barang keluar, stok akhir, serta rincian kartu mutasi persediaan.</p>
    </div>
    <a href="<?php echo BASEURL; ?>/laporan" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Pusat Laporan
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <form id="laporan-form" action="<?php echo BASEURL; ?>/laporan/mutasiPersediaan" method="post">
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
                    <label for="id_barang" class="form-label small fw-bold">Barang</label>
                    <select name="id_barang" id="id_barang" class="form-select">
                        <option value="">-- Semua Barang --</option>
                        <?php foreach ($allBarang as $brg): ?>
                            <option value="<?php echo (int)$brg['id_barang']; ?>" <?php echo ((string)($data['id_barang'] ?? '') === (string)$brg['id_barang']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(($brg['kode_barang'] ?? '') . ' - ' . ($brg['nama_barang'] ?? '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="kategori" class="form-label small fw-bold">Kategori</label>
                    <select name="kategori" id="kategori" class="form-select">
                        <option value="">Semua</option>
                        <?php foreach ($categories as $kat): ?>
                            <option value="<?php echo htmlspecialchars($kat); ?>" <?php echo (($data['kategori'] ?? '') === $kat) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($kat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="jenis_mutasi" class="form-label small fw-bold">Filter Mutasi</label>
                    <select name="jenis_mutasi" id="jenis_mutasi" class="form-select">
                        <option value="">Semua Barang / Mutasi</option>
                        <option value="aktif" <?php echo (($data['jenis_mutasi'] ?? '') === 'aktif') ? 'selected' : ''; ?>>Hanya yang Bermutasi</option>
                        <option value="IN" <?php echo (($data['jenis_mutasi'] ?? '') === 'IN') ? 'selected' : ''; ?>>Mutasi Masuk (IN)</option>
                        <option value="OUT" <?php echo (($data['jenis_mutasi'] ?? '') === 'OUT') ? 'selected' : ''; ?>>Mutasi Keluar (OUT)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold d-block">Mode Tampilan</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="mode" id="mode_rekap" value="rekap" <?php echo !$isKartu ? 'checked' : ''; ?>>
                        <label class="btn btn-outline-primary" for="mode_rekap"><i class="bi bi-table me-1"></i> Rekap per Barang</label>

                        <input type="radio" class="btn-check" name="mode" id="mode_kartu" value="kartu" <?php echo $isKartu ? 'checked' : ''; ?>>
                        <label class="btn btn-outline-primary" for="mode_kartu"><i class="bi bi-card-list me-1"></i> Kartu Mutasi</label>
                    </div>
                </div>
                <div class="col-md-8 d-flex flex-wrap gap-2 justify-content-end">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-search me-1"></i> Tampilkan
                    </button>
                    <button type="button" id="btn-cetak-estetik" class="btn btn-dark text-nowrap" title="Cetak Dokumen Estetik">
                        <i class="fas fa-print me-1"></i> Cetak
                    </button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Ekspor</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><button type="button" id="export-excel" class="dropdown-item"><i class="fas fa-file-excel text-success me-2"></i>ke Excel (2 Sheet)</button></li>
                            <li><button type="button" id="export-pdf" class="dropdown-item"><i class="fas fa-file-pdf text-danger me-2"></i>ke PDF (Dompdf)</button></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><button type="button" id="dropdown-cetak-estetik" class="dropdown-item"><i class="fas fa-print text-dark me-2"></i>Cetak Dokumen (Estetik)</button></li>
                        </ul>
                    </div>
                </div>
            </div>
            <input type="hidden" name="tanggal_mulai_export" id="tanggal_mulai_export">
            <input type="hidden" name="tanggal_selesai_export" id="tanggal_selesai_export">
            <input type="hidden" name="id_barang_export" id="id_barang_export">
            <input type="hidden" name="kategori_export" id="kategori_export">
            <input type="hidden" name="jenis_mutasi_export" id="jenis_mutasi_export">
            <input type="hidden" name="mode_export" id="mode_export">
        </form>
    </div>
</div>

<!-- Ringkasan KPI -->
<div class="row g-3 mt-2">
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Stok Awal Periode</div>
                <h4 class="fw-bold mb-1 mt-1"><?php echo number_format($summary['total_awal_qty'] ?? 0, 2, ',', '.'); ?> <small class="fs-6 text-muted fw-normal">Unit</small></h4>
                <div class="small text-muted">Nilai: Rp <?php echo number_format($summary['total_awal_nilai'] ?? 0, 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Total Barang Masuk</div>
                <h4 class="fw-bold mb-1 mt-1 text-success">+<?php echo number_format($summary['total_masuk_qty'] ?? 0, 2, ',', '.'); ?> <small class="fs-6 text-muted fw-normal">Unit</small></h4>
                <div class="small text-muted">Nilai: Rp <?php echo number_format($summary['total_masuk_nilai'] ?? 0, 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Total Barang Keluar</div>
                <h4 class="fw-bold mb-1 mt-1 text-danger">-<?php echo number_format($summary['total_keluar_qty'] ?? 0, 2, ',', '.'); ?> <small class="fs-6 text-muted fw-normal">Unit</small></h4>
                <div class="small text-muted">Nilai: Rp <?php echo number_format($summary['total_keluar_nilai'] ?? 0, 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Stok Akhir Periode</div>
                <h4 class="fw-bold mb-1 mt-1 text-primary"><?php echo number_format($summary['total_akhir_qty'] ?? 0, 2, ',', '.'); ?> <small class="fs-6 text-muted fw-normal">Unit</small></h4>
                <div class="small text-muted">Nilai: Rp <?php echo number_format($summary['total_akhir_nilai'] ?? 0, 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Detail -->
<div class="card shadow-sm border-0 mt-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0 fw-bold">
                <?php echo $isKartu ? 'Rincian Kartu Mutasi Persediaan' : 'Rekapitulasi Mutasi Persediaan per Barang'; ?>
                <?php if ($selectedBarang): ?>
                    <span class="text-primary">— <?php echo htmlspecialchars($selectedBarang['kode_barang'] . ' ' . $selectedBarang['nama_barang']); ?></span>
                <?php endif; ?>
            </h5>
            <small class="text-muted">Periode: <?php echo htmlspecialchars($data['periode_1'] ?? '-'); ?></small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?php echo BASEURL; ?>/laporan/persediaan" class="btn btn-outline-success btn-sm rounded-pill px-3">
                <i class="bi bi-boxes me-1"></i> Laporan Posisi Persediaan
            </a>
            <span class="badge bg-light text-dark border">
                <?php echo $isKartu ? (count($kartu) . ' Transaksi') : (count($rekap) . ' Item'); ?>
            </span>
        </div>
    </div>
    <div class="card-body">
        <?php if (!$isKartu): ?>
            <!-- MODE REKAPITULASI PER BARANG -->
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 45px;">No</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th class="text-end">Stok Awal</th>
                            <th class="text-end">Masuk (Beli)</th>
                            <th class="text-end">Masuk (Prod)</th>
                            <th class="text-end">Keluar (Jual)</th>
                            <th class="text-end">Keluar (Prod)</th>
                            <th class="text-end">Stok Akhir</th>
                            <th class="text-end">Nilai Akhir</th>
                            <th class="text-center">Kartu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rekap)): ?>
                            <tr>
                                <td colspan="11" class="text-center py-4 text-muted">
                                    Tidak ada data mutasi persediaan pada periode dan filter yang dipilih.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($rekap as $row): ?>
                            <tr>
                                <td class="text-center text-muted"><?php echo $no++; ?></td>
                                <td class="text-nowrap font-monospace fw-bold"><?php echo htmlspecialchars($row['kode_barang'] ?? '-'); ?></td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($row['nama_barang'] ?? '-'); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars(($row['kategori'] ?: '-') . ' • ' . ($row['satuan'] ?? '')); ?></small>
                                </td>
                                <td class="text-end font-monospace"><?php echo number_format($row['stok_awal_periode'], 2, ',', '.'); ?></td>
                                <td class="text-end font-monospace text-success"><?php echo ($row['masuk_beli'] > 0) ? '+' . number_format($row['masuk_beli'], 2, ',', '.') : '-'; ?></td>
                                <td class="text-end font-monospace text-success"><?php echo ($row['masuk_produksi'] > 0) ? '+' . number_format($row['masuk_produksi'], 2, ',', '.') : '-'; ?></td>
                                <td class="text-end font-monospace text-danger"><?php echo ($row['keluar_jual'] > 0) ? '-' . number_format($row['keluar_jual'], 2, ',', '.') : '-'; ?></td>
                                <td class="text-end font-monospace text-danger"><?php echo ($row['keluar_produksi'] > 0) ? '-' . number_format($row['keluar_produksi'], 2, ',', '.') : '-'; ?></td>
                                <td class="text-end font-monospace fw-bold"><?php echo number_format($row['stok_akhir_periode'], 2, ',', '.'); ?></td>
                                <td class="text-end font-monospace fw-bold"><?php echo number_format($row['nilai_akhir'], 0, ',', '.'); ?></td>
                                <td class="text-center">
                                    <a href="<?php echo BASEURL; ?>/laporan/mutasiPersediaan?id_barang=<?php echo (int)$row['id_barang']; ?>&mode=kartu&tanggal_mulai=<?php echo urlencode($data['tanggal_mulai'] ?? ''); ?>&tanggal_selesai=<?php echo urlencode($data['tanggal_selesai'] ?? ''); ?>" class="btn btn-sm btn-outline-primary rounded-pill px-2" title="Lihat Kartu Mutasi">
                                        <i class="bi bi-card-list"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($rekap)): ?>
                    <tfoot class="table-dark fw-bold">
                        <tr>
                            <th colspan="3" class="text-end">GRAND TOTAL</th>
                            <th class="text-end font-monospace"><?php echo number_format($summary['total_awal_qty'] ?? 0, 2, ',', '.'); ?></th>
                            <th colspan="2" class="text-end font-monospace">+<?php echo number_format($summary['total_masuk_qty'] ?? 0, 2, ',', '.'); ?></th>
                            <th colspan="2" class="text-end font-monospace">-<?php echo number_format($summary['total_keluar_qty'] ?? 0, 2, ',', '.'); ?></th>
                            <th class="text-end font-monospace"><?php echo number_format($summary['total_akhir_qty'] ?? 0, 2, ',', '.'); ?></th>
                            <th class="text-end font-monospace">Rp <?php echo number_format($summary['total_akhir_nilai'] ?? 0, 0, ',', '.'); ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        <?php else: ?>
            <!-- MODE KARTU MUTASI / RINCIAN TRANSAKSI -->
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 45px;">No</th>
                            <th>Tanggal</th>
                            <th>No. Dokumen</th>
                            <th>Sumber</th>
                            <th>Barang</th>
                            <th>Keterangan</th>
                            <th class="text-end">Masuk</th>
                            <th class="text-end">Keluar</th>
                            <th class="text-end">Saldo Setelah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($selectedBarang && $data['saldo_awal_selected'] !== null): ?>
                        <tr class="table-secondary fw-semibold">
                            <td colspan="6" class="text-end">Saldo Awal Periode (<?php echo htmlspecialchars($selectedBarang['kode_barang'] . ' - ' . $selectedBarang['nama_barang']); ?>)</td>
                            <td class="text-end font-monospace">-</td>
                            <td class="text-end font-monospace">-</td>
                            <td class="text-end font-monospace fw-bold"><?php echo number_format((float)$data['saldo_awal_selected'], 2, ',', '.'); ?> <?php echo htmlspecialchars($selectedBarang['satuan'] ?? ''); ?></td>
                        </tr>
                        <?php endif; ?>

                        <?php if (empty($kartu)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    Tidak ada transaksi mutasi persediaan pada periode dan filter yang dipilih.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($kartu as $mov):
                                $isIn = (($mov['tipe_mutasi'] ?? '') === 'IN');
                                $refType = $mov['ref_type'] ?? '';
                                $refId = (int)($mov['ref_id'] ?? 0);
                            ?>
                            <tr>
                                <td class="text-center text-muted"><?php echo $no++; ?></td>
                                <td class="text-nowrap"><?php echo date('d/m/Y', strtotime($mov['tanggal'])); ?></td>
                                <td class="text-nowrap font-monospace">
                                    <?php if ($refType === 'pembelian' || $refType === 'penjualan'): ?>
                                        <a href="<?php echo BASEURL; ?>/<?php echo $refType; ?>/lihat/<?php echo $refId; ?>" class="fw-bold text-decoration-none">
                                            <?php echo htmlspecialchars($mov['no_dokumen'] ?? '-'); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="fw-bold"><?php echo htmlspecialchars($mov['no_dokumen'] ?? '-'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo $isIn ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'; ?> rounded-pill px-2">
                                        <?php echo htmlspecialchars($mov['sumber'] ?? '-'); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($mov['nama_barang'] ?? '-'); ?></div>
                                    <small class="text-muted font-monospace"><?php echo htmlspecialchars($mov['kode_barang'] ?? '-'); ?></small>
                                </td>
                                <td class="small text-muted"><?php echo htmlspecialchars($mov['keterangan'] ?? '-'); ?></td>
                                <td class="text-end font-monospace text-success fw-semibold">
                                    <?php echo ((float)$mov['qty_masuk'] > 0) ? '+' . number_format((float)$mov['qty_masuk'], 2, ',', '.') : '-'; ?>
                                </td>
                                <td class="text-end font-monospace text-danger fw-semibold">
                                    <?php echo ((float)$mov['qty_keluar'] > 0) ? '-' . number_format((float)$mov['qty_keluar'], 2, ',', '.') : '-'; ?>
                                </td>
                                <td class="text-end font-monospace fw-bold">
                                    <?php echo number_format((float)$mov['saldo_setelah'], 2, ',', '.'); ?> <small class="text-muted fw-normal"><?php echo htmlspecialchars($mov['satuan'] ?? ''); ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if ($selectedBarang && $data['saldo_akhir_selected'] !== null): ?>
                        <tr class="table-dark fw-bold">
                            <td colspan="6" class="text-end">SALDO AKHIR PERIODE</td>
                            <td class="text-end font-monospace">+<?php echo number_format($summary['total_masuk_qty'] ?? 0, 2, ',', '.'); ?></td>
                            <td class="text-end font-monospace">-<?php echo number_format($summary['total_keluar_qty'] ?? 0, 2, ',', '.'); ?></td>
                            <td class="text-end font-monospace"><?php echo number_format((float)$data['saldo_akhir_selected'], 2, ',', '.'); ?> <?php echo htmlspecialchars($selectedBarang['satuan'] ?? ''); ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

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

        document.querySelectorAll('input[name="mode"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                form.action = "<?php echo BASEURL; ?>/laporan/mutasiPersediaan";
                form.target = "_self";
                form.submit();
            });
        });

        function prepareExportData() {
            document.getElementById('tanggal_mulai_export').value = document.getElementById('tanggal_mulai').value;
            document.getElementById('tanggal_selesai_export').value = document.getElementById('tanggal_selesai').value;
            document.getElementById('id_barang_export').value = document.getElementById('id_barang').value;
            document.getElementById('kategori_export').value = document.getElementById('kategori').value;
            document.getElementById('jenis_mutasi_export').value = document.getElementById('jenis_mutasi').value;
            const checkedMode = document.querySelector('input[name="mode"]:checked');
            document.getElementById('mode_export').value = checkedMode ? checkedMode.value : 'rekap';
        }

        if (exportExcelBtn) {
            exportExcelBtn.addEventListener('click', function() {
                prepareExportData();
                form.action = "<?php echo BASEURL; ?>/laporan/eksporMutasiPersediaan";
                form.target = "_self";
                form.submit();
                form.action = "<?php echo BASEURL; ?>/laporan/mutasiPersediaan";
            });
        }

        if (exportPdfBtn) {
            exportPdfBtn.addEventListener('click', function() {
                prepareExportData();
                form.action = "<?php echo BASEURL; ?>/laporan/eksporPdfMutasiPersediaan";
                form.target = "_blank";
                form.submit();
                form.action = "<?php echo BASEURL; ?>/laporan/mutasiPersediaan";
                form.target = "_self";
            });
        }

        function triggerCetakEstetik() {
            prepareExportData();
            form.action = "<?php echo BASEURL; ?>/laporan/cetakMutasiPersediaan";
            form.target = "_blank";
            form.submit();
            form.action = "<?php echo BASEURL; ?>/laporan/mutasiPersediaan";
            form.target = "_self";
        }

        if (cetakEstetikBtn) cetakEstetikBtn.addEventListener('click', triggerCetakEstetik);
        if (dropdownCetakBtn) dropdownCetakBtn.addEventListener('click', triggerCetakEstetik);
    });
</script>
