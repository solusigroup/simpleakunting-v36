<?php
$companyPrint = $companyPrint ?? get_perusahaan_print_info($data['perusahaan'] ?? null, $data['kota_laporan'] ?? null);
$contactParts = [];
if ($companyPrint['telepon'] !== '') {
    $contactParts[] = 'Telp: ' . htmlspecialchars($companyPrint['telepon']);
}
if ($companyPrint['email'] !== '') {
    $contactParts[] = 'Email: ' . htmlspecialchars($companyPrint['email']);
}
if ($companyPrint['kota'] !== '') {
    $contactParts[] = htmlspecialchars($companyPrint['kota']);
}
$pdfLogoSrc = $companyPrint['logo_data_uri'] !== '' ? $companyPrint['logo_data_uri'] : '';
$hasPdfLogo = ($pdfLogoSrc !== '');
?>
<table style="width: 100%; border: none; border-collapse: collapse; margin-bottom: 8px;">
    <tr>
        <?php if ($hasPdfLogo): ?>
        <td style="border: none; width: 62px; vertical-align: middle; padding: 0 12px 0 0;">
            <img src="<?php echo $pdfLogoSrc; ?>" alt="Logo Perusahaan" style="width: 52px; height: 52px; object-fit: contain;">
        </td>
        <?php endif; ?>
        <td style="border: none; vertical-align: middle; text-align: <?php echo $hasPdfLogo ? 'left' : 'center'; ?>; padding: 0;">
            <h2 style="margin: 0; font-size: 14pt; text-transform: uppercase; color: #0f172a; font-weight: bold;"><?php echo htmlspecialchars($companyPrint['nama']); ?></h2>
            <?php if ($companyPrint['alamat'] !== '' && $companyPrint['alamat'] !== '-'): ?>
                <p style="margin: 2px 0; font-size: 8pt; color: #475569;"><?php echo htmlspecialchars($companyPrint['alamat']); ?></p>
            <?php endif; ?>
            <?php if (!empty($contactParts)): ?>
                <p style="margin: 2px 0; font-size: 8pt; color: #475569;"><?php echo implode(' | ', $contactParts); ?></p>
            <?php endif; ?>
        </td>
    </tr>
</table>
<div class="divider-double"></div>
