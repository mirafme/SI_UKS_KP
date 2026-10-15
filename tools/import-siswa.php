<?php
declare(strict_types=1);

/**
 * Impor data siswa dari berkas .xlsx (jalur terkontrol).
 *
 * Contoh pemakaian (dari folder root proyek):
 *   php tools/import-siswa.php "DATA/BERSIH.xlsx"
 *   php tools/import-siswa.php --dry-run "DATA/BERSIH.xlsx"
 *
 * Sifat: idempoten. NISN yang sudah ada di basis data dilewati, tidak dobel.
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/src/helpers.php';
require BASE_PATH . '/src/Database.php';
require BASE_PATH . '/src/Xlsx.php';
require BASE_PATH . '/src/SiswaImport.php';

$args   = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);

$files = array_values(array_filter(
    $args,
    static fn (string $arg): bool => !str_starts_with($arg, '--')
));

if ($files === []) {
    fwrite(STDERR, "Gunakan: php tools/import-siswa.php [--dry-run] <berkas.xlsx> ...\n\n");
    fwrite(STDERR, "Berkas .xlsx yang tersedia di folder DATA:\n");

    foreach (glob(BASE_PATH . '/DATA/*.xlsx') ?: [] as $found) {
        fwrite(STDERR, '  - ' . basename($found) . "\n");
    }

    exit(1);
}

if ($dryRun) {
    fwrite(STDOUT, "[mode uji] Tidak ada perubahan yang disimpan.\n\n");
}

$totalBaru     = 0;
$totalDilewati = 0;
$totalTidakSah = 0;

foreach ($files as $file) {
    $path = str_starts_with($file, '/') || preg_match('/^[A-Za-z]:/', $file) === 1
        ? $file
        : BASE_PATH . '/' . ltrim($file, '/\\');

    fwrite(STDOUT, "== {$file} ==\n");

    try {
        $sheets = Xlsx::readSheets($path);
    } catch (Throwable $e) {
        fwrite(STDERR, '  GAGAL: ' . $e->getMessage() . "\n\n");
        continue;
    }

    foreach ($sheets as $name => $rows) {
        if ($rows !== []) {
            fwrite(STDOUT, "  sheet '{$name}': " . count($rows) . " baris\n");
        }
    }

    $hasil   = SiswaImport::extract($sheets);
    $records = $hasil['records'];
    $tidakSah = $hasil['dilewati'];

    fwrite(STDOUT, '  data sah: ' . count($records) . ', tidak sah/dilewati: ' . count($tidakSah) . "\n");

    if ($records !== []) {
        $perKelas = [];
        foreach ($records as $record) {
            $perKelas[$record['kelas']] = ($perKelas[$record['kelas']] ?? 0) + 1;
        }
        ksort($perKelas);

        $ringkas = [];
        foreach ($perKelas as $kelas => $jumlah) {
            $ringkas[] = "{$kelas}={$jumlah}";
        }
        fwrite(STDOUT, '  per kelas: ' . implode(', ', $ringkas) . "\n");
    }

    foreach ($tidakSah as $item) {
        fwrite(STDOUT, "    - dilewati ({$item['alasan']}) [{$item['sheet']}] {$item['nisn']} {$item['nama']}\n");
    }

    try {
        $simpan = SiswaImport::save($records, $dryRun);
    } catch (Throwable $e) {
        fwrite(STDERR, '  GAGAL menyimpan: ' . $e->getMessage() . "\n\n");
        continue;
    }

    fwrite(STDOUT, '  -> tersimpan: ' . $simpan['baru'] . ', sudah ada: ' . $simpan['dilewati'] . "\n\n");

    $totalBaru     += $simpan['baru'];
    $totalDilewati += $simpan['dilewati'];
    $totalTidakSah += count($tidakSah);
}

fwrite(STDOUT, "Ringkasan\n");
fwrite(STDOUT, "  siswa baru    : {$totalBaru}\n");
fwrite(STDOUT, "  sudah ada     : {$totalDilewati}\n");
fwrite(STDOUT, "  tidak sah     : {$totalTidakSah}\n");

if (!$dryRun) {
    try {
        $jumlah = (int) Database::pdo()->query('SELECT COUNT(*) FROM siswa')->fetchColumn();
        $terverifikasi = (int) Database::pdo()->query('SELECT COUNT(*) FROM siswa WHERE terverifikasi = 1')->fetchColumn();

        fwrite(STDOUT, "  total di basis data: {$jumlah} (terverifikasi: {$terverifikasi})\n");
    } catch (Throwable $e) {
        fwrite(STDERR, '  (gagal menghitung total: ' . $e->getMessage() . ")\n");
    }
}
