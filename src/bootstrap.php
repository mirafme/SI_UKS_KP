<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Bootstrap aplikasi
|--------------------------------------------------------------------------
| Titik awal bersama: konstanta, helper, kelas inti, sesi, dan runtime.
*/

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/src/helpers.php';
require BASE_PATH . '/src/Icons.php';
require BASE_PATH . '/src/Database.php';
require BASE_PATH . '/src/Auth.php';
require BASE_PATH . '/src/Chart.php';
require BASE_PATH . '/src/Dashboard.php';
require BASE_PATH . '/src/Analitik.php';
require BASE_PATH . '/src/Laporan.php';
require BASE_PATH . '/src/LaporanHarian.php';
require BASE_PATH . '/src/Presensi.php';
require BASE_PATH . '/src/Ekspor.php';
require BASE_PATH . '/src/Siswa.php';
require BASE_PATH . '/src/Layanan.php';
require BASE_PATH . '/src/Master.php';
require BASE_PATH . '/src/Akun.php';

date_default_timezone_set((string) config('timezone', 'Asia/Jakarta'));

/*
 |--------------------------------------------------------------------------
 | Kesiapan produksi
 |--------------------------------------------------------------------------
 | Aplikasi ini dipakai di komputer UKS lewat jaringan lokal, bukan hosting
 | terbuka. Meski begitu, galat PHP tidak boleh tampil ke layar pengguna:
 | pesan galat bisa memuat lokasi berkas dan nama tabel basis data.
 |
 | Setel 'debug' => true di config/config.php hanya saat sedang menelusuri
 | masalah di komputer pengembang.
 */
$debug = (bool) config('debug', false);

error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('display_errors', $debug ? '1' : '0');

/*
 | Header keamanan dipasang di PHP, bukan hanya di .htaccess, supaya tetap
 | berlaku saat dijalankan dengan `php -S` (yang mengabaikan .htaccess).
 */
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: frame-ancestors 'none'");
}

/*
 | Penangan galat: catat ke log server, tampilkan halaman yang rapi.
 | Tidak dipasang saat 'debug' aktif, supaya pesan asli PHP tetap terlihat.
 */
if (!$debug) {
    $halamanGalat = static function (string $ringkas): void {
        error_log('SI UKS: ' . $ringkas);

        if (headers_sent()) {
            return;
        }

        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');

        echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Terjadi kesalahan | ' . e((string) config('app_name')) . '</title>'
            . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;'
            . 'justify-content:center;background:#F6F9F5;color:#1F2E2B;'
            . 'font-family:system-ui,Arial,sans-serif}.k{max-width:34rem;padding:2rem;text-align:center}'
            . 'h1{font-size:1.25rem;margin:0 0 .5rem}p{margin:.25rem 0;color:#6F746C}'
            . 'a{color:#264541;font-weight:600}</style></head><body><div class="k">'
            . '<h1>Aplikasi mengalami gangguan</h1>'
            . '<p>Permintaan Anda tidak dapat diproses saat ini. Silakan coba lagi.</p>'
            . '<p>Bila masalah berulang, hubungi Kepala UKS.</p>'
            . '<p><a href="/">Kembali ke halaman masuk</a></p>'
            . '</div></body></html>';

        exit;
    };

    set_exception_handler(static function (Throwable $e) use ($halamanGalat): void {
        $halamanGalat(get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    });

    register_shutdown_function(static function () use ($halamanGalat): void {
        $galat = error_get_last();

        if ($galat === null || !in_array($galat['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }

        $halamanGalat('Fatal: ' . $galat['message'] . ' @ ' . $galat['file'] . ':' . $galat['line']);
    });
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/*
 | Keluar otomatis setelah 30 menit tanpa aktivitas.
 */
$idleLimitSeconds = 30 * 60;

if (isset($_SESSION['user'], $_SESSION['last_activity'])
    && (time() - (int) $_SESSION['last_activity']) > $idleLimitSeconds) {
    unset($_SESSION['user'], $_SESSION['last_activity']);
    flash('Sesi Anda berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
}

if (isset($_SESSION['user'])) {
    $_SESSION['last_activity'] = time();
}
