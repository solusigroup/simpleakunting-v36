<?php
$c = $data['perusahaan'] ?? [];
$logoPath = !empty($c['path_logo']) ? BASEURL . '/' . $c['path_logo'] : BASEURL . '/img/logo_jatim.png';
$kota = !empty($data['kota_laporan']) ? $data['kota_laporan'] : ($c['kota_laporan'] ?? 'Mojokerto');
$rows = $data['laporan'] ?? [];
$summary = $data['summary'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAPORAN PERSEDIAAN - <?php echo htmlspecialchars($c['nama_perusahaan'] ?? 'SimpleAkunting'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>/css/print.css?v=3.6">
</head>
<body class="print-preview-mode">

    <div class="screen-container no-print">
        <div class="toolbar-print">
            <div class="toolbar-left">
                <a href="<?php echo BASEURL; ?>/laporan/persediaan" class="btn-toolbar-back">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali ke Laporan</span>
                </a>
                <div>
                    <div style="font-weight: 800; font-size: 12px; color: #ffffff; display: flex; align-items: center; gap: 8px;">
                        <span>Laporan Persediaan</span>
                        <span class="toolbar-badge"><?php echo (int)($summary['count'] ?? 0); ?> ITEM</span>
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
                    <span class="kop-badge">PERSEDIAAN</span>
                    <div class="kop-date">Dicetak: <?php echo date('d/m/Y H:i'); ?> WIB</div>
                </div>
            </header>

            <div class="kop-divider"></div>
            <div class="kop-divider-sub"></div>

            <div class="doc-title-block">
                <h2 class="doc-title">LAPORAN POSISI &amp; VALUASI PERSEDIAAN</h2>
                <div class="doc-subtitle">REKAPITULASI KUANTITAS STOK BARANG, HARGA POKOK, DAN NILAI PERSEDIAAN</div>
                <div class="doc-period-pill">
                    <i class="fas fa-calendar-alt text-amber-600"></i>
                    <span>Per Tanggal: <strong><?php echo htmlspecialchars($data['periode_1'] ?? '-'); ?></strong></span>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="kpi-box">
                    <span class="kpi-label">Jumlah Item (SKU)</span>
                    <span class="kpi-value font-mono"><?php echo (int)($summary['count'] ?? 0); ?> Item</span>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Total Kuantitas</span>
                    <span class="kpi-value font-mono"><?php echo number_format($summary['total_qty'] ?? 0, 2, ',', '.'); ?></span>
                </div>
                <div class="kpi-box highlight">
                    <span class="kpi-label">Nilai Persediaan (HPP)</span>
                    <span class="kpi-value income"><?php echo format_rupiah($summary['total_nilai_beli'] ?? 0, 0); ?></span>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Potensi Nilai Jual</span>
                    <span class="kpi-value font-mono"><?php echo format_rupiah($summary['total_nilai_jual'] ?? 0, 0); ?></span>
                </div>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 4%;">No</th>
                        <th style="width: 10%;">Kode</th>
                        <th style="width: 22%;">Nama Barang</th>
                        <th style="width: 14%;">Kategori</th>
                        <th class="text-center" style="width: 7%;">Satuan</th>
                        <th class="text-right" style="width: 9%;">Stok Awal</th>
                        <th class="text-right" style="width: 9%;">Stok Akhir</th>
                        <th class="text-right" style="width: 11%;">Harga Beli</th>
                        <th class="text-right" style="width: 14%;">Nilai Persediaan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="9" class="text-center" style="color: #64748b; font-style: italic; padding: 25px;">
                                Tidak ada data persediaan pada filter yang dipilih.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($rows as $row): ?>
                        <tr>
                            <td class="text-center font-mono"><?php echo $no++; ?></td>
                            <td class="font-mono font-bold"><?php echo htmlspecialchars($row['kode_barang'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_barang'] ?? '-'); ?></td>
                            <td style="font-size: 7.5pt; color: #475569;"><?php echo htmlspecialchars($row['kategori'] ?? '-'); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($row['satuan'] ?? '-'); ?></td>
                            <td class="text-right font-mono"><?php echo number_format((float)($row['stok_awal'] ?? 0), 2, ',', '.'); ?></td>
                            <td class="text-right font-mono font-bold"><?php echo number_format((float)($row['stok_posisi'] ?? 0), 2, ',', '.'); ?></td>
                            <td class="text-right font-mono"><?php echo number_format((float)($row['harga_beli'] ?? 0), 0, ',', '.'); ?></td>
                            <td class="text-right font-mono font-bold"><?php echo number_format((float)($row['nilai_persediaan'] ?? 0), 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <tr class="grand-total-row">
                        <td colspan="6" class="text-right">GRAND TOTAL (<?php echo (int)($summary['count'] ?? 0); ?> ITEM)</td>
                        <td class="text-right font-mono"><?php echo number_format($summary['total_qty'] ?? 0, 2, ',', '.'); ?></td>
                        <td></td>
                        <td class="text-right font-mono"><?php echo format_rupiah($summary['total_nilai_beli'] ?? 0, 0); ?></td>
                    </tr>
                </tbody>
            </table>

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
