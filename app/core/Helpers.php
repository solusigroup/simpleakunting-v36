<?php

/**
 * Helper Terbilang Bahasa Indonesia
 */
function terbilang($angka) {
    $angka = (int)abs($angka);
    $baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    $terbilang = '';

    if ($angka < 12) {
        $terbilang = ' ' . $baca[$angka];
    } elseif ($angka < 20) {
        $terbilang = terbilang($angka - 10) . ' Belas';
    } elseif ($angka < 100) {
        $terbilang = terbilang(intdiv($angka, 10)) . ' Puluh ' . terbilang($angka % 10);
    } elseif ($angka < 200) {
        $terbilang = ' Seratus ' . terbilang($angka - 100);
    } elseif ($angka < 1000) {
        $terbilang = terbilang(intdiv($angka, 100)) . ' Ratus ' . terbilang($angka % 100);
    } elseif ($angka < 2000) {
        $terbilang = ' Seribu ' . terbilang($angka - 1000);
    } elseif ($angka < 1000000) {
        $terbilang = terbilang(intdiv($angka, 1000)) . ' Ribu ' . terbilang($angka % 1000);
    } elseif ($angka < 1000000000) {
        $terbilang = terbilang(intdiv($angka, 1000000)) . ' Juta ' . terbilang($angka % 1000000);
    } elseif ($angka < 1000000000000) {
        $terbilang = terbilang(intdiv($angka, 1000000000)) . ' Miliar ' . terbilang($angka % 1000000000);
    } elseif ($angka < 1000000000000000) {
        $terbilang = terbilang(intdiv($angka, 1000000000000)) . ' Triliun ' . terbilang($angka % 1000000000000);
    }

    return preg_replace('/\s+/', ' ', trim($terbilang));
}

function terbilang_rupiah($angka) {
    $num = (float)$angka;
    if ($num == 0) return 'Nol Rupiah';
    $prefix = ($num < 0) ? 'Minus ' : '';
    return $prefix . trim(terbilang(abs($num))) . ' Rupiah';
}

/**
 * Format Tanggal Indonesia
 */
function tanggal_indo($tanggal, $cetak_hari = false) {
    if (empty($tanggal) || $tanggal === '0000-00-00') return '-';
    $hari = [
        1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'
    ];
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $timestamp = strtotime($tanggal);
    if (!$timestamp) return $tanggal;
    
    $tgl = date('d', $timestamp);
    $bln = $bulan[(int)date('m', $timestamp)];
    $thn = date('Y', $timestamp);
    
    $hasil = "$tgl $bln $thn";
    if ($cetak_hari) {
        $nama_hari = $hari[(int)date('N', $timestamp)];
        $hasil = "$nama_hari, $hasil";
    }
    return $hasil;
}

/**
 * Format Rupiah Standar
 */
function format_rupiah($angka, $desimal = 0) {
    return 'Rp ' . number_format((float)$angka, $desimal, ',', '.');
}

/**
 * Format Angka Gaya Indonesia
 * - Pemisah ribuan: titik (.)
 * - Pemisah desimal: koma (,)
 * - Menghilangkan angka nol yang tidak dibutuhkan di belakang koma (contoh: 3 -> "3", 1000 -> "1.000", 3.5 -> "3,5", 1250.75 -> "1.250,75")
 */
function format_angka($angka, $max_desimal = 4) {
    if ($angka === null || $angka === '') return '0';
    $num = round((float)$angka, $max_desimal);
    if (round($num) == $num) {
        return number_format($num, 0, ',', '.');
    }
    $formatted = number_format($num, $max_desimal, ',', '.');
    return rtrim(rtrim($formatted, '0'), ',');
}

/**
 * Format Kuantitas + Satuan Gaya Indonesia
 * Contoh: format_kuantitas(3, 'Ekor') -> "3 Ekor"
 * Contoh: format_kuantitas(1250.5, 'Kg') -> "1.250,5 Kg"
 */
function format_kuantitas($angka, $satuan = '') {
    $hasil = format_angka($angka);
    if (!empty($satuan)) {
        $hasil .= ' ' . trim($satuan);
    }
    return $hasil;
}

/**
 * Mendapatkan token CSRF saat ini
 */
