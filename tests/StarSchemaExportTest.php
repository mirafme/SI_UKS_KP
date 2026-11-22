<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$cek = static function (bool $benar, string $kasus): void {
    if (!$benar) {
        throw new RuntimeException('Gagal: ' . $kasus);
    }
};

$layanan = [
    [
        'id' => 101,
        'tanggal_layanan' => '2026-07-01',
        'siswa_id' => 7,
        'kategori_keluhan_id' => 2,
        'kategori' => 'Demam',
        'status' => 'di_uks',
        'kelas_saat_itu' => '7A',
        'kelas' => '7A',
        'suhu' => '38.0',
        'void_pada' => null,
        'nama' => 'Siswa Contoh',
        'terverifikasi' => 1,
        'nisn' => '0001234567',
        'keluhan' => 'teks pribadi tidak diekspor',
    ],
    [
        'id' => 102,
        'tanggal_layanan' => '2026-07-02',
        'siswa_id' => 7,
        'kategori_keluhan_id' => null,
        'kategori' => null,
        'status' => null,
        'kelas_saat_itu' => '7B',
        'kelas' => '7B',
        'suhu' => null,
        'void_pada' => null,
        'nama' => 'Siswa Contoh',
        'terverifikasi' => 1,
        'nisn' => '0001234567',
        'keluhan' => null,
    ],
];

$data = [
    'layanan' => $layanan,
    'pembatalan' => [[
        'id' => 103,
        'tanggal_layanan' => '2026-07-03',
        'siswa_id' => 8,
        'kategori_keluhan_id' => 3,
        'kategori' => 'Batuk',
        'status' => 'dirujuk',
        'kelas_saat_itu' => '8A',
        'kelas' => '8A',
        'suhu' => '37.0',
        'void_pada' => '2026-07-03 10:00:00',
        'nama' => 'Siswa Batal',
        'terverifikasi' => 0,
        'alasan_void' => 'alasan audit',
        'void_oleh' => 'Kepala UKS',
    ]],
    'obat' => [
        ['layanan_id' => 101, 'obat_id' => 4, 'siswa_id' => 7, 'tanggal_layanan' => '2026-07-01', 'nama' => 'Obat A', 'dosis' => '1 tablet'],
        ['layanan_id' => 101, 'obat_id' => 5, 'siswa_id' => 7, 'tanggal_layanan' => '2026-07-01', 'nama' => 'Obat B', 'dosis' => null],
    ],
    'tindakan' => [
        ['layanan_id' => 101, 'tindakan_id' => 9, 'siswa_id' => 7, 'tanggal_layanan' => '2026-07-01', 'nama' => 'Kompres'],
        ['layanan_id' => 101, 'tindakan_id' => 10, 'siswa_id' => 7, 'tanggal_layanan' => '2026-07-01', 'nama' => 'Istirahat'],
        ['layanan_id' => 102, 'tindakan_id' => 9, 'siswa_id' => 7, 'tanggal_layanan' => '2026-07-02', 'nama' => 'Kompres'],
    ],
    'kolom_obat' => 2,
    'kolom_tindakan' => 2,
];
$periode = [
    'awal' => '2026-07-01',
    'akhir' => '2026-07-03',
    'label' => 'Juli 2026',
    'label_berkas' => '2026-07',
];

$arsipLama = Ekspor::zipAnalitik($data, $periode);
$cek(str_starts_with($arsipLama, 'PK'), 'CSV analitik lama tetap menghasilkan ZIP');
$jalurLama = tempnam(sys_get_temp_dir(), 'uks-legacy-test-');
if ($jalurLama === false) {
    throw new RuntimeException('Gagal membuat berkas uji legacy.');
}
try {
    file_put_contents($jalurLama, $arsipLama);
    $zipLama = new ZipArchive();
    if ($zipLama->open($jalurLama) !== true) {
        throw new RuntimeException('Gagal membuka arsip CSV legacy.');
    }
    $cek($zipLama->locateName('layanan-2026-07.csv') !== false, 'nama CSV lama tetap tersedia');
    $cek($zipLama->locateName('pembatalan-2026-07.csv') !== false, 'detail pembatalan lama tetap tersedia');
    $zipLama->close();
} finally {
    unlink($jalurLama);
}

