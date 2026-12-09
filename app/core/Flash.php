<?php

class Flash {
    /**
     * Mengatur session flash message (teks biasa, otomatis di-escape saat ditampilkan).
     * Mendukung 2 argumen: setFlash($pesan, $tipe)
     * Mendukung 3 argumen: setFlash($judul, $pesan, $tipe)
     */
    public static function setFlash($param1, $param2, $param3 = null)
    {
        if ($param3 !== null) {
            // Dipanggil dengan 3 argumen: setFlash($judul, $pesan, $tipe)
            self::_storeFlash((string)$param1, (string)$param2, (string)$param3, false);
        } else {
            // Dipanggil dengan 2 argumen: setFlash($pesan, $tipe)
            self::_storeFlash('', (string)$param1, (string)$param2, false);
        }
    }

    /**
     * Mengatur session flash message dengan konten HTML terpercaya.
     * Pemanggil wajib memastikan seluruh input dinamis sudah di-escape dengan htmlspecialchars().
     */
    public static function setFlashHtml($pesanHtml, $tipe = 'info', $judul = '')
    {
        self::_storeFlash((string)$judul, (string)$pesanHtml, (string)$tipe, true);
    }

    private static function _storeFlash($judul, $pesan, $tipe, $isHtml)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Whitelist tipe alert Bootstrap untuk mencegah CSS/attribute injection
        $allowedTypes = ['success', 'danger', 'warning', 'info', 'primary', 'secondary', 'light', 'dark'];
        $cleanType = in_array(strtolower(trim($tipe)), $allowedTypes) ? strtolower(trim($tipe)) : 'info';

        $_SESSION['flash'] = [
            'judul'   => $judul,
            'pesan'   => $pesan,
            'tipe'    => $cleanType,
            'is_html' => (bool)$isHtml
        ];
    }

    /**
     * Menampilkan flash message jika ada dan langsung menghapusnya.
     * Menjamin sanitasi htmlspecialchars konsisten pada seluruh output teks biasa.
     */
    public static function flash()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['flash'])) {
            $tipe = htmlspecialchars($_SESSION['flash']['tipe'] ?? 'info', ENT_QUOTES, 'UTF-8');
            $rawPesan = $_SESSION['flash']['pesan'] ?? '';
            $pesan = !empty($_SESSION['flash']['is_html'])
                ? $rawPesan
                : htmlspecialchars($rawPesan, ENT_QUOTES, 'UTF-8');
            $judul = !empty($_SESSION['flash']['judul']) ? htmlspecialchars($_SESSION['flash']['judul'], ENT_QUOTES, 'UTF-8') : '';

            $judulHtml = $judul !== '' ? '<strong>' . $judul . ':</strong> ' : '';

            echo '<div class="alert alert-' . $tipe . ' alert-dismissible fade show shadow-sm" role="alert">
                    ' . $judulHtml . $pesan . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
            // Hapus session setelah ditampilkan
            unset($_SESSION['flash']);
        }
    }
}

