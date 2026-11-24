<?php
declare(strict_types=1);

/**
 * Isi data contoh (dummy) untuk demo Dashboard dan Analitik.
 *
 * Contoh pemakaian (dari folder root proyek):
 *   php tools/seed-demo.php
 *   php tools/seed-demo.php --dry-run
 *   php tools/seed-demo.php --izinkan-campur
 *
 * Sifat: idempoten. Baris demo lama dibersihkan lebih dulu, jadi skrip ini
 * aman dijalankan berulang kali tanpa menggandakan data.
 *
 * CATATAN: data contoh HANYA untuk pengembangan/demo. Bersihkan dengan
 *   php tools/hapus-demo.php
 * sebelum aplikasi dipakai untuk data sungguhan.
 *
 * Pengaman: skrip menolak berjalan bila sudah ada layanan NON-demo. Pakai
 * --izinkan-campur hanya bila memang ingin mencampur data demo dengan data
 * lain (mis. pada basis data uji).
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/src/helpers.php';
require BASE_PATH . '/src/Database.php';
require BASE_PATH . '/src/DemoSeed.php';

date_default_timezone_set((string) config('timezone', 'Asia/Jakarta'));

$args          = array_slice($argv, 1);
$dryRun        = in_array('--dry-run', $args, true);
$izinkanCampur = in_array('--izinkan-campur', $args, true);

if ($dryRun) {
    fwrite(STDOUT, "[mode uji] Tidak ada perubahan yang disimpan.\n\n");
}

try {
    $pdo   = Database::pdo();
    $hasil = DemoSeed::jalankan($pdo, $dryRun, $izinkanCampur);

    fwrite(STDOUT, 'Hari ini   : ' . date('Y-m-d') . "\n\n");

    if ($dryRun) {
        fwrite(STDOUT, 'Rencana    : ' . $hasil['layanan'] . " layanan contoh (sekitar 13 bulan)\n");
        fwrite(STDOUT, 'Void       : ' . $hasil['void'] . " baris (sekitar 2%)\n");
        fwrite(STDOUT, 'Ditutup    : ' . $hasil['ditutup'] . " kasus\n");
        fwrite(STDOUT, 'Tindakan   : ' . $hasil['tindakan'] . " relasi\n");
        fwrite(STDOUT, 'Obat       : ' . $hasil['obat'] . " relasi\n");
        fwrite(STDOUT, 'Gejala     : ' . $hasil['gejala'] . " relasi\n");

        if ($hasil['dilewati'] !== []) {
            fwrite(STDOUT, 'NISN hilang: ' . implode(', ', $hasil['dilewati']) . "\n");
        }

        exit(0);
    }

    fwrite(STDOUT, 'Dibersihkan dulu : ' . $hasil['dihapus'] . " layanan demo lama\n");
    fwrite(STDOUT, 'Layanan dibuat   : ' . $hasil['layanan'] . " (void: " . $hasil['void'] . ")\n");
    fwrite(STDOUT, 'Kasus ditutup    : ' . $hasil['ditutup'] . "\n");
    fwrite(STDOUT, 'Relasi tindakan  : ' . $hasil['tindakan'] . "\n");
    fwrite(STDOUT, 'Relasi obat      : ' . $hasil['obat'] . "\n");
    fwrite(STDOUT, 'Relasi gejala    : ' . $hasil['gejala'] . "\n");
    fwrite(STDOUT, 'Peristiwa kasus  : ' . $hasil['peristiwa'] . "\n");

    if ($hasil['dilewati'] !== []) {
        fwrite(STDOUT, 'Dilewati (NISN tidak ada): ' . implode(', ', $hasil['dilewati']) . "\n");
    }

    $total   = (int) $pdo->query('SELECT COUNT(*) FROM `layanan`')->fetchColumn();
    $hariIni = (int) $pdo->query(
        "SELECT COUNT(*) FROM `layanan` WHERE `void` = 0 AND `tanggal_layanan` = CURDATE()"
    )->fetchColumn();
    $rentang = $pdo->query(
        'SELECT MIN(`tanggal_layanan`) AS awal, MAX(`tanggal_layanan`) AS akhir FROM `layanan` WHERE `void` = 0'
    )->fetch();

    fwrite(STDOUT, "\nTotal layanan di basis data : {$total}\n");
    fwrite(STDOUT, 'Rentang tanggal             : ' . ($rentang['awal'] ?? '-') . ' s/d ' . ($rentang['akhir'] ?? '-') . "\n");
    fwrite(STDOUT, "Kunjungan hari ini          : {$hariIni}\n");
    fwrite(STDOUT, "\nSelesai. Hapus dengan: php tools/hapus-demo.php\n");
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . "\n");
    exit(1);
}
