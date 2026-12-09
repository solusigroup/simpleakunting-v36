<?php
$c = $data['perusahaan'] ?? [];
$logoPath = !empty($c['path_logo']) ? BASEURL . '/' . $c['path_logo'] : BASEURL . '/img/logo_jatim.png';
$kota = !empty($data['kota_laporan']) ? $data['kota_laporan'] : ($c['kota_laporan'] ?? 'Mojokerto');
$rekap = $data['rekap'] ?? [];
$kartu = $data['kartu'] ?? [];
$summary = $data['summary'] ?? [];
$isKartu = (($data['mode'] ?? 'rekap') === 'kartu');
$selectedBarang = $data['selected_barang'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAPORAN MUTASI PERSEDIAAN - <?php echo htmlspecialchars($c['nama_perusahaan'] ?? 'SimpleAkunting'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>/css/print.css?v=3.6">
</head>
<body class="print-preview-mode">

    <div class="screen-container no-print">
        <div class="toolbar-print">
            <div class="toolbar-left">
                <a href="<?php echo BASEURL; ?>/laporan/mutasiPersediaan" class="btn-toolbar-back">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali ke Laporan</span>
                </a>
                <div>
                    <div style="font-weight: 800; font-size: 12px; color: #ffffff; display: flex; align-items: center; gap: 8px;">
                        <span>Laporan Mutasi Persediaan</span>
                        <span class="toolbar-badge"><?php echo $isKartu ? ((int)($summary['trx_count'] ?? 0) . ' TRANSAKSI') : ((int)($summary['item_count'] ?? 0) . ' ITEM'); ?></span>
                    </div>
                    <div style="font-size: 11px; color: #94a3b8;">Modul Persediaan &bull; Sistem SimpleAkunting</div>
                </div>
            </div>
            <div class="toolbar-right">
                <button onclick="window.print()" class="btn-toolbar-print">
                    <i class="fas fa-print"></i>
                    <span>Cetak Dokumen / Simpan PDF</span>
                </button>
            </div>
        </div>
    </div>

    <div class="screen-container">
        <div class="paper-canvas">
            <header class="kop-header">
                <div class="kop-brand">
                    <img src="<?php echo $logoPath; ?>" alt="Logo" class="kop-logo" onerror="this.src='<?php echo BASEURL; ?>/img/icon-512.png'">
                    <div>
                        <h1 class="kop-title"><?php echo htmlspecialchars($c['nama_perusahaan'] ?? 'KLINIK BUMDESA PROVINSI JAWA TIMUR'); ?></h1>
                        <p class="kop-sub"><?php echo htmlspecialchars($c['jenis_usaha'] ?? 'Sistem Informasi Akuntansi & Tata Kelola Keuangan'); ?></p>
                        <p class="kop-desc"><?php echo htmlspecialchars($c['alamat'] ?? 'Jawa Timur, Indonesia'); ?></p>
                        <p class="kop-meta">
                            <?php if (!empty($c['telepon'])): ?><span><strong>Telp:</strong> <?php echo htmlspecialchars($c['telepon']); ?></span> &bull; <?php endif; ?>
                            <?php if (!empty($c['email'])): ?><span><strong>Email:</strong> <?php echo htmlspecialchars($c['email']); ?></span> &bull; <?php endif; ?>
                            <span><strong>Kota:</strong> <?php echo htmlspecialchars($kota); ?></span>
                        </p>
                    </div>
                </div>
                <div class="kop-badge-box">
                    <span class="kop-badge">MUTASI STOK</span>
                    <div class="kop-date">Dicetak: <?php echo date('d/m/Y H:i'); ?> WIB</div>
                </div>
            </header>

            <div class="kop-divider"></div>
            <div class="kop-divider-sub"></div>

            <div class="doc-title-block">
                <h2 class="doc-title">LAPORAN MUTASI PERSEDIAAN</h2>
                <div class="doc-subtitle">
                    <?php echo $isKartu ? 'RINCIAN KARTU MUTASI MASUK DAN KELUAR PERSEDIAAN' : 'REKAPITULASI STOK AWAL, BARANG MASUK, BARANG KELUAR, DAN STOK AKHIR'; ?>
                    <?php if ($selectedBarang): ?>
                        — <?php echo htmlspecialchars($selectedBarang['kode_barang'] . ' ' . $selectedBarang['nama_barang']); ?>
                    <?php endif; ?>
                </div>
                <div class="doc-period-pill">
                    <i class="fas fa-calendar-alt text-amber-600"></i>
                    <span>Periode: <strong><?php echo htmlspecialchars($data['periode_1'] ?? '-'); ?></strong></span>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="kpi-box">
                    <span class="kpi-label">Stok Awal Periode</span>
                    <span class="kpi-value font-mono"><?php echo number_format($summary['total_awal_qty'] ?? 0, 2, ',', '.'); ?> Unit</span>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Barang Masuk</span>
                    <span class="kpi-value income">+<?php echo number_format($summary['total_masuk_qty'] ?? 0, 2, ',', '.'); ?> Unit</span>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Barang Keluar</span>
                    <span class="kpi-value expense">-<?php echo number_format($summary['total_keluar_qty'] ?? 0, 2, ',', '.'); ?> Unit</span>
                </div>
                <div class="kpi-box highlight">
                    <span class="kpi-label">Nilai Persediaan Akhir</span>
                    <span class="kpi-value font-mono"><?php echo format_rupiah($summary['total_akhir_nilai'] ?? 0, 0); ?></span>
                </div>
            </div>

            <?php if (!$isKartu): ?>
            <table class="print-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 4%;">No</th>
                        <th style="width: 10%;">Kode</th>
                        <th style="width: 22%;">Nama Barang</th>
                        <th class="text-center" style="width: 7%;">Satuan</th>
                        <th class="text-right" style="width: 10%;">Stok Awal</th>
                        <th class="text-right" style="width: 10%;">Total Masuk</th>
                        <th class="text-right" style="width: 10%;">Total Keluar</th>
                        <th class="text-right" style="width: 11%;">Stok Akhir</th>
                        <th class="text-right" style="width: 16%;">Nilai Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rekap)): ?>
                        <tr>
                            <td colspan="9" class="text-center" style="color: #64748b; font-style: italic; padding: 25px;">
                                Tidak ada data mutasi persediaan pada periode ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($rekap as $row): ?>
                        <tr>
                            <td class="text-center font-mono"><?php echo $no++; ?></td>
                            <td class="font-mono font-bold"><?php echo htmlspecialchars($row['kode_barang'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_barang'] ?? '-'); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($row['satuan'] ?? '-'); ?></td>
                            <td class="text-right font-mono"><?php echo number_format($row['stok_awal_periode'], 2, ',', '.'); ?></td>
                            <td class="text-right font-mono">+<?php echo number_format($row['total_masuk'], 2, ',', '.'); ?></td>
                            <td class="text-right font-mono">-<?php echo number_format($row['total_keluar'], 2, ',', '.'); ?></td>
                            <td class="text-right font-mono font-bold"><?php echo number_format($row['stok_akhir_periode'], 2, ',', '.'); ?></td>
                            <td class="text-right font-mono font-bold"><?php echo number_format($row['nilai_akhir'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <tr class="grand-total-row">
                        <td colspan="4" class="text-right">GRAND TOTAL (<?php echo (int)($summary['item_count'] ?? 0); ?> ITEM)</td>
                        <td class="text-right font-mono"><?php echo number_format($summary['total_awal_qty'] ?? 0, 2, ',', '.'); ?></td>
                        <td class="text-right font-mono">+<?php echo number_format($summary['total_masuk_qty'] ?? 0, 2, ',', '.'); ?></td>
                        <td class="text-right font-mono">-<?php echo number_format($summary['total_keluar_qty'] ?? 0, 2, ',', '.'); ?></td>
                        <td class="text-right font-mono"><?php echo number_format($summary['total_akhir_qty'] ?? 0, 2, ',', '.'); ?></td>
                        <td class="text-right font-mono"><?php echo format_rupiah($summary['total_akhir_nilai'] ?? 0, 0); ?></td>
                    </tr>
                </tbody>
            </table>
            <?php else: ?>
            <table class="print-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 4%;">No</th>
                        <th style="width: 9%;">Tanggal</th>
                        <th style="width: 13%;">No. Dokumen</th>
                        <th style="width: 12%;">Sumber</th>
                        <th style="width: 19%;">Barang</th>
                        <th style="width: 19%;">Keterangan</th>
                        <th class="text-right" style="width: 8%;">Masuk</th>
                        <th class="text-right" style="width: 8%;">Keluar</th>
                        <th class="text-right" style="width: 8%;">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($selectedBarang && $data['saldo_awal_selected'] !== null): ?>
                        <tr style="background-color: #f8fafc; font-weight: bold;">
                            <td colspan="6" class="text-right">Saldo Awal Periode</td>
                            <td class="text-right font-mono">-</td>
                            <td class="text-right font-mono">-</td>
                            <td class="text-right font-mono"><?php echo number_format((float)$data['saldo_awal_selected'], 2, ',', '.'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <?php if (empty($kartu)): ?>
                        <tr>
                            <td colspan="9" class="text-center" style="color: #64748b; font-style: italic; padding: 25px;">
                                Tidak ada transaksi mutasi pada periode ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($kartu as $mov): ?>
                        <tr>
                            <td class="text-center font-mono"><?php echo $no++; ?></td>
                            <td class="font-mono"><?php echo date('d/m/Y', strtotime($mov['tanggal'])); ?></td>
                            <td class="font-mono font-bold"><?php echo htmlspecialchars($mov['no_dokumen'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($mov['sumber'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars(($mov['kode_barang'] ?? '') . ' - ' . ($mov['nama_barang'] ?? '')); ?></td>
                            <td style="font-size: 7.5pt; color: #475569;"><?php echo htmlspecialchars($mov['keterangan'] ?? '-'); ?></td>
                            <td class="text-right font-mono"><?php echo ((float)$mov['qty_masuk'] > 0) ? '+' . number_format((float)$mov['qty_masuk'], 2, ',', '.') : '-'; ?></td>
                            <td class="text-right font-mono"><?php echo ((float)$mov['qty_keluar'] > 0) ? '-' . number_format((float)$mov['qty_keluar'], 2, ',', '.') : '-'; ?></td>
                            <td class="text-right font-mono font-bold"><?php echo number_format((float)$mov['saldo_setelah'], 2, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if ($selectedBarang && $data['saldo_akhir_selected'] !== null): ?>
                        <tr class="grand-total-row">
                            <td colspan="6" class="text-right">SALDO AKHIR PERIODE</td>
                            <td class="text-right font-mono">+<?php echo number_format($summary['total_masuk_qty'] ?? 0, 2, ',', '.'); ?></td>
                            <td class="text-right font-mono">-<?php echo number_format($summary['total_keluar_qty'] ?? 0, 2, ',', '.'); ?></td>
                            <td class="text-right font-mono"><?php echo number_format((float)$data['saldo_akhir_selected'], 2, ',', '.'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php endif; ?>

            <section class="signatures-section">
                <div class="sig-col">
                    <p class="sig-title"><?php echo htmlspecialchars($data['penandatangan_1']['jabatan'] ?? 'Pimpinan / Direktur'); ?></p>
                    <div class="sig-space"></div>
                    <p class="sig-name"><?php echo htmlspecialchars($data['penandatangan_1']['nama_user'] ?? 'Pimpinan'); ?></p>
                    <p class="sig-post">Mengetahui</p>
                </div>
                <div class="sig-col">
                    <p class="sig-title"><?php echo htmlspecialchars($kota); ?>, <?php echo tanggal_indo(date('Y-m-d')); ?></p>
                    <p class="sig-title" style="margin-top: 2px;"><?php echo htmlspecialchars($data['penandatangan_2']['jabatan'] ?? 'Bagian Keuangan / Akuntan'); ?></p>
                    <div class="sig-space"></div>
                    <p class="sig-name"><?php echo htmlspecialchars($data['penandatangan_2']['nama_user'] ?? 'Akuntan'); ?></p>
                    <p class="sig-post">Penyusun Laporan</p>
                </div>
            </section>

            <footer class="doc-footer">
                <div class="doc-footer-left">
                    <span>Dokumen Resmi Sistem Akuntansi &bull; Dicetak secara digital</span>
                </div>
                <div class="doc-footer-right">
                    <span>Halaman 1 dari 1</span>
                </div>
            </footer>
        </div>
    </div>

</body>
</html>