function csrf_token() {
    return Auth::getCsrfToken();
}

/**
 * Menghasilkan input hidden CSRF untuk form HTML
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(Auth::getCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Menormalkan metadata perusahaan (Nama Perusahaan & Logo Perusahaan) untuk semua halaman Cetak dan PDF.
 */
function get_perusahaan_print_info($perusahaan = null, $kotaOverride = null) {
    $c = is_array($perusahaan) ? $perusahaan : [];

    $nama = trim((string)($c['nama_perusahaan'] ?? ''));
    if ($nama === '' || $nama === '(Perusahaan Belum Diatur)') {
        $tenantName = (class_exists('Auth') && is_array(Auth::user())) ? trim((string)(Auth::user()['tenant_name'] ?? '')) : '';
        $nama = ($tenantName !== '') ? $tenantName : 'Nama Perusahaan';
    }

    $jenisUsaha = trim((string)($c['jenis_usaha'] ?? ''));
    if ($jenisUsaha === '') {
        $jenisUsaha = 'Sistem Informasi Akuntansi & Tata Kelola Keuangan';
    }

    $alamat = trim((string)($c['alamat'] ?? ''));
    if ($alamat === '') {
        $alamat = '-';
    }

    $telepon = trim((string)($c['telepon'] ?? ''));
    $email = trim((string)($c['email'] ?? ''));
    $npwp = trim((string)($c['npwp'] ?? ''));

    $kota = trim((string)($kotaOverride ?? ''));
    if ($kota === '') {
        $kota = trim((string)($c['kota_laporan'] ?? ''));
    }

    $rawLogo = trim((string)($c['path_logo'] ?? ''));
    $logoUrl = '';
    $logoDataUri = '';

    if ($rawLogo !== '' && strpos($rawLogo, '..') === false) {
        if (preg_match('#^(https?://|data:)#i', $rawLogo)) {
            $logoUrl = $rawLogo;
        } else {
            $cleanPath = ltrim(preg_replace('#^\./+#', '', str_replace('\\', '/', $rawLogo)), '/');
            $relFromPublic = (strpos($cleanPath, 'public/') === 0) ? substr($cleanPath, 7) : $cleanPath;

            $diskCandidates = [];
            $cwd = getcwd();
            if ($cwd) {
                $diskCandidates[] = rtrim($cwd, '/') . '/' . $cleanPath;
                $diskCandidates[] = rtrim($cwd, '/') . '/' . $relFromPublic;
            }
            if (!empty($_SERVER['DOCUMENT_ROOT'])) {
                $docRoot = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
                $diskCandidates[] = $docRoot . '/' . $cleanPath;
                $diskCandidates[] = $docRoot . '/' . $relFromPublic;
            }
            $diskCandidates[] = APPROOT . '/public/' . $relFromPublic;
            $diskCandidates[] = APPROOT . '/public/' . $cleanPath;
            $diskCandidates[] = APPROOT . '/' . $cleanPath;

            // Tentukan URL publik sama persis seperti di Pengaturan Perusahaan
            $urlPath = $cleanPath;
            if (strpos($cleanPath, 'public/') === 0 && !is_file(APPROOT . '/public/' . $cleanPath) && is_file(APPROOT . '/public/' . $relFromPublic)) {
                $urlPath = $relFromPublic;
            }
            $logoUrl = rtrim((string)BASEURL, '/') . '/' . $urlPath;

            foreach (array_unique($diskCandidates) as $candidate) {
                if ($candidate !== '' && @is_file($candidate)) {
                    $mime = function_exists('mime_content_type') ? (@mime_content_type($candidate) ?: 'image/png') : 'image/png';
                    $bytes = @file_get_contents($candidate);
                    if ($bytes !== false) {
                        $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($bytes);
                    }
                    break;
                }
            }
        }
    }

    return [
        'nama'          => $nama,
        'jenis_usaha'   => $jenisUsaha,
        'alamat'        => $alamat,
        'telepon'       => $telepon,
        'email'         => $email,
        'npwp'          => $npwp,
        'kota'          => $kota,
        'logo_url'      => $logoUrl,
        'logo_data_uri' => $logoDataUri,
        'has_logo'      => $logoUrl !== '',
    ];
}




