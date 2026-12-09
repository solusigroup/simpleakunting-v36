<?php
$companyPrint = $companyPrint ?? get_perusahaan_print_info($data['perusahaan'] ?? null, $data['kota_laporan'] ?? null);
$kotaPdf = $companyPrint['kota'] !== '' ? $companyPrint['kota'] : ($data['kota_laporan'] ?? 'Mojokerto');
$p1Jabatan = $data['penandatangan_1']['jabatan'] ?? 'Pimpinan';
$p1Nama = $data['penandatangan_1']['nama_user'] ?? 'Pimpinan';
$p2Jabatan = $data['penandatangan_2']['jabatan'] ?? 'Bendahara';
$p2Nama = $data['penandatangan_2']['nama_user'] ?? 'Bendahara';
?>
<table class="footer-table">
    <tr>
        <td colspan="2" style="text-align: left; padding-bottom: 8px; font-weight: bold;">
            <?php echo htmlspecialchars($kotaPdf); ?>, <?php echo tanggal_indo(date('Y-m-d')); ?>
        </td>
    </tr>
    <tr>
        <td>
            <p><?php echo htmlspecialchars($p1Jabatan); ?></p>
            <br><br><br>
            <p class="fw-bold"><u><?php echo htmlspecialchars($p1Nama); ?></u></p>
        </td>
        <td>
            <p><?php echo htmlspecialchars($p2Jabatan); ?></p>
            <br><br><br>
            <p class="fw-bold"><u><?php echo htmlspecialchars($p2Nama); ?></u></p>
        </td>
    </tr>
</table>
