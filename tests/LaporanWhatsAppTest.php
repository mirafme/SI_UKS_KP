<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$tanggal = '2026-11-06';
$kunjungan = [
    [
        'id' => 12,
        'tanggal_layanan' => $tanggal,
        'created_at' => '2026-11-06 09:00:00',
        'nama' => 'AZKA BINTANG ADYASTHA',
        'kelas' => '7B',
        'suhu' => '38.2',
        'keluhan' => 'Demam',
    ],
];

$cek = static function (bool $benar, string $kasus): void {
    if (!$benar) {
        throw new RuntimeException('Gagal: ' . $kasus);
    }
};

$lengkap = LaporanWhatsApp::susun(
    $tanggal,
    $kunjungan,
    [['layanan_id' => 12, 'nama' => 'Paracetamol', 'dosis' => '500 mg']],
    [['layanan_id' => 12, 'nama' => 'Kompres']]
);
$cek(
    $lengkap === "*LAPORAN HARIAN UKS*\n*Jumat, 6 November 2026*\nTotal kunjungan: 1\n\n"
        . "*1. AZKA BINTANG ADYASTHA*\nKelas: 7B\nSuhu: 38,2 °C\nKeluhan: Demam\n"
        . "Obat: Paracetamol (500 mg)\nTindakan: Kompres",
    'kunjungan lengkap dan format tanggal/suhu'
);

$tanpaSuhu = $kunjungan;
$tanpaSuhu[0]['suhu'] = null;
$teksTanpaSuhu = LaporanWhatsApp::susun($tanggal, $tanpaSuhu, [], []);
$cek(str_contains($teksTanpaSuhu, 'Suhu: tidak diukur'), 'suhu kosong');

$cek(
    str_contains($teksTanpaSuhu, "Obat: -\nTindakan: -"),
    'obat dan tindakan kosong'
);

$beberapa = LaporanWhatsApp::susun(
    $tanggal,
    $kunjungan,
    [
        ['layanan_id' => 12, 'nama' => 'Paracetamol', 'dosis' => '500 mg'],
        ['layanan_id' => 12, 'nama' => 'Antasida', 'dosis' => '1 tablet'],
    ],
    [
        ['layanan_id' => 12, 'nama' => 'Kompres'],
        ['layanan_id' => 12, 'nama' => 'Istirahat'],
    ]
);
$cek(str_contains($beberapa, 'Obat: Paracetamol (500 mg), Antasida (1 tablet)'), 'beberapa obat');
$cek(str_contains($beberapa, 'Tindakan: Kompres, Istirahat'), 'beberapa tindakan');

$cek(
    LaporanWhatsApp::susun($tanggal, [], [], []) === 'Tidak ada kunjungan UKS pada 6 November 2026.',
    'tanpa kunjungan'
);

$kunjunganBatal = $kunjungan;
$kunjunganBatal[] = [
    'id' => 13,
    'tanggal_layanan' => $tanggal,
    'created_at' => '2026-11-06 10:00:00',
    'nama' => 'KUNJUNGAN DIBATALKAN',
    'kelas' => '7A',
    'suhu' => '37.0',
    'keluhan' => 'Tidak boleh muncul',
    'void' => 1,
];
$teksTanpaBatal = LaporanWhatsApp::susun($tanggal, $kunjunganBatal, [], []);
$cek(str_contains($teksTanpaBatal, 'Total kunjungan: 1'), 'kunjungan batal tidak ikut total');
$cek(!str_contains($teksTanpaBatal, 'KUNJUNGAN DIBATALKAN'), 'kunjungan batal tidak muncul');

echo "Lulus: 7 pengujian laporan WhatsApp.\n";
