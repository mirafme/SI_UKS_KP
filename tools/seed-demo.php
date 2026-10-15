<?php
declare(strict_types=1);

/**
 * Isi data contoh (dummy) untuk demo dashboard.
 *
 * Contoh pemakaian (dari folder root proyek):
 *   php tools/seed-demo.php
 *   php tools/seed-demo.php --dry-run
 *
 * Sifat: idempoten. Baris demo lama dibersihkan lebih dulu, jadi skrip ini
 * aman dijalankan berulang kali tanpa menggandakan data.
 *
 * CATATAN: data contoh HANYA untuk pengembangan/demo. Bersihkan dengan
 *   php tools/hapus-demo.php
 * sebelum aplikasi dipakai untuk data sungguhan.
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/src/helpers.php';
require BASE_PATH . '/src/Database.php';
require BASE_PATH . '/src/DemoSeed.php';

date_default_timezone_set((string) config('timezone', 'Asia/Jakarta'));

$args   = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);

if ($dryRun) {
    fwrite(STDOUT, "[mode uji] Tidak ada perubahan yang disimpan.\n\n");
}

try {
    $pdo    = Database::pdo();
    $hasil  = DemoSeed::jalankan($pdo, $dryRun);

    fwrite(STDOUT, 'Hari ini   : ' . date('Y-m-d') . "\n\n");

    if ($dryRun) {
        $total = count(DemoSeed::entri());
        $lewat = count($hasil['dilewati']);

        fwrite(STDOUT, 'Rencana    : ' . $total . " layanan contoh\n");
        fwrite(STDOUT, 'Siswa ok   : ' . ($total - $lewat) . "\n");

        if ($lewat > 0) {
            fwrite(STDOUT, 'NISN hilang: ' . implode(', ', $hasil['dilewati']) . "\n");
        }

        exit(0);
    }

    fwrite(STDOUT, 'Dibersihkan dulu : ' . $hasil['dihapus'] . " layanan demo lama\n");
    fwrite(STDOUT, 'Layanan dibuat   : ' . $hasil['layanan'] . "\n");
    fwrite(STDOUT, 'Relasi tindakan  : ' . $hasil['tindakan'] . "\n");
    fwrite(STDOUT, 'Relasi obat      : ' . $hasil['obat'] . "\n");

    if ($hasil['dilewati'] !== []) {
        fwrite(STDOUT, 'Dilewati (NISN tidak ada): ' . implode(', ', $hasil['dilewati']) . "\n");
    }

    $total    = (int) $pdo->query('SELECT COUNT(*) FROM `layanan`')->fetchColumn();
    $hariIni  = (int) $pdo->query(
        "SELECT COUNT(*) FROM `layanan` WHERE `void` = 0 AND `tanggal_layanan` = CURDATE()"
    )->fetchColumn();

    fwrite(STDOUT, "\nTotal layanan di basis data : {$total}\n");
    fwrite(STDOUT, "Kunjungan hari ini          : {$hariIni}\n");
    fwrite(STDOUT, "\nSelesai. Hapus dengan: php tools/hapus-demo.php\n");
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . "\n");
    exit(1);
}
