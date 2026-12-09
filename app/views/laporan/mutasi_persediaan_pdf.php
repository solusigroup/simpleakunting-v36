<?php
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
    <title>LAPORAN MUTASI PERSEDIAAN - <?php echo htmlspecialchars($data['perusahaan']['nama_perusahaan'] ?? ''); ?></title>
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
        <h3>LAPORAN MUTASI PERSEDIAAN <?php echo $isKartu ? '(KARTU MUTASI)' : '(REKAP PER BARANG)'; ?></h3>
        <p>
            Periode: <?php echo htmlspecialchars($data['periode_1'] ?? '-'); ?>
            <?php if ($selectedBarang): ?> | Barang: <?php echo htmlspecialchars($selectedBarang['kode_barang'] . ' - ' . $selectedBarang['nama_barang']); ?><?php endif; ?>
        </p>
    </div>

    <?php if (!$isKartu): ?>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 10%;">Kode</th>
                <th style="width: 22%;">Nama Barang</th>
                <th class="text-center" style="width: 6%;">Satuan</th>
                <th class="text-end" style="width: 9%;">Stok Awal</th>
                <th class="text-end" style="width: 9%;">Masuk (Beli)</th>
                <th class="text-end" style="width: 9%;">Masuk (Prod)</th>
                <th class="text-end" style="width: 9%;">Keluar (Jual)</th>
                <th class="text-end" style="width: 9%;">Keluar (Prod)</th>
                <th class="text-end" style="width: 6%;">Akhir</th>
                <th class="text-end" style="width: 7%;">Nilai Akhir</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rekap)): ?>
                <tr>
                    <td colspan="11" class="text-center">Tidak ada data mutasi persediaan pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($rekap as $row): ?>
                <tr>
                    <td class="text-center"><?php echo $no++; ?></td>
                    <td class="fw-bold"><?php echo htmlspecialchars($row['kode_barang'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['nama_barang'] ?? '-'); ?></td>
                    <td class="text-center"><?php echo htmlspecialchars($row['satuan'] ?? '-'); ?></td>
                    <td class="text-end"><?php echo number_format($row['stok_awal_periode'], 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format($row['masuk_beli'], 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format($row['masuk_produksi'], 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format($row['keluar_jual'], 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format($row['keluar_produksi'], 2, ',', '.'); ?></td>
                    <td class="text-end fw-bold"><?php echo number_format($row['stok_akhir_periode'], 2, ',', '.'); ?></td>
                    <td class="text-end fw-bold"><?php echo number_format($row['nilai_akhir'], 0, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="grand-total">
                <td colspan="4" class="text-end">GRAND TOTAL (<?php echo (int)($summary['item_count'] ?? 0); ?> ITEM)</td>
                <td class="text-end"><?php echo number_format($summary['total_awal_qty'] ?? 0, 2, ',', '.'); ?></td>
                <td colspan="2" class="text-end">+<?php echo number_format($summary['total_masuk_qty'] ?? 0, 2, ',', '.'); ?></td>
                <td colspan="2" class="text-end">-<?php echo number_format($summary['total_keluar_qty'] ?? 0, 2, ',', '.'); ?></td>
                <td class="text-end"><?php echo number_format($summary['total_akhir_qty'] ?? 0, 2, ',', '.'); ?></td>
                <td class="text-end"><?php echo number_format($summary['total_akhir_nilai'] ?? 0, 0, ',', '.'); ?></td>
            </tr>
        </tfoot>
    </table>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 9%;">Tanggal</th>
                <th style="width: 13%;">No. Dokumen</th>
                <th style="width: 12%;">Sumber</th>
                <th style="width: 20%;">Barang</th>
                <th style="width: 21%;">Keterangan</th>
                <th class="text-end" style="width: 7%;">Masuk</th>
                <th class="text-end" style="width: 7%;">Keluar</th>
                <th class="text-end" style="width: 7%;">Saldo</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($selectedBarang && $data['saldo_awal_selected'] !== null): ?>
                <tr style="background-color: #f1f5f9; font-weight: bold;">
                    <td colspan="6" class="text-end">Saldo Awal Periode</td>
                    <td class="text-end">-</td>
                    <td class="text-end">-</td>
                    <td class="text-end"><?php echo number_format((float)$data['saldo_awal_selected'], 2, ',', '.'); ?></td>
                </tr>
            <?php endif; ?>

            <?php if (empty($kartu)): ?>
                <tr>
                    <td colspan="9" class="text-center">Tidak ada transaksi mutasi pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($kartu as $mov): ?>
                <tr>
                    <td class="text-center"><?php echo $no++; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($mov['tanggal'])); ?></td>
                    <td class="fw-bold"><?php echo htmlspecialchars($mov['no_dokumen'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($mov['sumber'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars(($mov['kode_barang'] ?? '') . ' - ' . ($mov['nama_barang'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars($mov['keterangan'] ?? '-'); ?></td>
                    <td class="text-end"><?php echo ((float)$mov['qty_masuk'] > 0) ? number_format((float)$mov['qty_masuk'], 2, ',', '.') : '-'; ?></td>
                    <td class="text-end"><?php echo ((float)$mov['qty_keluar'] > 0) ? number_format((float)$mov['qty_keluar'], 2, ',', '.') : '-'; ?></td>
                    <td class="text-end fw-bold"><?php echo number_format((float)$mov['saldo_setelah'], 2, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <?php if ($selectedBarang && $data['saldo_akhir_selected'] !== null): ?>
        <tfoot>
            <tr class="grand-total">
                <td colspan="6" class="text-end">SALDO AKHIR PERIODE</td>
                <td class="text-end">+<?php echo number_format($summary['total_masuk_qty'] ?? 0, 2, ',', '.'); ?></td>
                <td class="text-end">-<?php echo number_format($summary['total_keluar_qty'] ?? 0, 2, ',', '.'); ?></td>
                <td class="text-end"><?php echo number_format((float)$data['saldo_akhir_selected'], 2, ',', '.'); ?></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
    <?php endif; ?>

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
