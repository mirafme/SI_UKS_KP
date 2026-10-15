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
require BASE_PATH . '/src/Laporan.php';
require BASE_PATH . '/src/Ekspor.php';
require BASE_PATH . '/src/Siswa.php';
require BASE_PATH . '/src/Layanan.php';

date_default_timezone_set((string) config('timezone', 'Asia/Jakarta'));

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
