<?php
$c = is_array($data['perusahaan'] ?? null) ? $data['perusahaan'] : [];
$companyPrint = get_perusahaan_print_info($c, $data['kota_laporan'] ?? null);
$kota = $companyPrint['kota'] !== '' ? $companyPrint['kota'] : 'Mojokerto';

$allColumns = $data['all_columns'] ?? [];
$selectedCols = $data['selected_cols'] ?? [];
$rows = $data['rows'] ?? [];
$totals = $data['totals'] ?? [];
$isLandscape = count($selectedCols) > 6;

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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($data['judul']); ?> - <?php echo htmlspecialchars($companyPrint['nama']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>/css/print.css?v=3.7">
    <?php if ($isLandscape): ?>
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
    <?php endif; ?>
</head>
<body class="print-preview-mode">

    <div class="screen-container <?php echo $isLandscape ? 'landscape' : ''; ?> no-print">
        <div class="toolbar-print">
            <div class="toolbar-left">
                <a href="<?php echo BASEURL; ?>/laporan/<?php echo $data['slug']; ?>?<?php echo $queryString; ?>" class="btn-toolbar-back">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali ke Laporan</span>
                </a>
                <div>
                    <div style="font-weight: 800; font-size: 12px; color: #ffffff; display: flex; align-items: center; gap: 8px;">
                        <span><?php echo htmlspecialchars($data['judul']); ?></span>
                        <span class="toolbar-badge"><?php echo $isLandscape ? 'A4 LANDSCAPE' : 'A4 PORTRAIT'; ?></span>
                        <span class="toolbar-badge"><?php echo count($rows); ?> DATA</span>
                    </div>
                    <div style="font-size: 11px; color: #94a3b8;"><?php echo htmlspecialchars($data['subtitle']); ?> &bull; Sistem SimpleAkunting</div>
                </div>
            </div>
            <div class="toolbar-right">
                <a href="<?php echo BASEURL; ?>/laporan/<?php echo $data['ekspor_method']; ?>?<?php echo $queryString; ?>" class="btn-toolbar-back" style="background: #047857; border-color: #059669; color: #fff;">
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

    <div class="screen-container <?php echo $isLandscape ? 'landscape' : ''; ?>">
        <div class="paper-canvas <?php echo $isLandscape ? 'landscape-canvas' : ''; ?>">
            <?php $kopBadgeText = $data['badge']; require APPROOT . '/app/views/templates/_print_kop.php'; ?>

            <div class="kop-divider"></div>
            <div class="kop-divider-sub"></div>

            <div style="text-align: center; margin: 14px 0 12px;">
                <h2 style="margin: 0; font-size: 14pt; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo htmlspecialchars($data['judul']); ?></h2>
                <div style="font-size: 9pt; color: #475569; margin-top: 2px;">Dicetak pada: <?php echo date('d/m/Y H:i'); ?></div>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th style="width: 34px; text-align: center;">No</th>
                        <?php foreach ($selectedCols as $colKey): ?>
                            <?php $colDef = $allColumns[$colKey]; ?>
                            <th style="<?php echo $colDef['type'] === 'currency' ? 'text-align: right;' : ''; ?>">
                                <?php echo htmlspecialchars($colDef['label']); ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="<?php echo count($selectedCols) + 1; ?>" style="text-align: center; padding: 16px;">Tidak ada data.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($rows as $row): ?>
                            <tr>
                                <td style="text-align: center;"><?php echo $no++; ?></td>
                                <?php foreach ($selectedCols as $colKey): ?>
                                    <?php
                                        $colDef = $allColumns[$colKey];
                                        $val = $row[$colKey] ?? '';
                                    ?>
                                    <?php if ($colDef['type'] === 'currency'): ?>
                                        <td style="text-align: right; white-space: nowrap;">Rp <?php echo number_format((float)$val, 0, ',', '.'); ?></td>
                                    <?php elseif ($colDef['type'] === 'date'): ?>
                                        <td style="white-space: nowrap;"><?php echo !empty($val) ? date('d/m/Y', strtotime($val)) : '-'; ?></td>
                                    <?php else: ?>
                                        <td><?php echo htmlspecialchars((string)($val !== '' ? $val : '-')); ?></td>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($rows) && !empty($totals)): ?>
                <tfoot>
                    <tr style="font-weight: bold; background: #f8fafc;">
                        <td style="text-align: center;">TOTAL</td>
                        <?php foreach ($selectedCols as $colKey): ?>
                            <?php if (isset($totals[$colKey])): ?>
                                <td style="text-align: right; white-space: nowrap;">Rp <?php echo number_format($totals[$colKey], 0, ',', '.'); ?></td>
                            <?php else: ?>
                                <td></td>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>

            <div style="margin-top: 28px; display: flex; justify-content: flex-end;">
                <div style="text-align: center; min-width: 220px; font-size: 9pt;">
                    <div><?php echo htmlspecialchars($kota); ?>, <?php echo date('d F Y'); ?></div>
                    <div style="margin-top: 4px; font-weight: 600;">Mengetahui,</div>
                    <div style="height: 55px;"></div>
                    <div style="border-top: 1px solid #334155; padding-top: 4px; font-weight: 600;">Pimpinan / Bagian Keuangan</div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
