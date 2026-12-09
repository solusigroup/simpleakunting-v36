<?php
$companyPrint = $companyPrint ?? get_perusahaan_print_info($data['perusahaan'] ?? null, $data['kota_laporan'] ?? null);
$kopBadgeText = $kopBadgeText ?? 'DOKUMEN';
$kopSubtitle = $kopSubtitle ?? '';

$metaParts = [];
if ($companyPrint['telepon'] !== '') {
    $metaParts[] = 'Telp: ' . htmlspecialchars($companyPrint['telepon']);
}
if ($companyPrint['email'] !== '') {
    $metaParts[] = 'Email: ' . htmlspecialchars($companyPrint['email']);
}
if ($companyPrint['kota'] !== '') {
    $metaParts[] = 'Kota: ' . htmlspecialchars($companyPrint['kota']);
}
?>
<div class="d-none d-print-block mb-4">
    <div style="display: flex; align-items: center; gap: 16px; padding-bottom: 10px;">
        <?php if ($companyPrint['has_logo']): ?>
            <img src="<?php echo htmlspecialchars($companyPrint['logo_url']); ?>" alt="Logo Perusahaan" style="width: 58px; height: 58px; object-fit: contain;" onerror="this.onerror=null;this.src='<?php echo BASEURL; ?>/img/icon-512.png'">
        <?php endif; ?>
        <div style="flex-grow: 1;">
            <div style="font-size: 14pt; font-weight: 800; text-transform: uppercase; color: #0f172a; line-height: 1.2;"><?php echo htmlspecialchars($companyPrint['nama']); ?></div>
            <div style="font-size: 8.5pt; font-weight: 600; color: #475569; text-transform: uppercase;"><?php echo htmlspecialchars($companyPrint['jenis_usaha']); ?></div>
            <div style="font-size: 8pt; color: #64748b;">
                <?php echo htmlspecialchars($companyPrint['alamat']); ?>
                <?php if (!empty($metaParts)): ?> &bull; <?php echo implode(' &bull; ', $metaParts); ?><?php endif; ?>
            </div>
        </div>
        <div style="text-align: right; flex-shrink: 0;">
            <span style="display: inline-block; padding: 3px 8px; font-size: 7.5pt; font-weight: 700; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px;"><?php echo htmlspecialchars($kopBadgeText); ?></span>
            <div style="font-size: 7.5pt; color: #94a3b8; margin-top: 4px;">Dicetak: <?php echo date('d/m/Y H:i'); ?> WIB</div>
        </div>
    </div>
    <div style="height: 2.5px; background: #0f172a; margin-bottom: 2px;"></div>
    <div style="height: 1px; background: #94a3b8; margin-bottom: 12px;"></div>
    <?php if ($kopSubtitle !== ''): ?>
        <div class="text-center mb-2">
            <h4 class="fw-bold mb-1" style="font-size: 12.5pt; text-transform: uppercase; color: #0f172a;"><?php echo htmlspecialchars($kopSubtitle); ?></h4>
        </div>
    <?php endif; ?>
</div>
