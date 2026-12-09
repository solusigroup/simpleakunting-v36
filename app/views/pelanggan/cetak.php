<?php
$c = is_array($data['perusahaan'] ?? null) ? $data['perusahaan'] : [];
$companyPrint = get_perusahaan_print_info($c, $data['kota_laporan'] ?? null);
$kota = $companyPrint['kota'] !== '' ? $companyPrint['kota'] : 'Mojokerto';
$list = $data['pelanggan'] ?? [];
$unitQuery = !empty($data['selected_unit']) ? '?id_unit=' . urlencode($data['selected_unit']) : '';

$totalAwal = 0;
$totalTerkini = 0;
foreach ($list as $row) {
    $totalAwal += (float)($row['saldo_awal_piutang'] ?? 0);
    $totalTerkini += (float)($row['saldo_terkini_piutang'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Data Pelanggan - <?php echo htmlspecialchars($companyPrint['nama']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>/css/print.css?v=3.7">
</head>
<body class="print-preview-mode">

    <div class="screen-container no-print">
        <div class="toolbar-print">
            <div class="toolbar-left">
                <a href="<?php echo BASEURL; ?>/pelanggan<?php echo $unitQuery; ?>" class="btn-toolbar-back">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali ke Data Pelanggan</span>
                </a>
                <div>
                    <div style="font-weight: 800; font-size: 12px; color: #ffffff; display: flex; align-items: center; gap: 8px;">
                        <span>Daftar Data Pelanggan</span>
                        <span class="toolbar-badge"><?php echo count($list); ?> PELANGGAN</span>
                    </div>
                    <div style="font-size: 11px; color: #94a3b8;">Master Data &amp; Saldo Piutang &bull; Sistem SimpleAkunting</div>
                </div>
            </div>
            <div class="toolbar-right">
                <a href="<?php echo BASEURL; ?>/pelanggan/ekspor<?php echo $unitQuery; ?>" class="btn-toolbar-back" style="background: #047857; border-color: #059669; color: #fff;">
                    <i class="fas fa-file-excel"></i>
                    <span>Ekspor Excel</span>
                </a>
                <button onclick="window.print()" class="btn-toolbar-print">
                    <i class="fas fa-print"></i>
                    <span>Cetak Dokumen / Simpan PDF</span>
                </button>
            </div>
        </div>
    </div>

    <div class="screen-container">
        <div class="paper-canvas">
            <?php $kopBadgeText = 'MASTER PELANGGAN'; require APPROOT . '/app/views/templates/_print_kop.php'; ?>

            <div class="kop-divider"></div>
            <div class="kop-divider-sub"></div>

            <div class="doc-title-block">
                <h2 class="doc-title">DAFTAR DATA PELANGGAN &amp; SALDO PIUTANG</h2>
                <div class="doc-subtitle">REKAPITULASI PELANGGAN AKTIF &amp; POSISI PIUTANG USAHA</div>
                <div class="doc-period-pill">
                    <i class="fas fa-layer-group text-amber-600"></i>
                    <span>Unit Usaha: <strong><?php echo htmlspecialchars($data['unit_label'] ?? 'Semua Unit Usaha'); ?></strong></span>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="kpi-box">
                    <span class="kpi-label">Jumlah Pelanggan</span>
                    <span class="kpi-value font-mono"><?php echo number_format(count($list), 0, ',', '.'); ?></span>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Total Saldo Awal Piutang</span>
                    <span class="kpi-value font-mono"><?php echo format_rupiah($totalAwal, 0); ?></span>
                </div>
                <div class="kpi-box highlight">
                    <span class="kpi-label">Total Saldo Terkini Piutang</span>
                    <span class="kpi-value income"><?php echo format_rupiah($totalTerkini, 0); ?></span>
                </div>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 5%;">No</th>
                        <th style="width: 24%;">Nama Pelanggan</th>
                        <th style="width: 14%;">Unit Usaha</th>
                        <th style="width: 13%;">Telepon</th>
                        <th style="width: 20%;">Alamat / Email</th>
                        <th class="text-right" style="width: 12%;">Saldo Awal</th>
                        <th class="text-right" style="width: 12%;">Saldo Terkini</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($list)): ?>
                    <tr>
                        <td colspan="7" class="text-center" style="color: #64748b; font-style: italic; padding: 25px;">
                            Tidak ada data pelanggan untuk ditampilkan.
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($list as $idx => $plg): ?>
                        <tr>
                            <td class="text-center font-mono"><?php echo $idx + 1; ?></td>
                            <td style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($plg['nama_pelanggan'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars(!empty($plg['nama_unit']) ? $plg['nama_unit'] : 'Umum'); ?></td>
                            <td class="font-mono"><?php echo htmlspecialchars($plg['telepon'] ?: '-'); ?></td>
                            <td>
                                <?php
                                $kontakInfo = array_filter([$plg['alamat'] ?? '', $plg['email'] ?? '']);
                                echo !empty($kontakInfo) ? htmlspecialchars(implode(' / ', $kontakInfo)) : '-';
                                ?>
                            </td>
                            <td class="text-right font-mono"><?php echo number_format((float)($plg['saldo_awal_piutang'] ?? 0), 0, ',', '.'); ?></td>
                            <td class="text-right font-mono" style="font-weight: 700;"><?php echo number_format((float)($plg['saldo_terkini_piutang'] ?? 0), 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <tr class="grand-total-row">
                        <td colspan="5" class="text-right">TOTAL PIUTANG PELANGGAN</td>
                        <td class="text-right font-mono"><?php echo number_format($totalAwal, 0, ',', '.'); ?></td>
                        <td class="text-right font-mono"><?php echo number_format($totalTerkini, 0, ',', '.'); ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="ttd-container">
                <div class="ttd-city-date"><?php echo htmlspecialchars($kota); ?>, <?php echo tanggal_indo(date('Y-m-d')); ?></div>
                <section class="signatures-section">
                <div class="sig-col">
                    <p class="sig-title"><?php echo htmlspecialchars($data['penandatangan_1']['jabatan'] ?? 'Pimpinan / Direktur'); ?></p>
                    <div class="sig-space"></div>
                    <p class="sig-name"><?php echo htmlspecialchars($data['penandatangan_1']['nama_user'] ?? 'Pimpinan'); ?></p>
                    <p class="sig-post">Penanggung Jawab</p>
                </div>
                <div class="sig-col">
                    <p class="sig-title"><?php echo htmlspecialchars($data['penandatangan_2']['jabatan'] ?? 'Bendahara / Akuntan'); ?></p>
                    <div class="sig-space"></div>
                    <p class="sig-name"><?php echo htmlspecialchars($data['penandatangan_2']['nama_user'] ?? 'Bendahara'); ?></p>
                    <p class="sig-post">Penyusun Data</p>
                </div>
            </section>
            </div>

            <footer class="doc-footer">
                <div class="doc-footer-left">
                    <span>Dokumen Resmi Master Data Pelanggan &bull; Dicetak oleh sistem SimpleAkunting</span>
                </div>
                <div class="doc-footer-right">
                    <span>Halaman 1 dari 1</span>
                </div>
            </footer>
        </div>
    </div>

</body>
</html>
