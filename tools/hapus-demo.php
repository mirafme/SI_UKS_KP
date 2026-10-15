<?php
declare(strict_types=1);

/**
 * Hapus data contoh (dummy) yang dibuat tools/seed-demo.php.
 *
 * Contoh pemakaian (dari folder root proyek):
 *   php tools/hapus-demo.php
 *
 * Hanya menghapus baris yang tercatat di tabel pembukuan `_seed_demo`.
 * Data layanan sungguhan tidak disentuh.
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/src/helpers.php';
require BASE_PATH . '/src/Database.php';
require BASE_PATH . '/src/DemoSeed.php';

date_default_timezone_set((string) config('timezone', 'Asia/Jakarta'));

try {
    $pdo    = Database::pdo();
    $hapus  = DemoSeed::bersihkan($pdo);

    fwrite(STDOUT, 'Layanan demo dihapus : ' . $hapus . "\n");

    $sisa = (int) $pdo->query('SELECT COUNT(*) FROM `layanan`')->fetchColumn();
    fwrite(STDOUT, 'Sisa layanan di basis data : ' . $sisa . "\n");

    if ($hapus === 0) {
        fwrite(STDOUT, "Tidak ada data demo yang tercatat.\n");
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . "\n");
    exit(1);
}
