<?php
$companyPrint = $companyPrint ?? get_perusahaan_print_info($data['perusahaan'] ?? null, $data['kota_laporan'] ?? null);
$kopBadgeText = $kopBadgeText ?? 'DOKUMEN';
$kopBadgeStyle = $kopBadgeStyle ?? '';
$kopDateText = $kopDateText ?? ('Dicetak: ' . date('d/m/Y H:i') . ' WIB');
$showNpwp = $showNpwp ?? false;

$metaParts = [];
if ($showNpwp && $companyPrint['npwp'] !== '') {
    $metaParts[] = '<span><strong>NPWP:</strong> ' . htmlspecialchars($companyPrint['npwp']) . '</span>';
}
if ($companyPrint['telepon'] !== '') {
    $metaParts[] = '<span><strong>Telp:</strong> ' . htmlspecialchars($companyPrint['telepon']) . '</span>';
}
if ($companyPrint['email'] !== '') {
    $metaParts[] = '<span><strong>Email:</strong> ' . htmlspecialchars($companyPrint['email']) . '</span>';
}
if ($companyPrint['kota'] !== '') {
    $metaParts[] = '<span><strong>Kota:</strong> ' . htmlspecialchars($companyPrint['kota']) . '</span>';
}
?>
<header class="kop-header">
    <div class="kop-brand">
        <?php if ($companyPrint['has_logo']): ?>
            <img src="<?php echo htmlspecialchars($companyPrint['logo_url']); ?>" alt="Logo Perusahaan" class="kop-logo" onerror="this.onerror=null;this.src='<?php echo BASEURL; ?>/img/icon-512.png'">
        <?php endif; ?>
        <div>
            <h1 class="kop-title"><?php echo htmlspecialchars($companyPrint['nama']); ?></h1>
            <p class="kop-sub"><?php echo htmlspecialchars($companyPrint['jenis_usaha']); ?></p>
            <p class="kop-desc"><?php echo htmlspecialchars($companyPrint['alamat']); ?></p>
            <?php if (!empty($metaParts)): ?>
                <p class="kop-meta"><?php echo implode(' &bull; ', $metaParts); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="kop-badge-box">
        <span class="kop-badge"<?php echo $kopBadgeStyle !== '' ? ' style="' . htmlspecialchars($kopBadgeStyle) . '"' : ''; ?>><?php echo htmlspecialchars($kopBadgeText); ?></span>
        <div class="kop-date"><?php echo htmlspecialchars($kopDateText); ?></div>
    </div>
</header>
