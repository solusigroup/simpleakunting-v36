<?php
$summary = $data['summary'] ?? [];
$rows = $data['laporan'] ?? [];
$categories = $data['categories'] ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Laporan Persediaan</h3>
        <p class="text-muted small mb-0">Posisi stok barang, harga pokok/jual, dan valuasi nilai persediaan per tanggal.</p>
    </div>
    <a href="<?php echo BASEURL; ?>/laporan" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Pusat Laporan
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <form id="laporan-form" action="<?php echo BASEURL; ?>/laporan/persediaan" method="post">
            <?php echo csrf_field(); ?>
            <div class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label for="tanggal_selesai" class="form-label small fw-bold">Per Tanggal</label>
                    <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control" value="<?php echo htmlspecialchars($data['tanggal_selesai'] ?? date('Y-m-d')); ?>">
                </div>
                <div class="col-md-3">
                    <label for="kategori" class="form-label small fw-bold">Kategori</label>
                    <select name="kategori" id="kategori" class="form-select">
                        <option value="">-- Semua Kategori --</option>
                        <?php foreach ($categories as $kat): ?>
                            <option value="<?php echo htmlspecialchars($kat); ?>" <?php echo (($data['kategori'] ?? '') === $kat) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($kat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="status_stok" class="form-label small fw-bold">Status Stok</label>
                    <select name="status_stok" id="status_stok" class="form-select">
                        <option value="">Semua</option>
                        <option value="tersedia" <?php echo (($data['status_stok'] ?? '') === 'tersedia') ? 'selected' : ''; ?>>Tersedia (&gt; 0)</option>
                        <option value="menipis" <?php echo (($data['status_stok'] ?? '') === 'menipis') ? 'selected' : ''; ?>>Menipis (1 - 5)</option>
                        <option value="habis" <?php echo (($data['status_stok'] ?? '') === 'habis') ? 'selected' : ''; ?>>Habis / Kosong (&le; 0)</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="search" class="form-label small fw-bold">Cari Barang</label>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Kode barang, nama barang, atau barcode..." value="<?php echo htmlspecialchars($data['search'] ?? ''); ?>">
                </div>
                <div class="col-12 d-flex flex-wrap gap-2 justify-content-end">
                    <button type="submit" class="btn btn-success px-4">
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
            <input type="hidden" name="tanggal_selesai_export" id="tanggal_selesai_export">
            <input type="hidden" name="kategori_export" id="kategori_export">
            <input type="hidden" name="status_stok_export" id="status_stok_export">
            <input type="hidden" name="search_export" id="search_export">
        </form>
    </div>
</div>

<!-- Ringkasan KPI -->
<div class="row g-3 mt-2">
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Jumlah Item (SKU)</div>
                <h4 class="fw-bold mb-1 mt-1"><?php echo number_format($summary['count'] ?? 0, 0, ',', '.'); ?> <small class="fs-6 text-muted fw-normal">Item</small></h4>
                <div class="small text-muted">Menipis: <?php echo (int)($summary['stok_menipis_count'] ?? 0); ?> &bull; Habis: <?php echo (int)($summary['stok_habis_count'] ?? 0); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Total Kuantitas Stok</div>
                <h4 class="fw-bold mb-1 mt-1 text-primary"><?php echo number_format($summary['total_qty'] ?? 0, 2, ',', '.'); ?></h4>
                <div class="small text-muted">Akumulasi seluruh satuan barang</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Nilai Persediaan (HPP)</div>
                <h4 class="fw-bold mb-1 mt-1 text-success">Rp <?php echo number_format($summary['total_nilai_beli'] ?? 0, 0, ',', '.'); ?></h4>
                <div class="small text-muted">Valuasi berdasarkan harga beli</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-bold text-uppercase">Potensi Nilai Jual</div>
                <h4 class="fw-bold mb-1 mt-1 text-info-emphasis">Rp <?php echo number_format($summary['total_nilai_jual'] ?? 0, 0, ',', '.'); ?></h4>
                <div class="small text-muted">Est. margin: Rp <?php echo number_format($summary['total_potensi_laba'] ?? 0, 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Detail -->
<div class="card shadow-sm border-0 mt-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Daftar Posisi &amp; Valuasi Persediaan</h5>
            <small class="text-muted">Per Tanggal: <?php echo htmlspecialchars($data['periode_1'] ?? '-'); ?></small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?php echo BASEURL; ?>/laporan/mutasiPersediaan" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                <i class="bi bi-arrow-left-right me-1"></i> Lihat Mutasi Persediaan
            </a>
            <span class="badge bg-light text-dark border"><?php echo count($rows); ?> Item</span>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 45px;">No</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th class="text-end">Stok Awal</th>
                        <th class="text-end">Masuk</th>
                        <th class="text-end">Keluar</th>
                        <th class="text-end">Stok Akhir</th>
                        <th class="text-end">Harga Beli</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-end">Nilai Persediaan</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted">
                                Tidak ada data barang persediaan yang sesuai dengan filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($rows as $row):
                            $stok = (float)($row['stok_posisi'] ?? 0);
                            if ($stok <= 0) {
                                $badgeClass = 'bg-danger-subtle text-danger';
                                $statusLabel = 'Habis';
                            } elseif ($stok <= 5) {
                                $badgeClass = 'bg-warning-subtle text-warning-emphasis';
                                $statusLabel = 'Menipis';
                            } else {
                                $badgeClass = 'bg-success-subtle text-success';
                                $statusLabel = 'Tersedia';
                            }
                        ?>
                        <tr>
                            <td class="text-center text-muted"><?php echo $no++; ?></td>
                            <td class="text-nowrap font-monospace">
                                <a href="<?php echo BASEURL; ?>/laporan/mutasiPersediaan?id_barang=<?php echo (int)$row['id_barang']; ?>&mode=kartu&tanggal_selesai=<?php echo urlencode($data['tanggal_selesai'] ?? date('Y-m-d')); ?>" class="fw-bold text-decoration-none" title="Lihat Kartu Mutasi Barang">
                                    <?php echo htmlspecialchars($row['kode_barang'] ?? '-'); ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($row['nama_barang'] ?? '-'); ?></div>
                                <small class="text-muted">Satuan: <?php echo htmlspecialchars($row['satuan'] ?? '-'); ?></small>
                            </td>
                            <td><span class="badge bg-secondary-subtle text-secondary-emphasis"><?php echo htmlspecialchars($row['kategori'] ?? '-'); ?></span></td>
                            <td class="text-end font-monospace text-muted"><?php echo number_format((float)($row['stok_awal'] ?? 0), 2, ',', '.'); ?></td>
                            <td class="text-end font-monospace text-success"><?php echo ((float)($row['total_masuk_sd'] ?? 0) > 0) ? '+' . number_format((float)$row['total_masuk_sd'], 2, ',', '.') : '-'; ?></td>
                            <td class="text-end font-monospace text-danger"><?php echo ((float)($row['total_keluar_sd'] ?? 0) > 0) ? '-' . number_format((float)$row['total_keluar_sd'], 2, ',', '.') : '-'; ?></td>
                            <td class="text-end font-monospace fw-bold"><?php echo number_format($stok, 2, ',', '.'); ?></td>
                            <td class="text-end font-monospace"><?php echo number_format((float)($row['harga_beli'] ?? 0), 0, ',', '.'); ?></td>
                            <td class="text-end font-monospace"><?php echo number_format((float)($row['harga_jual'] ?? 0), 0, ',', '.'); ?></td>
                            <td class="text-end font-monospace fw-bold"><?php echo number_format((float)($row['nilai_persediaan'] ?? 0), 0, ',', '.'); ?></td>
                            <td class="text-center">
                                <span class="badge <?php echo $badgeClass; ?> rounded-pill px-2"><?php echo $statusLabel; ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($rows)): ?>
                <tfoot class="table-dark fw-bold">
                    <tr>
                        <th colspan="7" class="text-end">GRAND TOTAL</th>
                        <th class="text-end font-monospace"><?php echo number_format($summary['total_qty'] ?? 0, 2, ',', '.'); ?></th>
                        <th colspan="2"></th>
                        <th class="text-end font-monospace">Rp <?php echo number_format($summary['total_nilai_beli'] ?? 0, 0, ',', '.'); ?></th>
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
            document.getElementById('tanggal_selesai_export').value = document.getElementById('tanggal_selesai').value;
            document.getElementById('kategori_export').value = document.getElementById('kategori').value;
            document.getElementById('status_stok_export').value = document.getElementById('status_stok').value;
            document.getElementById('search_export').value = document.getElementById('search').value;
        }

        if (exportExcelBtn) {
            exportExcelBtn.addEventListener('click', function() {
                prepareExportData();
                form.action = "<?php echo BASEURL; ?>/laporan/eksporPersediaan";
                form.target = "_self";
                form.submit();
                form.action = "<?php echo BASEURL; ?>/laporan/persediaan";
            });
        }

        if (exportPdfBtn) {
            exportPdfBtn.addEventListener('click', function() {
                prepareExportData();
                form.action = "<?php echo BASEURL; ?>/laporan/eksporPdfPersediaan";
                form.target = "_blank";
                form.submit();
                form.action = "<?php echo BASEURL; ?>/laporan/persediaan";
                form.target = "_self";
            });
        }

        function triggerCetakEstetik() {
            prepareExportData();
            form.action = "<?php echo BASEURL; ?>/laporan/cetakPersediaan";
            form.target = "_blank";
            form.submit();
            form.action = "<?php echo BASEURL; ?>/laporan/persediaan";
            form.target = "_self";
        }

        if (cetakEstetikBtn) cetakEstetikBtn.addEventListener('click', triggerCetakEstetik);
        if (dropdownCetakBtn) dropdownCetakBtn.addEventListener('click', triggerCetakEstetik);
    });
</script>
