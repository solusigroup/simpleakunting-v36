<?php
$rows = $data['laporan'] ?? [];
$summary = $data['summary'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>LAPORAN PERSEDIAAN - <?php echo htmlspecialchars($data['perusahaan']['nama_perusahaan'] ?? ''); ?></title>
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
        <h3>LAPORAN POSISI &amp; VALUASI PERSEDIAAN</h3>
        <p>Per Tanggal: <?php echo htmlspecialchars($data['periode_1'] ?? '-'); ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 10%;">Kode</th>
                <th style="width: 21%;">Nama Barang</th>
                <th style="width: 14%;">Kategori</th>
                <th class="text-center" style="width: 6%;">Satuan</th>
                <th class="text-end" style="width: 8%;">Stok Awal</th>
                <th class="text-end" style="width: 7%;">Masuk</th>
                <th class="text-end" style="width: 7%;">Keluar</th>
                <th class="text-end" style="width: 8%;">Stok Akhir</th>
                <th class="text-end" style="width: 7%;">Harga Beli</th>
                <th class="text-end" style="width: 8%;">Nilai Persediaan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="11" class="text-center">Tidak ada data barang persediaan.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($rows as $row): ?>
                <tr>
                    <td class="text-center"><?php echo $no++; ?></td>
                    <td class="fw-bold"><?php echo htmlspecialchars($row['kode_barang'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['nama_barang'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['kategori'] ?? '-'); ?></td>
                    <td class="text-center"><?php echo htmlspecialchars($row['satuan'] ?? '-'); ?></td>
                    <td class="text-end"><?php echo number_format((float)($row['stok_awal'] ?? 0), 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format((float)($row['total_masuk_sd'] ?? 0), 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format((float)($row['total_keluar_sd'] ?? 0), 2, ',', '.'); ?></td>
                    <td class="text-end fw-bold"><?php echo number_format((float)($row['stok_posisi'] ?? 0), 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format((float)($row['harga_beli'] ?? 0), 0, ',', '.'); ?></td>
                    <td class="text-end fw-bold"><?php echo number_format((float)($row['nilai_persediaan'] ?? 0), 0, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="grand-total">
                <td colspan="8" class="text-end">GRAND TOTAL (<?php echo (int)($summary['count'] ?? 0); ?> ITEM)</td>
                <td class="text-end"><?php echo number_format($summary['total_qty'] ?? 0, 2, ',', '.'); ?></td>
                <td></td>
                <td class="text-end"><?php echo number_format($summary['total_nilai_beli'] ?? 0, 0, ',', '.'); ?></td>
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
