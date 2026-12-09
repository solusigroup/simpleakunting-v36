<?php
$c = $data['perusahaan'] ?? [];
$logoPath = !empty($c['path_logo']) ? BASEURL . '/' . $c['path_logo'] : BASEURL . '/img/logo_jatim.png';
$kota = !empty($data['kota_laporan']) ? $data['kota_laporan'] : ($c['kota_laporan'] ?? 'Mojokerto');

$isPenjualan = ($data['trade_type'] ?? 'penjualan') === 'penjualan';
$badgeText = $isPenjualan ? 'PENJUALAN' : 'PEMBELIAN';
$title = $isPenjualan ? 'LAPORAN PENJUALAN' : 'LAPORAN PEMBELIAN';
$subtitle = $isPenjualan
    ? 'REKAPITULASI TRANSAKSI PENJUALAN, PAJAK KELUARAN, DAN PELUNASAN PIUTANG'
    : 'REKAPITULASI TRANSAKSI PEMBELIAN, PAJAK MASUKAN, DAN PELUNASAN UTANG';
$backUrl = BASEURL . '/laporan/' . ($isPenjualan ? 'penjualan' : 'pembelian');
$partnerLabel = $isPenjualan ? 'Pelanggan' : 'Pemasok';
$partnerKey = $isPenjualan ? 'nama_pelanggan' : 'nama_pemasok';
$invoiceKey = $isPenjualan ? 'no_faktur' : 'no_faktur_pembelian';
$paidLabel = $isPenjualan ? 'Sudah Diterima' : 'Sudah Dibayar';
$dueLabel = $isPenjualan ? 'Sisa Piutang' : 'Sisa Utang';

$rows = $data['laporan'] ?? [];
$summary = $data['summary'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> - <?php echo htmlspecialchars($c['nama_perusahaan'] ?? 'SimpleAkunting'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>/css/print.css?v=3.6">
</head>
<body class="print-preview-mode">

    <div class="screen-container no-print">
        <div class="toolbar-print">
            <div class="toolbar-left">
                <a href="<?php echo $backUrl; ?>" class="btn-toolbar-back">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali ke Laporan</span>
                </a>
                <div>
                    <div style="font-weight: 800; font-size: 12px; color: #ffffff; display: flex; align-items: center; gap: 8px;">
                        <span><?php echo ucwords(strtolower($title)); ?></span>
                        <span class="toolbar-badge"><?php echo (int)($summary['count'] ?? 0); ?> FAKTUR</span>
                    </div>
                    <div style="font-size: 11px; color: #94a3b8;">Modul Perdagangan &bull; Sistem SimpleAkunting</div>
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
                    <span class="kop-badge"><?php echo $badgeText; ?></span>
                    <div class="kop-date">Dicetak: <?php echo date('d/m/Y H:i'); ?> WIB</div>
                </div>
            </header>

            <div class="kop-divider"></div>
            <div class="kop-divider-sub"></div>

            <div class="doc-title-block">
                <h2 class="doc-title"><?php echo $title; ?></h2>
                <div class="doc-subtitle"><?php echo $subtitle; ?></div>
                <div class="doc-period-pill">
                    <i class="fas fa-calendar-alt text-amber-600"></i>
                    <span>Periode: <strong><?php echo htmlspecialchars($data['periode_1'] ?? '-'); ?></strong></span>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="kpi-box">
                    <span class="kpi-label">Jumlah Faktur</span>
                    <span class="kpi-value font-mono"><?php echo (int)($summary['count'] ?? 0); ?> Faktur</span>
                </div>
                <div class="kpi-box highlight">
                    <span class="kpi-label">Total <?php echo $isPenjualan ? 'Penjualan' : 'Pembelian'; ?></span>
                    <span class="kpi-value <?php echo $isPenjualan ? 'income' : 'expense'; ?>"><?php echo format_rupiah($summary['total'] ?? 0, 0); ?></span>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label"><?php echo $paidLabel; ?></span>
                    <span class="kpi-value income"><?php echo format_rupiah($summary['terbayar'] ?? 0, 0); ?></span>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label"><?php echo $dueLabel; ?></span>
                    <span class="kpi-value font-mono"><?php echo format_rupiah($summary['sisa_tagihan'] ?? 0, 0); ?></span>
                </div>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 4%;">No</th>
                        <th style="width: 10%;">Tanggal</th>
                        <th style="width: 14%;">No. Faktur</th>
                        <th style="width: 16%;"><?php echo $partnerLabel; ?></th>
                        <th style="width: 22%;">Rincian Item</th>
                        <th class="text-center" style="width: 8%;">Metode</th>
                        <th class="text-right" style="width: 10%;">Total</th>
                        <th class="text-right" style="width: 9%;"><?php echo $dueLabel; ?></th>
                        <th class="text-center" style="width: 7%;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="9" class="text-center" style="color: #64748b; font-style: italic; padding: 25px;">
                                Tidak ada data transaksi pada periode ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($rows as $row):
                            $isLunas = (($row['status_pembayaran'] ?? '') === 'Lunas');
                        ?>
                        <tr>
                            <td class="text-center font-mono"><?php echo $no++; ?></td>
                            <td class="font-mono"><?php echo date('d/m/Y', strtotime($row['tanggal_faktur'])); ?></td>
                            <td class="font-mono font-bold"><?php echo htmlspecialchars($row[$invoiceKey] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row[$partnerKey] ?? '-'); ?></td>
                            <td style="font-size: 7.5pt; color: #475569;"><?php echo htmlspecialchars($row['item_summary'] ?? '-'); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($row['metode_pembayaran'] ?? '-'); ?></td>
                            <td class="text-right font-mono font-bold"><?php echo number_format($row['total'] ?? 0, 0, ',', '.'); ?></td>
                            <td class="text-right font-mono"><?php echo ($row['sisa_tagihan'] > 0) ? number_format($row['sisa_tagihan'], 0, ',', '.') : '-'; ?></td>
                            <td class="text-center">
                                <span class="toolbar-badge" style="display: inline-block; padding: 2px 6px; font-size: 6.5pt; background-color: <?php echo $isLunas ? '#ecfdf5' : '#fffbeb'; ?>; color: <?php echo $isLunas ? '#065f46' : '#92400e'; ?>; border: 1px solid <?php echo $isLunas ? '#a7f3d0' : '#fde68a'; ?>;">
                                    <?php echo htmlspecialchars($row['status_pembayaran'] ?? '-'); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <tr class="grand-total-row">
                        <td colspan="6" class="text-right">GRAND TOTAL (<?php echo (int)($summary['count'] ?? 0); ?> FAKTUR)</td>
                        <td class="text-right font-mono"><?php echo number_format($summary['total'] ?? 0, 0, ',', '.'); ?></td>
                        <td class="text-right font-mono"><?php echo number_format($summary['sisa_tagihan'] ?? 0, 0, ',', '.'); ?></td>
                        <td class="text-center">-</td>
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