$isiZip = Ekspor::zipStarSchema($data, $periode);
$jalurZip = tempnam(sys_get_temp_dir(), 'uks-star-test-');
if ($jalurZip === false) {
    throw new RuntimeException('Gagal membuat berkas uji sementara.');
}

try {
    file_put_contents($jalurZip, $isiZip);
    $zip = new ZipArchive();
    if ($zip->open($jalurZip) !== true) {
        throw new RuntimeException('Gagal membuka arsip hasil uji.');
    }

    $namaFile = [
        'FACT_KUNJUNGAN-2026-07.csv',
        'FACT_PEMBERIAN_OBAT-2026-07.csv',
        'FACT_TINDAKAN-2026-07.csv',
        'DIM_WAKTU-2026-07.csv',
        'DIM_SISWA-2026-07.csv',
        'DIM_KATEGORI_KELUHAN-2026-07.csv',
        'DIM_STATUS-2026-07.csv',
        'DIM_OBAT-2026-07.csv',
        'DIM_TINDAKAN-2026-07.csv',
        'KAMUS_DATA.txt',
    ];
    foreach ($namaFile as $nama) {
        $cek($zip->locateName($nama) !== false, 'arsip berisi ' . $nama);
    }

    $bacaCsv = static function (ZipArchive $zip, string $nama): array {
        $teks = $zip->getFromName($nama);
        if ($teks === false) {
            throw new RuntimeException('CSV tidak ditemukan: ' . $nama);
        }
        $aliran = fopen('php://temp', 'r+');
        if ($aliran === false) {
            throw new RuntimeException('Gagal membuka CSV sementara.');
        }
        fwrite($aliran, $teks);
        rewind($aliran);
        $header = fgetcsv($aliran, null, ',', '"', '');
        $baris = [];
        while (($nilai = fgetcsv($aliran, null, ',', '"', '')) !== false) {
            $baris[] = array_combine($header, $nilai);
        }
        fclose($aliran);

        return $baris;
    };

    $factKunjungan = $bacaCsv($zip, $namaFile[0]);
    $factObat = $bacaCsv($zip, $namaFile[1]);
    $factTindakan = $bacaCsv($zip, $namaFile[2]);
    $waktu = $bacaCsv($zip, $namaFile[3]);
    $dimSiswa = $bacaCsv($zip, $namaFile[4]);
    $dimKategori = $bacaCsv($zip, $namaFile[5]);
    $dimStatus = $bacaCsv($zip, $namaFile[6]);
    $dimObat = $bacaCsv($zip, $namaFile[7]);
    $dimTindakan = $bacaCsv($zip, $namaFile[8]);
    $kamus = $zip->getFromName('KAMUS_DATA.txt');
    $zip->close();
} finally {
    unlink($jalurZip);
}

