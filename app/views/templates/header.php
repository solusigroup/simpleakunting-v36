<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($data['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?> - SimpleAkunting</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>/css/app.css?v=3.6">
    <link rel="manifest" href="<?php echo BASEURL; ?>/manifest.json?v=3">
    <meta name="theme-color" content="#059669">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SimpleAkunting">
    <link rel="apple-touch-icon" href="<?php echo BASEURL; ?>/img/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="192x192" href="<?php echo BASEURL; ?>/img/icons/icon-192x192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="<?php echo BASEURL; ?>/img/icons/icon-512x512.png">
    <meta name="csrf-token" content="<?php echo Auth::getCsrfToken(); ?>">
    <script>
        window.BASEURL = "<?php echo BASEURL; ?>";
        window.CSRF_TOKEN = "<?php echo Auth::getCsrfToken(); ?>";
    </script>
</head>

<body data-theme="light">

    <?php
    $url_parts = explode('/', trim($_GET['url'] ?? 'home', '/'));
    $current_controller = strtolower($url_parts[0]);

    $master_controllers = ['akun', 'pelanggan', 'pemasok', 'persediaan', 'aset', 'asetbiologis'];
    $transaksi_controllers = ['penjualan', 'pembelian', 'penerimaan', 'pembayaran', 'kas', 'penyesuaian', 'jurnal', 'tutupbuku', 'produksi', 'bom', 'pos'];
    $laporan_controllers = ['laporan', 'analisis'];
    $user = Auth::user();
    $canPos = Auth::hasPermission('trx_pos');
    ?>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="bg-white p-1 rounded-2 shadow-sm d-inline-flex overflow-hidden"
                style="width: 40px; height: 40px;">
                <img src="<?php echo BASEURL; ?>/img/logo_jatim.png" alt="Logo Jatim"
                    class="w-100 h-100 object-fit-contain">
            </div>
            <span class="ms-1">SA v3.6</span>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_controller == 'dashboard') ? 'active' : ''; ?>"
                    href="<?php echo BASEURL; ?>/dashboard">
                    <i class="bi bi-grid-1x2-fill"></i> Dashboard
                </a>
            </li>

            <?php if (Auth::isActuallySuperadmin()): ?>
                <?php if (Auth::isPenyeliaWilayah()): ?>
                <li class="nav-item">
                    <span class="nav-link text-warning-emphasis opacity-75 py-1" style="font-size: 0.8rem;">
                        <i class="bi bi-geo-alt-fill"></i> <?php 
                            $kwNama = Auth::getKlusterWilayahNama();
                            $kwId = Auth::getKlusterWilayahId();
                            if (!$kwNama && $kwId) {
                                require_once APPROOT . '/app/models/KlusterWilayah_model.php';
                                $kwModel = new KlusterWilayah_model(new Database());
                                $kw = $kwModel->getKlusterById($kwId);
                                $kwNama = $kw['nama_kabupaten'] ?? null;
                                if ($kwNama) {
                                    $_SESSION['kluster_wilayah_nama'] = $kwNama;
                                }
                            }
                            echo htmlspecialchars($kwNama ?? ($kwId ? 'Kluster #' . $kwId : 'Tanpa Kluster'));
                        ?>
                    </span>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo (in_array($current_controller, ['tenants', 'central', 'klusterwilayah']) || ($current_controller == 'audit' && $user['tenant_id'] === null)) ? 'active' : ''; ?>"
                        data-bs-toggle="collapse" href="#centralCollapse">
                        <i class="bi bi-shield-lock-fill"></i> Central Admin <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse <?php echo (in_array($current_controller, ['tenants', 'central', 'klusterwilayah']) || ($current_controller == 'audit' && $user['tenant_id'] === null)) ? 'show' : ''; ?>"
                        id="centralCollapse">
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'tenants') ? 'fw-bold text-white' : ''; ?>"
                            href="<?php echo BASEURL; ?>/tenants">
                            <i class="bi bi-buildings"></i> Tenants
                        </a>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'central' && $url_parts[1] == 'users') ? 'fw-bold text-white' : ''; ?>"
                            href="<?php echo BASEURL; ?>/central/users">
                            <i class="bi bi-people"></i> Users Global
                        </a>
                        <?php if (Auth::hasRole('Superadmin')): ?>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'klusterwilayah') ? 'fw-bold text-white' : ''; ?>"
                            href="<?php echo BASEURL; ?>/klusterwilayah">
                            <i class="bi bi-geo-alt"></i> Kluster Wilayah
                        </a>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'central' && $url_parts[1] == 'roles') ? 'fw-bold text-white' : ''; ?>"
                            href="<?php echo BASEURL; ?>/central/roles">
                            <i class="bi bi-key"></i> Roles List
                        </a>
                        <?php endif; ?>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'central' && $url_parts[1] == 'monitoring') ? 'fw-bold text-white' : ''; ?>"
                            href="<?php echo BASEURL; ?>/central/monitoring">
                            <i class="bi bi-activity"></i> Monitoring Transaksi
                        </a>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'central' && $url_parts[1] == 'agregat') ? 'fw-bold text-white' : ''; ?>"
                            href="<?php echo BASEURL; ?>/central/agregat">
                            <i class="bi bi-bar-chart-steps"></i> Laporan Agregat
                        </a>
                        <?php if (Auth::isSuperadmin()): ?>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'audit') ? 'fw-bold text-white' : ''; ?>"
                            href="<?php echo BASEURL; ?>/audit">
                            <i class="bi bi-shield-check"></i> Audit Trail
                        </a>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endif; ?>

            <?php if ($user['tenant_id'] !== null): ?>
                <li class="nav-item mt-3">
                    <small class="text-uppercase px-3 opacity-50 fw-bold" style="font-size: 0.7rem;">Data Master</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_controller == 'pelanggan') ? 'active' : ''; ?>"
                        href="<?php echo BASEURL; ?>/pelanggan">
                        <i class="bi bi-people"></i> Pelanggan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_controller == 'pemasok') ? 'active' : ''; ?>"
                        href="<?php echo BASEURL; ?>/pemasok">
                        <i class="bi bi-truck"></i> Pemasok
                    </a>
                </li>

                <?php if (Auth::hasPermission('master_akun')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'akun') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/akun">
                            <i class="bi bi-journal-text"></i> Bagan Akun
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($user['database_type'] !== 'jasa' && Auth::hasPermission('master_persediaan')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'persediaan') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/persediaan">
                            <i class="bi bi-box-seam"></i> Persediaan
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('master_aset')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'aset') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/aset">
                            <i class="bi bi-building"></i> Aset Tetap
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'asetbiologis') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/asetbiologis">
                            <i class="bi bi-tree"></i> Aset Biologis
                        </a>
                    </li>
                <?php endif; ?>

                <li class="nav-item mt-3">
                    <small class="text-uppercase px-3 opacity-50 fw-bold" style="font-size: 0.7rem;">Operasional</small>
                </li>
                <?php if ($canPos): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_controller == 'pos') ? 'active' : ''; ?>"
                        href="<?php echo BASEURL; ?>/pos">
                        <i class="bi bi-upc-scan"></i> Point of Sales
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo (in_array($current_controller, ['penjualan', 'penerimaan', 'pembelian', 'pembayaran'])) ? 'active' : ''; ?>"
                        data-bs-toggle="collapse" href="#tradeCollapse">
                        <i class="bi bi-cart-check"></i> Perdagangan <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse <?php echo (in_array($current_controller, ['penjualan', 'penerimaan', 'pembelian', 'pembayaran', 'penawaran', 'rfq'])) ? 'show' : ''; ?>"
                        id="tradeCollapse">
                        <?php if (Auth::hasPermission('trx_penjualan')): ?>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'penawaran') ? 'fw-bold text-white' : ''; ?>"
                                href="<?php echo BASEURL; ?>/penawaran">
                                <i class="bi bi-file-earmark-text"></i> Penawaran Harga
                            </a>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'penjualan') ? 'fw-bold text-white' : ''; ?>"
                                href="<?php echo BASEURL; ?>/penjualan">
                                <i class="bi bi-receipt"></i> Penjualan (Faktur)
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::hasPermission('trx_penerimaan')): ?>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'penerimaan') ? 'fw-bold text-white' : ''; ?>"
                                href="<?php echo BASEURL; ?>/penerimaan">
                                <i class="bi bi-cash-stack"></i> Penerimaan Piutang
                            </a>
                        <?php endif; ?>

                        <?php if ($user['database_type'] !== 'jasa'): ?>
                            <hr class="dropdown-divider bg-white opacity-25 mx-4">
                            <?php if (Auth::hasPermission('trx_pembelian')): ?>
                                <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'rfq') ? 'fw-bold text-white' : ''; ?>"
                                    href="<?php echo BASEURL; ?>/rfq">
                                    <i class="bi bi-envelope-paper"></i> Request for Quotation
                                </a>
                                <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'pembelian') ? 'fw-bold text-white' : ''; ?>"
                                    href="<?php echo BASEURL; ?>/pembelian">
                                    <i class="bi bi-bag-check"></i> Pembelian (Faktur)
                                </a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('trx_pembayaran')): ?>
                                <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'pembayaran') ? 'fw-bold text-white' : ''; ?>"
                                    href="<?php echo BASEURL; ?>/pembayaran">
                                    <i class="bi bi-wallet2"></i> Pembayaran Pemasok
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </li>

                <?php if ($user['database_type'] === 'manufaktur'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (in_array($current_controller, ['bom', 'produksi'])) ? 'active' : ''; ?>"
                            data-bs-toggle="collapse" href="#manufCollapse">
                            <i class="bi bi-tools"></i> Manufaktur <i class="bi bi-chevron-down ms-auto"></i>
                        </a>
                        <div class="collapse <?php echo (in_array($current_controller, ['bom', 'produksi'])) ? 'show' : ''; ?>"
                            id="manufCollapse">
                            <?php if (Auth::hasPermission('trx_bom')): ?>
                                <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'bom') ? 'fw-bold text-white' : ''; ?>"
                                    href="<?php echo BASEURL; ?>/bom">
                                    <i class="bi bi-receipt-cutoff"></i> Bill of Materials
                                </a>
                            <?php endif; ?>
                            <?php if (Auth::hasPermission('trx_produksi')): ?>
                                <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'produksi') ? 'fw-bold text-white' : ''; ?>"
                                    href="<?php echo BASEURL; ?>/produksi">
                                    <i class="bi bi-gear-wide-connected"></i> Perintah Produksi
                                </a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endif; ?>

                <li class="nav-item mt-3">
                    <small class="text-uppercase px-3 opacity-50 fw-bold" style="font-size: 0.7rem;">Pembiayaan & Program</small>
                </li>
                <?php if (Auth::hasPermission('menu_programs') || Auth::isAdmin() || Auth::isManager()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'programs') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/programs">
                            <i class="bi bi-gift-fill"></i> Program & Dana
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('menu_units') || Auth::isAdmin() || Auth::isManager()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'units') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/units">
                            <i class="bi bi-diagram-3-fill"></i> Unit Usaha
                        </a>
                    </li>
                <?php endif; ?>

                <!-- Modul Jasa Keuangan (Simpan Pinjam) -->
                <?php if (Auth::hasPermission('menu_simpan_pinjam') || Auth::isAdmin() || Auth::isManager()): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_controller == 'simpanpinjam') ? 'active' : ''; ?>"
                        data-bs-toggle="collapse" href="#spCollapse">
                        <i class="bi bi-wallet2 text-primary"></i> 
                        <span>Simpan Pinjam</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse <?php echo ($current_controller == 'simpanpinjam') ? 'show' : ''; ?>" id="spCollapse">
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'simpanpinjam' && empty($url_parts[1])) ? 'fw-bold text-white' : ''; ?>" 
                            href="<?php echo BASEURL; ?>/simpanpinjam">
                            <i class="bi bi-speedometer2"></i> Dashboard SP
                        </a>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'simpanpinjam' && ($url_parts[1] ?? '') == 'nasabah') ? 'fw-bold text-white' : ''; ?>" 
                            href="<?php echo BASEURL; ?>/simpanpinjam/nasabah">
                            <i class="bi bi-people"></i> Nasabah & Kelompok
                        </a>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'simpanpinjam' && ($url_parts[1] ?? '') == 'simpanan') ? 'fw-bold text-white' : ''; ?>" 
                            href="<?php echo BASEURL; ?>/simpanpinjam/simpanan">
                            <i class="bi bi-piggy-bank"></i> Simpanan
                        </a>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'simpanpinjam' && ($url_parts[1] ?? '') == 'pinjaman') ? 'fw-bold text-white' : ''; ?>" 
                            href="<?php echo BASEURL; ?>/simpanpinjam/pinjaman">
                            <i class="bi bi-credit-card"></i> Pinjaman & Angsuran
                        </a>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'simpanpinjam' && ($url_parts[1] ?? '') == 'laporan_pinjaman') ? 'fw-bold text-white' : ''; ?>" 
                            href="<?php echo BASEURL; ?>/simpanpinjam/laporan_pinjaman">
                            <i class="bi bi-shield-check"></i> Kolektibilitas & NPL
                        </a>
                        <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'simpanpinjam' && ($url_parts[1] ?? '') == 'pengaturan') ? 'fw-bold text-white' : ''; ?>" 
                            href="<?php echo BASEURL; ?>/simpanpinjam/pengaturan">
                            <i class="bi bi-gear"></i> Parameter COA
                        </a>
                    </div>
                </li>
                <?php endif; ?>

                <li class="nav-item mt-3">
                    <small class="text-uppercase px-3 opacity-50 fw-bold" style="font-size: 0.7rem;">Keuangan</small>
                </li>
                <?php if (Auth::hasPermission('trx_kas')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'kas') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/kas">
                            <i class="bi bi-bank"></i> Kas & Bank
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('fin_jurnal')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'jurnal') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/jurnal">
                            <i class="bi bi-vector-pen"></i> Jurnal Umum
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('fin_laporan')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'laporan' || $current_controller == 'audit') ? 'active' : ''; ?>"
                            data-bs-toggle="collapse" href="#laporanCollapse">
                            <i class="bi bi-pie-chart-fill text-info"></i> 
                            <span>Laporan</span>
                            <i class="bi bi-chevron-down ms-auto"></i>
                        </a>
                        <div class="collapse <?php echo ($current_controller == 'laporan' || $current_controller == 'audit') ? 'show' : ''; ?>" id="laporanCollapse">
                            <?php $laporanSub = strtolower($url_parts[1] ?? ''); ?>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'laporan' && !in_array($laporanSub, ['pajak', 'keuanganfiskal', 'audit'], true)) ? 'fw-bold text-white' : ''; ?>" 
                                href="<?php echo BASEURL; ?>/laporan">
                                <i class="bi bi-grid-fill"></i> Pusat Laporan
                            </a>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'laporan' && ($url_parts[1] ?? '') == 'pajak') ? 'fw-bold text-white' : ''; ?>" 
                                href="<?php echo BASEURL; ?>/laporan/pajak">
                                <i class="bi bi-receipt-cutoff text-danger"></i> Laporan Pajak
                            </a>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'laporan' && ($url_parts[1] ?? '') == 'keuanganFiskal') ? 'fw-bold text-white' : ''; ?>" 
                                href="<?php echo BASEURL; ?>/laporan/keuanganFiskal">
                                <i class="bi bi-file-earmark-spreadsheet-fill text-warning"></i> Keuangan Fiskal (1771)
                            </a>
                            <?php if (Auth::canAccessAuditTrail()): ?>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'audit' || ($current_controller == 'laporan' && ($url_parts[1] ?? '') == 'audit')) ? 'fw-bold text-white' : ''; ?>" 
                                href="<?php echo BASEURL; ?>/audit">
                                <i class="bi bi-shield-check text-success"></i> Audit Trail
                            </a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php elseif (Auth::canAccessAuditTrail()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'audit') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/audit">
                            <i class="bi bi-shield-check text-success"></i> Audit Trail
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('fin_tutup_buku') || Auth::isAdmin() || Auth::isManager()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'tutupbuku') ? 'active' : ''; ?>"
                            href="<?php echo BASEURL; ?>/tutupbuku">
                            <i class="bi bi-calendar-check"></i> Tutup Buku
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('fin_laporan') || Auth::isAdmin() || Auth::isManager()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_controller == 'analisis') ? 'active' : ''; ?>"
                            data-bs-toggle="collapse" href="#analisisCollapse">
                            <i class="bi bi-cpu-fill text-info"></i> 
                            <span>Analisa Bisnis</span>
                            <i class="bi bi-chevron-down ms-auto"></i>
                        </a>
                        <div class="collapse <?php echo ($current_controller == 'analisis') ? 'show' : ''; ?>" id="analisisCollapse">
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'analisis' && ($url_parts[1] ?? 'index') == 'index') ? 'fw-bold text-white' : ''; ?>" 
                                href="<?php echo BASEURL; ?>/analisis">
                                <i class="bi bi-speedometer2"></i> Ikhtisar Bisnis
                            </a>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'analisis' && ($url_parts[1] ?? '') == 'anomali') ? 'fw-bold text-white' : ''; ?>" 
                                href="<?php echo BASEURL; ?>/analisis/anomali">
                                <i class="bi bi-exclamation-triangle"></i> Jurnal Anomali
                            </a>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'analisis' && ($url_parts[1] ?? '') == 'tanpaJurnal') ? 'fw-bold text-white' : ''; ?>" 
                                href="<?php echo BASEURL; ?>/analisis/tanpaJurnal">
                                <i class="bi bi-link-45deg"></i> Transaksi Tanpa Jurnal
                            </a>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'analisis' && ($url_parts[1] ?? '') == 'rasio') ? 'fw-bold text-white' : ''; ?>" 
                                href="<?php echo BASEURL; ?>/analisis/rasio">
                                <i class="bi bi-calculator"></i> Rasio Keuangan
                            </a>
                            <a class="nav-link ms-4 py-1 <?php echo ($current_controller == 'analisis' && ($url_parts[1] ?? '') == 'kesehatan') ? 'fw-bold text-white' : ''; ?>" 
                                href="<?php echo BASEURL; ?>/analisis/kesehatan">
                                <i class="bi bi-heart-pulse"></i> Kesehatan Usaha
                            </a>
                        </div>
                    </li>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Menu Bantuan & Edukasi (Selalu Tampil) -->
            <li class="nav-item mt-4 pt-3 border-top border-secondary-subtle">
                <h6 class="sidebar-heading px-3 text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">Pusat
                    Edukasi</h6>
            </li>
            <li class="nav-item">
                <a class="nav-link d-flex align-items-center justify-content-between" href="<?php echo BASEURL; ?>/panduan_pengguna.html" target="_blank">
                    <span><i class="bi bi-book-half"></i> Panduan v3.6</span>
                    <span class="badge bg-danger text-white rounded-pill px-1.5 py-0.5" style="font-size: 0.65rem;">PDF</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-warning d-flex align-items-center justify-content-between" href="<?php echo BASEURL; ?>/flowchart_entry_transaksi.html" target="_blank">
                    <span><i class="bi bi-diagram-3-fill"></i> Flowchart Transaksi</span>
                    <span class="badge bg-danger text-white rounded-pill px-1.5 py-0.5" style="font-size: 0.65rem;">PDF</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-info" href="<?php echo BASEURL; ?>/InfografisSimpleAkuntingUMKM.html"
                    target="_blank">
                    <i class="bi bi-info-square-fill"></i> Infografis BUMDesa
                </a>
            </li>
        </ul>
    </aside>

    <div class="main-wrapper">
        <nav class="navbar navbar-expand-lg topbar sticky-top">
            <div class="container-fluid">
                <button class="btn border-0 me-2" id="sidebar-toggle">
                    <i class="bi bi-list fs-4"></i>
                </button>

                <div class="d-flex align-items-center gap-3">
                    <h5 class="mb-0 fw-bold d-none d-md-block"><?php echo htmlspecialchars($data['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h5>
                    <?php if ($user['impersonating']): ?>
                        <span class="badge bg-warning text-dark rounded-pill px-3 py-2 border-0 shadow-sm animate-pulse">
                            <i class="bi bi-eye-fill me-1"></i> Impersonating: <?php echo htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <a href="<?php echo BASEURL; ?>/central/user_stop_impersonate"
                            class="btn btn-sm btn-outline-danger rounded-pill px-3">
                            <i class="bi bi-x-circle"></i> Stop
                        </a>
                    <?php elseif (!empty($user['tenant_id'])): ?>
                        <span class="tenant-badge">
                            <i class="bi bi-shop me-1"></i>
                            <?php echo htmlspecialchars($user['tenant_name'] ?? 'Tenant: ' . $user['tenant_id'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    <?php else: ?>
                        <span class="badge bg-primary rounded-pill px-3 py-2">
                            <i class="bi bi-shield-check me-1"></i> Central Admin
                        </span>
                    <?php endif; ?>
                </div>

                <ul class="navbar-nav ms-auto align-items-center gap-3">
                    <li class="nav-item">
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 pwa-install-btn d-none align-items-center gap-1 shadow-sm" onclick="window.promptPwaInstall()" title="Pasang Aplikasi SimpleAkunting di Perangkat Anda">
                            <i class="bi bi-download"></i> <span class="d-none d-md-inline">Pasang App</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <div id="theme-toggle">
                            <i class="bi bi-sun-fill fs-5" id="theme-icon"></i>
                        </div>
                    </li>
                    <?php if (Auth::isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#"
                                data-bs-toggle="dropdown">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                    style="width: 32px; height: 32px; font-size: 0.8rem;">
                                    <?php echo htmlspecialchars(strtoupper(substr($user['name'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <span class="fw-medium d-none d-sm-inline"><?php echo htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg p-2">
                                <li><a class="dropdown-item rounded-2" href="<?php echo BASEURL; ?>/perusahaan"><i
                                            class="bi bi-gear me-2"></i> Settings</a></li>
                                <?php if (Auth::isAdmin() || Auth::hasPermission('sys_user_management')): ?>
                                    <li><a class="dropdown-item rounded-2" href="<?php echo BASEURL; ?>/user"><i
                                                class="bi bi-people me-2"></i> User Management</a></li>
                                    <li><a class="dropdown-item rounded-2" href="<?php echo BASEURL; ?>/role"><i
                                                class="bi bi-shield-check me-2"></i> Role Management</a></li>
                                <?php endif; ?>
                                <?php if (Auth::canAccessAuditTrail()): ?>
                                    <li><a class="dropdown-item rounded-2" href="<?php echo BASEURL; ?>/audit"><i
                                                class="bi bi-clock-history me-2"></i> Audit Trail</a></li>
                                <?php endif; ?>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item rounded-2 text-danger"
                                        href="<?php echo BASEURL; ?>/login/logout"><i
                                            class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>

        <main class="p-4">
            <!-- Global Quick Access Bar -->
            <div class="quick-access-bar mb-4 d-none d-md-flex align-items-center gap-2 p-2 bg-white rounded-pill shadow-sm border" style="width: max-content;">
                <div class="px-3 border-end me-1">
                    <small class="fw-bold text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.05em;">Akses Cepat</small>
                </div>
                <?php if ($canPos): ?>
                <a href="<?php echo BASEURL; ?>/pos" class="btn btn-sm btn-light rounded-pill px-3 d-flex align-items-center gap-2 border-0">
                    <i class="bi bi-upc-scan text-indigo"></i> <span class="small fw-medium">POS</span>
                </a>
                <?php endif; ?>
                <a href="<?php echo BASEURL; ?>/kas" class="btn btn-sm btn-light rounded-pill px-3 d-flex align-items-center gap-2 border-0">
                    <i class="bi bi-bank text-primary"></i> <span class="small fw-medium">Kas</span>
                </a>
                <a href="<?php echo BASEURL; ?>/penjualan" class="btn btn-sm btn-light rounded-pill px-3 d-flex align-items-center gap-2 border-0">
                    <i class="bi bi-cart-check text-success"></i> <span class="small fw-medium">Penjualan</span>
                </a>
                <a href="<?php echo BASEURL; ?>/pembelian" class="btn btn-sm btn-light rounded-pill px-3 d-flex align-items-center gap-2 border-0">
                    <i class="bi bi-bag-plus text-danger"></i> <span class="small fw-medium">Pembelian</span>
                </a>
                <a href="<?php echo BASEURL; ?>/laporan" class="btn btn-sm btn-light rounded-pill px-3 d-flex align-items-center gap-2 border-0">
                    <i class="bi bi-pie-chart-fill text-info"></i> <span class="small fw-medium">Laporan</span>
                </a>
                <a href="<?php echo BASEURL; ?>/analisis" class="btn btn-sm btn-light rounded-pill px-3 d-flex align-items-center gap-2 border-0">
                    <i class="bi bi-cpu text-primary"></i> <span class="small fw-medium">Analisa</span>
                </a>
            </div>

            <style>
                .quick-access-bar .btn-light {
                    background-color: transparent;
                    transition: all 0.2s;
                }
                .quick-access-bar .btn-light:hover {
                    background-color: #f8f9fa;
                    transform: translateY(-1px);
                }
                .quick-access-bar .btn-light i {
                    font-size: 1rem;
                }
            </style>
            
            <?php Flash::flash(); ?>