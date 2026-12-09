<?php
$isPenjualan = ($data['trade_type'] ?? 'penjualan') === 'penjualan';
$title = $isPenjualan ? 'LAPORAN PENJUALAN' : 'LAPORAN PEMBELIAN';
$partnerLabel = $isPenjualan ? 'Pelanggan' : 'Pemasok';
$partnerKey = $isPenjualan ? 'nama_pelanggan' : 'nama_pemasok';
$invoiceKey = $isPenjualan ? 'no_faktur' : 'no_faktur_pembelian';
$dueLabel = $isPenjualan ? 'Sisa Piutang' : 'Sisa Utang';

$rows = $data['laporan'] ?? [];
$summary = $data['summary'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title; ?> - <?php echo htmlspecialchars($data['perusahaan']['nama_perusahaan'] ?? ''); ?></title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 8.5pt; color: #1e293b; margin: 0; padding: 0; line-height: 1.4; }
        .header { text-align: center; margin-bottom: 12px; }
        .header h2 { margin: 0; font-size: 14pt; text-transform: uppercase; color: #0f172a; font-weight: bold; }
        .header p { margin: 2px 0; font-size: 8pt; color: #475569; }
        .divider-double { border-top: 2px solid #0f172a; border-bottom: 1px solid #94a3b8; height: 2px; margin-bottom: 15px; }
        .report-title { text-align: center; margin-bottom: 14px; }
        .report-title h3 { margin: 0; font-size: 12pt; text-transform: uppercase; color: #0f172a; font-weight: bold; }
        .report-title p { margin: 3px 0 0 0; font-size: 8pt; color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        th { background-color: #0f172a; color: #ffffff; border: 1px solid #0f172a; padding: 5px 7px; text-align: left; font-size: 7.5pt; font-weight: bold; }
        td { border: 1px solid #cbd5e1; padding: 5px 7px; font-size: 7.5pt; vertical-align: top; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .grand-total { background-color: #0f172a; color: #ffffff; font-weight: bold; font-size: 8.5pt; }
        .grand-total td { border: 1px solid #0f172a; }
        .footer-table { width: 100%; border: none; margin-top: 24px; page-break-inside: avoid; }
        .footer-table td { border: none; text-align: center; width: 50%; font-size: 8pt; }
    </style>
</head>
<body>
    <div class="header">
        <h2><?php echo htmlspecialchars($data['perusahaan']['nama_perusahaan'] ?? 'KLINIK BUMDESA PROVINSI JAWA TIMUR'); ?></h2>
        <p><?php echo htmlspecialchars($data['perusahaan']['alamat'] ?? ''); ?></p>
        <p><?php if (!empty($data['perusahaan']['telepon'])) echo 'Telp: ' . htmlspecialchars($data['perusahaan']['telepon']) . ' | '; ?>Email: <?php echo htmlspecialchars($data['perusahaan']['email'] ?? '-'); ?></p>
    </div>
    <div class="divider-double"></div>

    <div class="report-title">
        <h3><?php echo $title; ?></h3>
        <p>Periode: <?php echo htmlspecialchars($data['periode_1'] ?? '-'); ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 9%;">Tanggal</th>
                <th style="width: 13%;">No. Faktur</th>
                <th style="width: 15%;"><?php echo $partnerLabel; ?></th>
                <th style="width: 21%;">Rincian Item</th>
                <th class="text-center" style="width: 7%;">Metode</th>
                <th class="text-end" style="width: 8%;">Subtotal</th>
                <th class="text-end" style="width: 6%;">Pajak</th>
                <th class="text-end" style="width: 9%;">Total</th>
                <th class="text-end" style="width: 8%;"><?php echo $dueLabel; ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="10" class="text-center">Tidak ada data transaksi pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($rows as $row): ?>
                <tr>
                    <td class="text-center"><?php echo $no++; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($row['tanggal_faktur'])); ?></td>
                    <td class="fw-bold"><?php echo htmlspecialchars($row[$invoiceKey] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($row[$partnerKey] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['item_summary'] ?? '-'); ?></td>
                    <td class="text-center"><?php echo htmlspecialchars($row['metode_pembayaran'] ?? '-'); ?></td>
                    <td class="text-end"><?php echo number_format($row['subtotal_calc'] ?? 0, 0, ',', '.'); ?></td>
                    <td class="text-end"><?php echo ($row['pajak'] > 0) ? number_format($row['pajak'], 0, ',', '.') : '-'; ?></td>
                    <td class="text-end fw-bold"><?php echo number_format($row['total'] ?? 0, 0, ',', '.'); ?></td>
                    <td class="text-end"><?php echo ($row['sisa_tagihan'] > 0) ? number_format($row['sisa_tagihan'], 0, ',', '.') : '-'; ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="grand-total">
                <td colspan="6" class="text-end">GRAND TOTAL (<?php echo (int)($summary['count'] ?? 0); ?> FAKTUR)</td>
                <td class="text-end"><?php echo number_format($summary['subtotal'] ?? 0, 0, ',', '.'); ?></td>
                <td class="text-end"><?php echo number_format($summary['pajak'] ?? 0, 0, ',', '.'); ?></td>
                <td class="text-end"><?php echo number_format($summary['total'] ?? 0, 0, ',', '.'); ?></td>
                <td class="text-end"><?php echo number_format($summary['sisa_tagihan'] ?? 0, 0, ',', '.'); ?></td>
            </tr>
        </tfoot>
    </table>

    <table class="footer-table">
        <tr>
            <td>
                <p><?php echo htmlspecialchars($data['penandatangan_1']['jabatan'] ?? ''); ?></p>
                <br><br><br>
                <p class="fw-bold"><u><?php echo htmlspecialchars($data['penandatangan_1']['nama_user'] ?? ''); ?></u></p>
            </td>
            <td>
                <p><?php echo htmlspecialchars($data['kota_laporan'] ?? ''); ?>, <?php echo date('d F Y'); ?></p>
                <p><?php echo htmlspecialchars($data['penandatangan_2']['jabatan'] ?? ''); ?></p>
                <br><br><br>
                <p class="fw-bold"><u><?php echo htmlspecialchars($data['penandatangan_2']['nama_user'] ?? ''); ?></u></p>
            </td>
        </tr>
    </table>
</body>
</html>