$cek(count($factKunjungan) === 3, 'satu baris per layanan termasuk void');
$cek(array_sum(array_map(static fn (array $r): int => (int) $r['jumlah_kunjungan_sah'], $factKunjungan)) === 2, 'layanan void tidak ikut total sah');
$cek(count(array_unique(array_column($factKunjungan, 'id_layanan'))) === 3, 'primary key fact kunjungan unik');
$cek(count($factObat) === 2 && count($factTindakan) === 3, 'grain relasi obat dan tindakan terpisah');
$cek(count(array_unique(array_map(static fn (array $r): string => $r['id_layanan'] . ':' . $r['obat_id'], $factObat))) === 2, 'primary key gabungan fact obat unik');
$cek(count(array_unique(array_map(static fn (array $r): string => $r['id_layanan'] . ':' . $r['tindakan_id'], $factTindakan))) === 3, 'primary key gabungan fact tindakan unik');
$cek(count($waktu) === 3 && $waktu[0]['tanggal'] === '2026-07-01' && $waktu[2]['tanggal'] === '2026-07-03', 'dimensi waktu mencakup semua tanggal periode');
$cek($waktu[0]['nama_hari'] === 'Rabu' && $waktu[0]['semester'] === 'ganjil', 'atribut kalender mengikuti hari dan semester');
$cek(count($dimSiswa) === 2, 'siswa quick-add tetap dapat dihubungkan lewat siswa_id');
$cek($factKunjungan[0]['kelas_saat_itu'] === '7A' && $factKunjungan[0]['kelas_sumber'] === 'historis', 'kelas historis dipertahankan');
$cek($factKunjungan[1]['status_code'] === 'di_uks' && $factKunjungan[1]['kategori_keluhan_id'] === '0', 'status dan kategori kosong ditangani konsisten');
$cek($factKunjungan[1]['suhu_c'] === '', 'nilai suhu NULL dikirim sebagai sel kosong');
$cek($factKunjungan[2]['is_void'] === '1' && $factKunjungan[2]['void_pada'] === '2026-07-03 10:00:00', 'baris void mempertahankan status pembatalan');
$cek(in_array('0', array_column($dimKategori, 'kategori_keluhan_id'), true), 'kategori kosong memiliki anggota unknown');
$cek(in_array('di_uks', array_column($dimStatus, 'status_code'), true), 'status kosong dinormalisasi ke di_uks');
$cek(count($dimObat) === 2 && count($dimTindakan) === 2, 'dimensi obat/tindakan hanya memuat anggota yang digunakan fact');
$cek(!in_array('nisn', array_keys($factKunjungan[0]), true), 'NISN tidak diekspor');
$cek(!in_array('keluhan', array_keys($factKunjungan[0]), true), 'teks keluhan bebas tidak diekspor');

$siswaKeys = array_map('strval', array_column($dimSiswa, 'siswa_id'));
$kategoriKeys = array_map('strval', array_column($dimKategori, 'kategori_keluhan_id'));
$statusKeys = array_column($dimStatus, 'status_code');
$obatKeys = array_map('strval', array_column($dimObat, 'obat_id'));
$tindakanKeys = array_map('strval', array_column($dimTindakan, 'tindakan_id'));
$waktuKeys = array_column($waktu, 'tanggal');
foreach ($factKunjungan as $baris) {
    $cek(in_array($baris['siswa_id'], $siswaKeys, true), 'FK siswa fact kunjungan tersedia');
    $cek(in_array($baris['kategori_keluhan_id'], $kategoriKeys, true), 'FK kategori fact kunjungan tersedia');
    $cek(in_array($baris['status_code'], $statusKeys, true), 'FK status fact kunjungan tersedia');
    $cek(in_array($baris['tanggal_layanan'], $waktuKeys, true), 'FK waktu fact kunjungan tersedia');
}
foreach ($factObat as $baris) {
    $cek(in_array($baris['siswa_id'], $siswaKeys, true) && in_array($baris['obat_id'], $obatKeys, true), 'FK fact obat tersedia');
    $cek(in_array($baris['tanggal_layanan'], $waktuKeys, true), 'FK waktu fact obat tersedia');
}
foreach ($factTindakan as $baris) {
    $cek(in_array($baris['siswa_id'], $siswaKeys, true) && in_array($baris['tindakan_id'], $tindakanKeys, true), 'FK fact tindakan tersedia');
    $cek(in_array($baris['tanggal_layanan'], $waktuKeys, true), 'FK waktu fact tindakan tersedia');
}

echo "Lulus: pengujian Star Schema export dan relasi fact/dimensi.\n";
