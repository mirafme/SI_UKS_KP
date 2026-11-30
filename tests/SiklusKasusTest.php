<?php
declare(strict_types=1);

/**
 * Pengujian Fase 2: siklus kasus (tutup/buka), peristiwa append-only, dan
 * gejala terstruktur.
 *
 * HANYA boleh dijalankan pada basis data salinan `uks_uji_kp`. Berkas ini
 * menulis lalu membatalkan (rollback) seluruh perubahan, tetapi pengaman
 * nama basis data tetap dipasang supaya tidak pernah menyentuh `uks_kp`,
 * `uks`, maupun `uks_uji`.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

$pdo    = Database::pdo();
$namaDb = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

if ($namaDb !== 'uks_uji_kp') {
    fwrite(
        STDERR,
        'Dilewati: pengujian siklus kasus hanya boleh dijalankan pada basis data uks_uji_kp '
        . '(sekarang: ' . $namaDb . ").\n"
    );
    exit(0);
}

$cek = static function (bool $benar, string $kasus): void {
    if (!$benar) {
        throw new RuntimeException('Gagal: ' . $kasus);
    }
};

$harusGagal = static function (callable $kerja, string $potonganPesan, string $kasus): void {
    try {
        $kerja();
    } catch (InvalidArgumentException $e) {
        if (!str_contains($e->getMessage(), $potonganPesan)) {
            throw new RuntimeException(
                'Gagal: ' . $kasus . ' (pesan tidak memuat "' . $potonganPesan . '": ' . $e->getMessage() . ')'
            );
        }

        return;
    }

    throw new RuntimeException('Gagal: ' . $kasus . ' (tidak melempar galat)');
};

$pdo->beginTransaction();

try {
    // -----------------------------------------------------------------
    // 1. Konstanta dan pemetaan hasil
    // -----------------------------------------------------------------
    $cek(
        Layanan::HASIL_AKHIR === ['tuntas', 'membaik', 'dirujuk', 'lainnya'],
        'empat hasil akhir tersedia dan berurutan'
    );

    $cek(
        Layanan::PERISTIWA === ['dibuat', 'status_diubah', 'selesai', 'dibuka_kembali', 'dibatalkan'],
        'jenis peristiwa kasus lengkap'
    );

    $cek(in_array('gejala', Layanan::JENIS_CEPAT, true), 'gejala boleh ditambah cepat dari form');
    $cek(in_array('gejala', Master::JENIS, true), 'gejala termasuk jenis master');

    $cek(Layanan::hasilDefault('di_uks') === 'tuntas', 'status di_uks mengusulkan tuntas');
    $cek(Layanan::hasilDefault('di_kamar') === 'membaik', 'status di_kamar mengusulkan membaik');
    $cek(Layanan::hasilDefault('dirujuk') === 'dirujuk', 'status dirujuk mengusulkan dirujuk');

    // -----------------------------------------------------------------
    // 2. Master gejala
    // -----------------------------------------------------------------
    $idGejalaA = Master::tambah('gejala', 'Uji Gejala Fase Dua A');
    $idGejalaB = Master::tambah('gejala', 'Uji Gejala Fase Dua B');

    $baris = Master::cari('gejala', $idGejalaA);
    $cek($baris !== null && (int) $baris['aktif'] === 1, 'gejala baru tersimpan dan aktif');

    Master::ubah('gejala', $idGejalaA, 'Uji Gejala Fase Dua A Baru');
    $baris = Master::cari('gejala', $idGejalaA);
    $cek((string) $baris['nama'] === 'Uji Gejala Fase Dua A Baru', 'nama gejala dapat diubah');

    $ditolak = false;
    try {
        Master::tambah('gejala', 'uji gejala fase dua a baru');
    } catch (InvalidArgumentException $e) {
        $ditolak = str_contains($e->getMessage(), 'sudah');
    }
    $cek($ditolak, 'nama gejala unik tanpa membedakan huruf besar/kecil');

    // -----------------------------------------------------------------
    // 3. Siapkan siswa, pengguna, dan kategori untuk catatan uji
    // -----------------------------------------------------------------
    $pdo->prepare('INSERT INTO siswa (nama, kelas) VALUES (?, ?)')
        ->execute(['Uji Siklus Kasus', '9Z']);
    $siswaId = (int) $pdo->lastInsertId();

    $penggunaId = (int) $pdo->query('SELECT id FROM pengguna ORDER BY id LIMIT 1')->fetchColumn();
    $kepalaId   = (int) $pdo->query(
        "SELECT id FROM pengguna WHERE role = 'kepala_uks' ORDER BY id LIMIT 1"
    )->fetchColumn();

    if ($kepalaId <= 0) {
        $kepalaId = $penggunaId;
    }

    $cek($siswaId > 0 && $penggunaId > 0, 'ada siswa dan pengguna untuk pengujian');

    $idKategori = Master::tambah('kategori', 'Uji Kategori Siklus Kasus');

    $idTindakan = (int) $pdo->query(
        'SELECT id FROM tindakan WHERE aktif = 1 ORDER BY wajib_obat ASC, id ASC LIMIT 1'
    )->fetchColumn();
    $cek($idTindakan > 0, 'ada tindakan aktif untuk pengujian');

    $nilai = static function (array $ganti = []) use ($siswaId, $idKategori, $idTindakan): array {
        return Layanan::rapikan($ganti + [
            'siswa_id'            => $siswaId,
            'tanggal_layanan'     => date('Y-m-d'),
            'keluhan'             => 'Keluhan uji siklus kasus',
            'kategori_keluhan_id' => $idKategori,
            'suhu'                => '36.8',
            'status'              => 'di_uks',
            'keterangan'          => '',
            'tindakan'            => [$idTindakan],
            'obat'                => [],
            'gejala'              => [],
        ]);
    };

    // -----------------------------------------------------------------
    // 4. Simpan catatan dengan gejala dan peristiwa "dibuat"
    // -----------------------------------------------------------------
    $bersih = $nilai(['gejala' => [$idGejalaA, $idGejalaB]]);
    $cek(Layanan::validasi($bersih) === [], 'catatan dengan gejala aktif lolos validasi');

    $layananId = Layanan::simpan($bersih, $penggunaId);

    $gejala = Layanan::gejalaCatatan($layananId);
    $cek(count($gejala) === 2, 'dua gejala tersimpan pada catatan');

    $peristiwa = Layanan::peristiwa($layananId);
    $cek(count($peristiwa) === 1, 'catatan baru punya satu peristiwa');
    $cek((string) $peristiwa[0]['jenis'] === 'dibuat', 'peristiwa pertama adalah dibuat');
    $cek((string) $peristiwa[0]['ke_status'] === 'di_uks', 'peristiwa dibuat mencatat status awal');

    // -----------------------------------------------------------------
    // 5. Perbaikan: status berubah dan gejala diganti
    // -----------------------------------------------------------------
    $bersih = $nilai([
        'status' => 'di_kamar',
        'gejala' => [$idGejalaA],
    ]);
    $cek(
        Layanan::validasi($bersih, false, $idKategori, [$idGejalaA, $idGejalaB]) === [],
        'perbaikan dengan gejala melekat lolos validasi'
    );

    Layanan::perbarui($layananId, $bersih, $penggunaId);

    $gejala = Layanan::gejalaCatatan($layananId);
    $cek(count($gejala) === 1 && (int) $gejala[0]['gejala_id'] === $idGejalaA, 'gejala ikut diperbarui');

    $peristiwa = Layanan::peristiwa($layananId);
    $jenis     = array_map(static fn (array $p): string => (string) $p['jenis'], $peristiwa);
    $cek($jenis === ['dibuat', 'status_diubah'], 'perubahan status tercatat sebagai peristiwa');
    $cek((string) $peristiwa[1]['dari_status'] === 'di_uks', 'status lama tercatat');
    $cek((string) $peristiwa[1]['ke_status'] === 'di_kamar', 'status baru tercatat');

    // -----------------------------------------------------------------
    // 6. Tutup kasus memakai hasil bawaan dari status
    // -----------------------------------------------------------------
    Layanan::tutup($layananId, $penggunaId);

    $detail = Layanan::detail($layananId);
    $cek((string) $detail['status'] === 'di_kamar', 'menutup kasus tidak mengubah status tindak lanjut');
    $cek((string) $detail['hasil_akhir'] === 'membaik', 'hasil akhir bawaan mengikuti status di_kamar');
    $cek($detail['selesai_pada'] !== null, 'waktu penutupan terisi');
    $cek((int) $detail['ditutup_oleh'] === $penggunaId, 'penutup kasus tercatat');

    $peristiwa = Layanan::peristiwa($layananId);
    $terakhir  = $peristiwa[count($peristiwa) - 1];
    $cek((string) $terakhir['jenis'] === 'selesai', 'penutupan tercatat sebagai peristiwa selesai');
    $cek(str_contains((string) $terakhir['keterangan'], 'membaik'), 'keterangan peristiwa memuat hasil akhir');

    $harusGagal(
        static fn () => Layanan::tutup($layananId, $penggunaId, 'tuntas'),
        'sudah ditutup',
        'kasus yang sudah ditutup tidak dapat ditutup lagi'
    );

    // -----------------------------------------------------------------
    // 7. Buka kembali lalu tutup dengan hasil eksplisit
    // -----------------------------------------------------------------
    Layanan::buka($layananId, $kepalaId);

    $detail = Layanan::detail($layananId);
    $cek($detail['hasil_akhir'] === null && $detail['selesai_pada'] === null, 'membuka kembali mengosongkan penutupan');
    $cek($detail['ditutup_oleh'] === null, 'membuka kembali mengosongkan penutup');

    $peristiwa = Layanan::peristiwa($layananId);
    $terakhir  = $peristiwa[count($peristiwa) - 1];
    $cek((string) $terakhir['jenis'] === 'dibuka_kembali', 'pembukaan kembali tercatat sebagai peristiwa');

    $harusGagal(
        static fn () => Layanan::tutup($layananId, $penggunaId, 'tidak-dikenal'),
        'tidak dikenal',
        'hasil akhir di luar daftar ditolak'
    );

    Layanan::tutup($layananId, $penggunaId, 'dirujuk', 'Diteruskan ke puskesmas');
    $detail = Layanan::detail($layananId);
    $cek((string) $detail['hasil_akhir'] === 'dirujuk', 'hasil akhir eksplisit tersimpan');

    $peristiwa = Layanan::peristiwa($layananId);
    $terakhir  = $peristiwa[count($peristiwa) - 1];
    $cek(str_contains((string) $terakhir['keterangan'], 'puskesmas'), 'catatan penutupan ikut tersimpan');

    // -----------------------------------------------------------------
    // 8. Pembatalan (void) menutup jalan penutupan kasus
    // -----------------------------------------------------------------
    Layanan::batalkan($layananId, $kepalaId, 'Uji pembatalan');

    $peristiwa = Layanan::peristiwa($layananId);
    $terakhir  = $peristiwa[count($peristiwa) - 1];
    $cek((string) $terakhir['jenis'] === 'dibatalkan', 'pembatalan tercatat sebagai peristiwa');
    $cek((string) $terakhir['keterangan'] === 'Uji pembatalan', 'alasan pembatalan tersimpan di peristiwa');

    $harusGagal(
        static fn () => Layanan::tutup($layananId, $penggunaId, 'tuntas'),
        'dibatalkan',
        'catatan yang dibatalkan tidak dapat ditutup'
    );

    $harusGagal(
        static fn () => Layanan::buka($layananId, $kepalaId),
        'dibatalkan',
        'catatan yang dibatalkan tidak dapat dibuka kembali'
    );

    // -----------------------------------------------------------------
    // 8b. Wewenang void: petugas sebelum pulang, Kepala kapan saja
    // -----------------------------------------------------------------
    $tambahPetugas = static function (string $awalNama) use ($pdo): int {
        $pdo->prepare(
            "INSERT INTO pengguna (nama, username, password_hash, role, aktif, harus_ganti_sandi)
             VALUES (?, ?, ?, 'petugas_uks', 1, 0)"
        )->execute([
            $awalNama,
            'uji_void_' . bin2hex(random_bytes(4)),
            password_hash('uks12345', PASSWORD_DEFAULT),
        ]);

        return (int) $pdo->lastInsertId();
    };

    $petugasVoidId = $tambahPetugas('Uji Void Petugas');
    $petugasLainVoidId = $tambahPetugas('Uji Void Petugas Lain');
    $hariIni = date('Y-m-d');
    $kemarin = date('Y-m-d', strtotime('-1 day'));

    $cek($petugasVoidId > 0 && $petugasLainVoidId > 0, 'dua petugas uji untuk wewenang void tersedia');

    // Catatan A: Milik petugas, hari ini, belum pulang -> boleh dibatalkan.
    $catatanA = Layanan::simpan($nilai(['status' => 'di_uks']), $petugasVoidId);

    $cek(Layanan::bolehVoidOleh($catatanA, $petugasVoidId), 'petugas boleh membatalkan catatannya sendiri hari ini');
    $cek(!Layanan::bolehVoidOleh($catatanA, $petugasLainVoidId), 'petugas lain tidak boleh membatalkan catatan orang lain');
    $harusGagal(
        static fn () => Layanan::batalkan($catatanA, $petugasLainVoidId, 'Uji petugas lain'),
        'miliknya sendiri',
        'pembatalan oleh petugas lain ditolak oleh model'
    );

    $harusGagal(
        static fn () => Layanan::batalkan($catatanA, $petugasVoidId, '   '),
        'wajib diisi',
        'alasan pembatalan kosong ditolak oleh model'
    );

    Layanan::batalkan($catatanA, $petugasVoidId, 'Uji void petugas sebelum pulang');
    $detailA = Layanan::detail($catatanA);
    $cek((int) $detailA['void'] === 1 && (int) $detailA['void_oleh'] === $petugasVoidId, 'petugas tercatat sebagai pembatal');
    $peristiwaA = Layanan::peristiwa($catatanA);
    $terakhirA = $peristiwaA[count($peristiwaA) - 1];
    $cek((string) $terakhirA['jenis'] === 'dibatalkan', 'void petugas tercatat sebagai peristiwa');
    $cek((string) $terakhirA['keterangan'] === 'Uji void petugas sebelum pulang', 'alasan void petugas tersimpan');

    // Catatan B dipakai untuk uji larangan setelah pulang dan wewenang Kepala.
    $catatanB = Layanan::simpan($nilai(['status' => 'di_uks']), $petugasVoidId);
    $catatanLampau = Layanan::simpan($nilai(['tanggal_layanan' => $kemarin]), $petugasVoidId);

    $cek(!Layanan::bolehVoidOleh($catatanLampau, $petugasVoidId), 'petugas tidak boleh membatalkan catatan tanggal lampau');
    $harusGagal(
        static fn () => Layanan::batalkan($catatanLampau, $petugasVoidId, 'Uji void lampau'),
        'hari yang sudah lewat',
        'void petugas pada tanggal lampau ditolak'
    );

    Presensi::datang($petugasVoidId, $hariIni, $hariIni . ' 07:00:00');
    LaporanHarian::submit($petugasVoidId, $hariIni, false, 'Laporan untuk uji void');
    Presensi::pulang($petugasVoidId, $hariIni, '', $hariIni . ' 15:00:00');

    $cek(!Layanan::bolehVoidOleh($catatanB, $petugasVoidId), 'petugas tidak boleh membatalkan setelah pulang tercatat');
    $harusGagal(
        static fn () => Layanan::batalkan($catatanB, $petugasVoidId, 'Uji void setelah pulang'),
        'presensi pulang',
        'void petugas setelah pulang ditolak oleh model'
    );

    $cek(Layanan::bolehVoidOleh($catatanB, $kepalaId), 'Kepala UKS boleh membatalkan kapan saja');
    Layanan::batalkan($catatanB, $kepalaId, 'Uji void kepala setelah pulang');
    $detailB = Layanan::detail($catatanB);
    $cek((int) $detailB['void_oleh'] === $kepalaId, 'void Kepala setelah pulang tercatat');

    // Antrean Dashboard hanya memuat kasus terbaru, bukan 900-an catatan lama.
    $kasusBaru = Layanan::simpan($nilai(['status' => 'di_kamar']), $petugasVoidId);
    $kasusLama = Layanan::simpan($nilai([
        'tanggal_layanan' => date('Y-m-d', strtotime('-20 days')),
    ]), $petugasVoidId);
    $dashboard = Dashboard::all();
    $idAntrean = array_map(
        static fn (array $b): int => (int) $b['id'],
        $dashboard['kasusTerbuka']
    );
    $cek(in_array($kasusBaru, $idAntrean, true), 'kasus pada jendela 14 hari masuk antrean Dashboard');
    $cek(!in_array($kasusLama, $idAntrean, true), 'kasus lama tidak masuk antrean Dashboard');
    $cek($dashboard['kasusLamaTanpaPenutupan'] > 0, 'jumlah catatan lama tanpa penutupan tersedia untuk label');

    // -----------------------------------------------------------------
    // 9. Gejala nonaktif: hanya boleh dipertahankan bila sudah melekat
    // -----------------------------------------------------------------
    Master::setAktif('gejala', $idGejalaA, false);

    $bersih = $nilai(['gejala' => [$idGejalaA]]);

    $galat = Layanan::validasi($bersih);
    $cek(isset($galat['gejala']), 'gejala nonaktif ditolak untuk catatan baru');

    $galat = Layanan::validasi($bersih, false, null, [$idGejalaA]);
    $cek(!isset($galat['gejala']), 'gejala nonaktif boleh dipertahankan bila sudah melekat');

    $galat = Layanan::validasi($bersih, false, null, [$idGejalaB]);
    $cek(isset($galat['gejala']), 'gejala nonaktif lain tetap ditolak');

    $idAktif = array_map(
        static fn (array $b): int => (int) $b['id'],
        Layanan::masterGejalaForm(null)
    );
    $idMelekat = array_map(
        static fn (array $b): int => (int) $b['id'],
        Layanan::masterGejalaForm($layananId)
    );

    $cek(!in_array($idGejalaA, $idAktif, true), 'gejala nonaktif tidak muncul untuk catatan baru');
    $cek(in_array($idGejalaA, $idMelekat, true), 'gejala nonaktif muncul saat mengubah catatan yang memakainya');

    $pdo->rollBack();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $e;
}

echo "Lulus: pengujian siklus kasus, peristiwa, dan gejala terstruktur.\n";
