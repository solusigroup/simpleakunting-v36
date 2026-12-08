<?php
$c = $data['perusahaan'] ?? [];
$logoPath = !empty($c['path_logo']) ? BASEURL . '/' . $c['path_logo'] : BASEURL . '/img/logo_jatim.png';
$kota = !empty($data['kota_laporan']) ? $data['kota_laporan'] : ($c['kota_laporan'] ?? 'Mojokerto');
$list = $data['aset'] ?? [];

$akunMap = [];
foreach ($data['akun'] ?? [] as $ak) {
    $akunMap[$ak['kode_akun']] = $ak['nama_akun'];
}

$totalHarga = 0;
$totalResidu = 0;
$aktifCount = 0;
foreach ($list as $row) {
    $totalHarga += (float)($row['harga_perolehan'] ?? 0);
    $totalResidu += (float)($row['nilai_residu'] ?? 0);
    if (($row['status'] ?? '') === 'Aktif') {
        $aktifCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Aset Tetap - <?php echo htmlspecialchars($c['nama_perusahaan'] ?? 'SimpleAkunting'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>/css/print.css?v=3.6">
    <style>
        @page { size: A4 landscape; margin: 8mm 6mm; }
        .screen-container.landscape { max-width: 1240px; }
        .landscape-canvas { width: 100%; max-width: 1240px; padding: 28px 36px; }
        .print-table th, .print-table td { padding: 5px 6px; font-size: 8pt; }
        @media print {
            body { background: #ffffff !important; }
            .screen-container.landscape { max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
            .landscape-canvas { box-shadow: none !important; border: none !important; padding: 0 !important; max-width: 100% !important; }
            .print-table th, .print-table td { font-size: 7.5pt !important; padding: 4px 5px !important; }
        }
    </style>
</head>
<body class="print-preview-mode">

    <div class="screen-container landscape no-print">
        <div class="toolbar-print">
            <div class="toolbar-left">
                <a href="<?php echo BASEURL; ?>/aset" class="btn-toolbar-back">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali ke Daftar Aset</span>
                </a>
                <div>
                    <div style="font-weight: 800; font-size: 12px; color: #ffffff; display: flex; align-items: center; gap: 8px;">
                        <span>Daftar Aset Tetap</span>
                        <span class="toolbar-badge">A4 LANDSCAPE</span>
                        <span class="toolbar-badge"><?php echo count($list); ?> ASET</span>
                    </div>
                    <div style="font-size: 11px; color: #94a3b8;">Inventaris &amp; Parameter Penyusutan Aset Tetap &bull; Sistem SimpleAkunting</div>
                </div>
            </div>
            <div class="toolbar-right">
                <a href="<?php echo BASEURL; ?>/aset/ekspor" class="btn-toolbar-back" style="background: #047857; border-color: #059669; color: #fff;">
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

    <div class="screen-container landscape">
        <div class="paper-canvas landscape-canvas">
            <header class="kop-header">
                <div class="kop-brand">
                    <img src="<?php echo $logoPath; ?>" alt="Logo" class="kop-logo" onerror="this.src='<?php echo BASEURL; ?>/img/icon-512.png'">
                    <div>
                        <h1 class="kop-title"><?php echo htmlspecialchars($c['nama_perusahaan'] ?? 'SIMPLE AKUNTING'); ?></h1>
                        <p class="kop-sub"><?php echo htmlspecialchars($c['jenis_usaha'] ?? 'Sistem Informasi Akuntansi & Tata Kelola Keuangan'); ?></p>
                        <p class="kop-desc"><?php echo htmlspecialchars($c['alamat'] ?? '-'); ?></p>
                        <p class="kop-meta">
                            <?php if(!empty($c['telepon'])): ?><span><strong>Telp:</strong> <?php echo htmlspecialchars($c['telepon']); ?></span> &bull; <?php endif; ?>
                            <?php if(!empty($c['email'])): ?><span><strong>Email:</strong> <?php echo htmlspecialchars($c['email']); ?></span> &bull; <?php endif; ?>
                            <span><strong>Kota:</strong> <?php echo htmlspecialchars($kota); ?></span>
                        </p>
                    </div>
                </div>
                <div class="kop-badge-box">
                    <span class="kop-badge">ASET TETAP</span>
                    <div class="kop-date">Dicetak: <?php echo date('d/m/Y H:i'); ?> WIB</div>
                </div>
            </header>

            <div class="kop-divider"></div>
            <div class="kop-divider-sub"></div>

            <div class="doc-title-block">
                <h2 class="doc-title">DAFTAR INVENTARIS ASET TETAP</h2>
                <div class="doc-subtitle">REKAPITULASI NILAI PEROLEHAN, MASA MANFAAT &amp; PEMETAAN COA PENYUSUTAN</div>
                <div class="doc-period-pill">
                    <i class="fas fa-calendar-alt text-amber-600"></i>
                    <span>Posisi Per Tanggal: <strong><?php echo tanggal_indo(date('Y-m-d')); ?></strong></span>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="kpi-box">
                    <span class="kpi-label">Total Aset Terdaftar</span>
                    <span class="kpi-value font-mono"><?php echo number_format(count($list), 0, ',', '.'); ?> Unit</span>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Status Aktif</span>
                    <span class="kpi-value income"><?php echo number_format($aktifCount, 0, ',', '.'); ?> Unit</span>
                </div>
                <div class="kpi-box highlight">
                    <span class="kpi-label">Total Harga Perolehan</span>
                    <span class="kpi-value income"><?php echo format_rupiah($totalHarga, 0); ?></span>
                </div>
                <div class="kpi-box">
                    <span class="kpi-label">Total Nilai Residu</span>
                    <span class="kpi-value font-mono"><?php echo format_rupiah($totalResidu, 0); ?></span>
                </div>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 4%;">No</th>
                        <th style="width: 10%;">Kode Aset</th>
                        <th style="width: 18%;">Nama Aset</th>
                        <th style="width: 9%;">Tgl Perolehan</th>
                        <th class="text-right" style="width: 12%;">Harga Perolehan</th>
                        <th class="text-right" style="width: 10%;">Nilai Residu</th>
                        <th class="text-center" style="width: 7%;">Umur</th>
                        <th style="width: 10%;">Metode</th>
                        <th style="width: 13%;">COA (Aset / Akum / Beban)</th>
                        <th class="text-center" style="width: 7%;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($list)): ?>
                    <tr>
                        <td colspan="10" class="text-center" style="color: #64748b; font-style: italic; padding: 25px;">
                            Tidak ada data aset tetap untuk ditampilkan.
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($list as $idx => $row): ?>
                        <tr>
                            <td class="text-center font-mono"><?php echo $idx + 1; ?></td>
                            <td class="font-mono font-bold"><?php echo htmlspecialchars($row['kode_aset'] ?? ''); ?></td>
                            <td>
                                <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($row['nama_aset'] ?? ''); ?></div>
                                <?php if (!empty($row['keterangan'])): ?>
                                    <div style="font-size: 7pt; color: #64748b;"><?php echo htmlspecialchars($row['keterangan']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="font-mono"><?php echo !empty($row['tanggal_perolehan']) ? date('d/m/Y', strtotime($row['tanggal_perolehan'])) : '-'; ?></td>
                            <td class="text-right font-mono" style="font-weight: 700;"><?php echo number_format((float)($row['harga_perolehan'] ?? 0), 0, ',', '.'); ?></td>
                            <td class="text-right font-mono"><?php echo number_format((float)($row['nilai_residu'] ?? 0), 0, ',', '.'); ?></td>
                            <td class="text-center font-mono"><?php echo (int)($row['umur_ekonomis'] ?? 0); ?> Bln</td>
                            <td><?php echo htmlspecialchars($row['metode_penyusutan'] ?? 'Garis Lurus'); ?></td>
                            <td class="font-mono" style="font-size: 7pt;">
                                <div>A: <?php echo htmlspecialchars($row['akun_aset'] ?: '-'); ?></div>
                                <div>Ak: <?php echo htmlspecialchars($row['akun_akumulasi'] ?: '-'); ?></div>
                                <div>B: <?php echo htmlspecialchars($row['akun_beban'] ?: '-'); ?></div>
                            </td>
                            <td class="text-center">
                                <span class="badge-status <?php echo ($row['status'] ?? '') === 'Aktif' ? 'badge-lunas' : 'badge-belum-lunas'; ?>">
                                    <?php echo htmlspecialchars($row['status'] ?? '-'); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <tr class="grand-total-row">
                        <td colspan="4" class="text-right">TOTAL NILAI ASET TETAP</td>
                        <td class="text-right font-mono"><?php echo number_format($totalHarga, 0, ',', '.'); ?></td>
                        <td class="text-right font-mono"><?php echo number_format($totalResidu, 0, ',', '.'); ?></td>
                        <td colspan="4"></td>
                    </tr>
                </tbody>
            </table>

            <section class="signatures-section">
                <div class="sig-col">
                    <p class="sig-title"><?php echo htmlspecialchars($data['penandatangan_1']['jabatan'] ?? 'Pimpinan / Direktur'); ?></p>
                    <div class="sig-space"></div>
                    <p class="sig-name"><?php echo htmlspecialchars($data['penandatangan_1']['nama_user'] ?? 'Pimpinan'); ?></p>
                    <p class="sig-post">Penanggung Jawab</p>
                </div>
                <div class="sig-col">
                    <p class="sig-title"><?php echo htmlspecialchars($kota); ?>, <?php echo tanggal_indo(date('Y-m-d')); ?></p>
                    <p class="sig-title" style="margin-top: 2px;"><?php echo htmlspecialchars($data['penandatangan_2']['jabatan'] ?? 'Bendahara / Akuntan'); ?></p>
                    <div class="sig-space"></div>
                    <p class="sig-name"><?php echo htmlspecialchars($data['penandatangan_2']['nama_user'] ?? 'Bendahara'); ?></p>
                    <p class="sig-post">Pengelola Aset</p>
                </div>
            </section>

            <footer class="doc-footer">
                <div class="doc-footer-left">
                    <span>Dokumen Resmi Inventaris Aset Tetap &bull; Dicetak oleh sistem SimpleAkunting</span>
                </div>
                <div class="doc-footer-right">
                    <span>Halaman 1 dari 1</span>
                </div>
            </footer>
        </div>
    </div>

</body>
</html>
