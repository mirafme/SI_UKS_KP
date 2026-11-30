<?php
declare(strict_types=1);

/**
 * Pengujian Presensi Kerja UKS dan Laporan Kerja Harian.
 *
 * HANYA boleh dijalankan pada basis data salinan `uks_uji_kp`. Seluruh tulisan
 * dibatalkan (rollback), tetapi pengaman nama basis data tetap dipasang supaya
 * tidak pernah menyentuh `uks_kp`, `uks`, maupun `uks_uji`.
 *
 * Yang diuji bukan tombol tampilan, melainkan aturan di kelas Presensi,
 * LaporanHarian, dan hook pada Layanan.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

$pdo    = Database::pdo();
$namaDb = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

if ($namaDb !== 'uks_uji_kp') {
    fwrite(
        STDERR,
        'Dilewati: pengujian presensi hanya boleh dijalankan pada basis data uks_uji_kp '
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

/** @param list<array<string,mixed>> $peristiwa @return list<string> */
$jenisPeristiwa = static fn (array $peristiwa): array => array_values(array_map(
    static fn (array $p): string => (string) $p['jenis'],
    $peristiwa
));

$pdo->beginTransaction();

try {
    // -----------------------------------------------------------------
    // 1. Peserta uji
    // -----------------------------------------------------------------
    $petugasId = (int) $pdo->query(
        "SELECT id FROM pengguna WHERE role = 'petugas_uks' AND aktif = 1 ORDER BY id LIMIT 1"
    )->fetchColumn();
    $kepalaId = (int) $pdo->query(
        "SELECT id FROM pengguna WHERE role = 'kepala_uks' AND aktif = 1 ORDER BY id LIMIT 1"
    )->fetchColumn();

    $cek($petugasId > 0 && $kepalaId > 0, 'ada petugas dan Kepala UKS untuk pengujian');

    // Pegawai kedua dipakai untuk membuktikan submit tidak menulis atas nama
    // orang lain. Baris ini ikut dibatalkan bersama transaksi uji.
    $pdo->prepare(
        "INSERT INTO pengguna (nama, username, password_hash, role, aktif, harus_ganti_sandi)
         VALUES (?, ?, ?, 'petugas_uks', 1, 0)"
    )->execute([
        'Uji Petugas Kedua',
        'uji_petugas_' . bin2hex(random_bytes(4)),
        password_hash('uks12345', PASSWORD_DEFAULT),
    ]);
    $petugasLainId = (int) $pdo->lastInsertId();

    $shiftAwal = Presensi::shift($petugasId);
    $cek($shiftAwal['mulai'] === null && $shiftAwal['selesai'] === null, 'shift awal belum diatur');

    $pdo->prepare('INSERT INTO siswa (nama, kelas) VALUES (?, ?)')
        ->execute(['Uji Presensi Laporan', '9Z']);
    $siswaId = (int) $pdo->lastInsertId();

    $idKategori = Master::tambah('kategori', 'Uji Kategori Presensi Laporan');
    $idTindakan = (int) $pdo->query(
        'SELECT id FROM tindakan WHERE aktif = 1 ORDER BY wajib_obat ASC, id ASC LIMIT 1'
    )->fetchColumn();

    $cek($siswaId > 0 && $idKategori > 0 && $idTindakan > 0, 'data pendukung layanan tersedia');

    /** @return array<string,mixed> */
    $nilaiLayanan = static function (string $tanggal, array $ganti = []) use ($siswaId, $idKategori, $idTindakan): array {
        return Layanan::rapikan($ganti + [
            'siswa_id'            => $siswaId,
            'tanggal_layanan'     => $tanggal,
            'keluhan'             => 'Keluhan uji presensi',
            'kategori_keluhan_id' => $idKategori,
            'suhu'                => '36.8',
            'status'              => 'di_uks',
            'keterangan'          => '',
            'tindakan'            => [$idTindakan],
            'obat'                => [],
            'gejala'              => [],
        ]);
    };

    $hitungLayanan = static function (int $uid, string $tanggal) use ($pdo): int {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM layanan
              WHERE dicatat_oleh = ? AND tanggal_layanan = ? AND void = 0'
        );
        $stmt->execute([$uid, $tanggal]);

        return (int) $stmt->fetchColumn();
    };

    $hariIni = date('Y-m-d');
    $besok   = date('Y-m-d', strtotime('+1 day'));
    $tAwal   = '2005-01-03'; // datang -> laporan -> pulang, shift belum diatur
    $tKunci  = '2005-01-04'; // kunci darurat sekali pakai
    $tNihil  = '2005-01-05'; // konfirmasi nihil
    $tShift1 = '2005-01-06'; // shift 07:00 - 15:00
    $tShift2 = '2005-01-07'; // shift 08:00 - 16:00
    $tTidak  = '2005-01-08'; // tidak bertugas
    $tLampau = '2005-01-09'; // perbaikan di tanggal lampau

    // -----------------------------------------------------------------
    // 2. Alur dasar: pulang dikunci sampai laporan disubmit
    // -----------------------------------------------------------------
    Presensi::datang($petugasId, $tAwal, $tAwal . ' 06:15:00');

    $harusGagal(
        static fn () => Presensi::pulang($petugasId, $tAwal, '', $tAwal . ' 14:00:00'),
        'submit laporan harian dulu',
        'pulang tanpa laporan submitted ditolak walaupun datang sudah tercatat'
    );

    $harusGagal(
        static fn () => Presensi::pulang($petugasId, $tAwal, '', $tAwal . ' 14:00:00'),
        'submit laporan harian dulu',
        'akses langsung ke pulang tetap ditolak oleh server'
    );

    $harusGagal(
        static fn () => Presensi::datang($petugasId, $tAwal, $tAwal . ' 06:30:00'),
        'sudah tercatat',
        'datang tidak dapat dicatat dua kali'
    );

    LaporanHarian::submit($petugasId, $tAwal, true, 'Laporan nihil uji');
    Presensi::pulang($petugasId, $tAwal, '', $tAwal . ' 15:00:00');

    $status = Presensi::statusHari($petugasId, $tAwal);
    $cek($status['laporan_submitted'] && $status['aksi'] === 'selesai', 'alur datang-submit-pulang selesai');
    $cek(!$status['shift_diatur'] && !$status['terlambat'] && !$status['pulang_awal'], 'shift NULL tidak menghitung penanda');

    $dataPresensi = Presensi::data($petugasId, $tAwal);
    $cek($dataPresensi !== null && $dataPresensi['jam_datang'] === $tAwal . ' 06:15:00', 'waktu datang tersimpan');
    $cek($dataPresensi !== null && $dataPresensi['jam_pulang'] === $tAwal . ' 15:00:00', 'waktu pulang tersimpan');

    $laporanAwal = LaporanHarian::data($petugasId, $tAwal);
    $cek($laporanAwal !== null && (int) $laporanAwal['nihil'] === 1, 'laporan nihil tercatat');
    $cek((int) $laporanAwal['jumlah_layanan'] === 0, 'jumlah layanan nihil adalah nol');

    // -----------------------------------------------------------------
    // 3. Submit ganda, Kepala UKS, dan identitas pemanggil
    // -----------------------------------------------------------------
    $harusGagal(
        static fn () => LaporanHarian::submit($petugasId, $tAwal, true),
        'sudah disubmit',
        'submit ganda ditolak'
    );

    $harusGagal(
        static fn () => LaporanHarian::submit($kepalaId, $tAwal, true),
        'Kepala UKS tidak menyusun',
        'Kepala UKS tidak menyusun laporan petugas'
    );

    $harusGagal(
        static fn () => Presensi::datang($kepalaId, $tAwal, $tAwal . ' 07:00:00'),
        'Kepala UKS tidak wajib',
        'Kepala UKS dikecualikan dari presensi datang'
    );

    $harusGagal(
        static fn () => Presensi::pulang($kepalaId, $tAwal, '', $tAwal . ' 15:00:00'),
        'Kepala UKS tidak wajib',
        'Kepala UKS dikecualikan dari presensi pulang'
    );

    $cek(LaporanHarian::data($petugasLainId, $tAwal) === null, 'submit oleh A tidak membuat laporan atas nama B');
    $cek(Presensi::data($petugasLainId, $tAwal) === null, 'presensi A tidak membuat presensi atas nama B');

    // -----------------------------------------------------------------
    // 4. Nihil wajib dikonfirmasi dan tanggal masa depan ditolak
    // -----------------------------------------------------------------
    $harusGagal(
        static fn () => LaporanHarian::submit($petugasId, $tNihil, false),
        'konfirmasi eksplisit',
        'laporan tanpa kunjungan ditolak tanpa konfirmasi nihil'
    );

    LaporanHarian::submit($petugasId, $tNihil, true, 'Tidak ada kunjungan');
    $laporanNihil = LaporanHarian::data($petugasId, $tNihil);
    $cek($laporanNihil !== null && (int) $laporanNihil['nihil'] === 1, 'konfirmasi nihil berhasil');

    $harusGagal(
        static fn () => LaporanHarian::submit($petugasId, $besok, true),
        'mendatang',
        'laporan tanggal mendatang ditolak'
    );

    $harusGagal(
        static fn () => Presensi::datang($petugasId, $besok, $besok . ' 07:00:00'),
        'mendatang',
        'presensi tanggal mendatang ditolak'
    );

    // -----------------------------------------------------------------
    // 5. Kunci darurat: alasan wajib, sekali pakai, jejak permanen
    // -----------------------------------------------------------------
    $presensiKunci = Presensi::ambilAtauBuat($petugasId, $tKunci);
    $idPresensiKunci = (int) $presensiKunci['id'];

    $harusGagal(
        static fn () => Presensi::bukaKunci($idPresensiKunci, $petugasId, 'Alasan petugas'),
        'Hanya Kepala UKS',
        'petugas tidak dapat membuka kunci'
    );

    $harusGagal(
        static fn () => Presensi::bukaKunci($idPresensiKunci, $kepalaId, ''),
        'Alasan pembukaan kunci wajib',
        'alasan buka kunci wajib diisi'
    );

    Presensi::datang($petugasId, $tKunci, $tKunci . ' 07:00:00');
    Presensi::bukaKunci($idPresensiKunci, $kepalaId, 'Laporan tertunda rapat');

    $statusKunci = Presensi::statusHari($petugasId, $tKunci);
    $cek($statusKunci['kunci_tersedia'] && !$statusKunci['terkunci'], 'kunci terbuka untuk satu pemakaian');

    Presensi::pulang($petugasId, $tKunci, '', $tKunci . ' 14:00:00');

    $dataKunci = Presensi::data($petugasId, $tKunci);
    $cek($dataKunci !== null && $dataKunci['kunci_digunakan_pada'] !== null, 'kunci habis setelah pulang tercatat');

    $statusKunci = Presensi::statusHari($petugasId, $tKunci);
    $cek(!$statusKunci['kunci_tersedia'], 'kunci tidak tersedia lagi');

    $harusGagal(
        static fn () => Presensi::pulang($petugasId, $tKunci, '', $tKunci . ' 14:30:00'),
        'sudah tercatat',
        'pulang tidak dapat diulang memakai kunci yang sama'
    );

    $jenisKunci = $jenisPeristiwa(Presensi::peristiwa($idPresensiKunci));
    $cek(
        in_array('kunci_dibuka', $jenisKunci, true)
        && in_array('kunci_digunakan', $jenisKunci, true)
        && in_array('pulang', $jenisKunci, true),
        'pembukaan dan pemakaian kunci tercatat permanen'
    );

    $peristiwaKunci = Presensi::peristiwa($idPresensiKunci);
    $adaAlasanKunci = false;
    foreach ($peristiwaKunci as $peristiwa) {
        if ((string) $peristiwa['jenis'] === 'kunci_dibuka'
            && (string) $peristiwa['alasan'] === 'Laporan tertunda rapat') {
            $adaAlasanKunci = true;
        }
    }
    $cek($adaAlasanKunci, 'alasan buka kunci tersimpan di peristiwa');

    // -----------------------------------------------------------------
    // 6. Buka kembali laporan: hanya Kepala UKS, alasan wajib, tercatat
    // -----------------------------------------------------------------
    $idLaporanAwal = (int) $laporanAwal['id'];

    $harusGagal(
        static fn () => LaporanHarian::bukaKembali($idLaporanAwal, $petugasId, 'Alasan petugas'),
        'Hanya Kepala UKS',
        'petugas tidak dapat membuka kembali laporan'
    );

    $harusGagal(
        static fn () => LaporanHarian::bukaKembali($idLaporanAwal, $kepalaId, ''),
        'Alasan pembukaan kembali wajib',
        'alasan buka kembali wajib diisi'
    );

    LaporanHarian::bukaKembali($idLaporanAwal, $kepalaId, 'Ada kunjungan yang terlewat');
    $laporanDibuka = LaporanHarian::data($petugasId, $tAwal);

    $cek($laporanDibuka !== null && (string) $laporanDibuka['status'] === 'draf', 'laporan kembali menjadi draf');
    $cek($laporanDibuka !== null && $laporanDibuka['submitted_at'] === null, 'waktu submit dikosongkan');
    $cek(
        $laporanDibuka !== null && (string) $laporanDibuka['alasan_dibuka_kembali'] === 'Ada kunjungan yang terlewat',
        'alasan buka kembali tersimpan'
    );

    $jenisLaporan = $jenisPeristiwa(LaporanHarian::peristiwa($idLaporanAwal));
    $cek(
        in_array('disubmit', $jenisLaporan, true) && in_array('dibuka_kembali', $jenisLaporan, true),
        'submit lama tetap tercatat setelah laporan dibuka kembali'
    );

    // -----------------------------------------------------------------
    // 7. Shift dan penanda terlambat / pulang lebih awal
    // -----------------------------------------------------------------
    $harusGagal(
        static fn () => Presensi::aturShift($petugasId, '07:00', null, $kepalaId),
        'wajib diisi berdua',
        'shift tidak boleh setengah kosong'
    );

    $harusGagal(
        static fn () => Presensi::aturShift($petugasId, '15:00', '07:00', $kepalaId),
        'setelah jam mulai',
        'jam selesai shift harus setelah jam mulai'
    );

    $harusGagal(
        static fn () => Presensi::aturShift($petugasId, '07:00', '15:00', $petugasId),
        'Hanya Kepala UKS',
        'petugas tidak dapat mengatur shift'
    );

    Presensi::aturShift($petugasId, '07:00', '15:00', $kepalaId);
    Presensi::datang($petugasId, $tShift1, $tShift1 . ' 07:10:00');
    LaporanHarian::submit($petugasId, $tShift1, true, 'Shift pertama');

    $harusGagal(
        static fn () => Presensi::pulang($petugasId, $tShift1, '', $tShift1 . ' 14:50:00'),
        'Alasan pulang lebih awal wajib',
        'pulang awal tanpa alasan ditolak'
    );

    Presensi::pulang($petugasId, $tShift1, 'Ada keperluan mendesak', $tShift1 . ' 14:50:00');
    $dataShift1 = Presensi::data($petugasId, $tShift1);

    $cek($dataShift1 !== null && (int) $dataShift1['terlambat'] === 1, 'datang 07:10 ditandai terlambat pada shift 07:00');
    $cek($dataShift1 !== null && (int) $dataShift1['pulang_awal'] === 1, 'pulang 14:50 ditandai lebih awal pada shift 15:00');
    $cek(
        $dataShift1 !== null && (string) $dataShift1['alasan_pulang_awal'] === 'Ada keperluan mendesak',
        'alasan pulang awal tersimpan'
    );

    Presensi::aturShift($petugasId, '08:00', '16:00', $kepalaId);
    Presensi::datang($petugasId, $tShift2, $tShift2 . ' 08:00:00');
    LaporanHarian::submit($petugasId, $tShift2, true, 'Shift kedua');
    Presensi::pulang($petugasId, $tShift2, '', $tShift2 . ' 16:00:00');
    $dataShift2 = Presensi::data($petugasId, $tShift2);

    $cek($dataShift2 !== null && (int) $dataShift2['terlambat'] === 0, 'datang tepat mulai tidak ditandai terlambat');
    $cek($dataShift2 !== null && (int) $dataShift2['pulang_awal'] === 0, 'pulang tepat selesai tidak ditandai awal');

    $dataShift1Sesudah = Presensi::data($petugasId, $tShift1);
    $cek(
        $dataShift1Sesudah !== null && (string) $dataShift1Sesudah['jam_pulang'] === $tShift1 . ' 14:50:00',
        'pergantian tanggal dan shift tidak mengubah presensi tanggal lain'
    );

    // -----------------------------------------------------------------
    // 8. Hari tidak bertugas: ditolak datang/pulang, bukan pelanggaran
    // -----------------------------------------------------------------
    $presensiTidak = Presensi::ambilAtauBuat($petugasId, $tTidak);
    $idPresensiTidak = (int) $presensiTidak['id'];

    $harusGagal(
        static fn () => Presensi::tandaiTidakBertugas($idPresensiTidak, $kepalaId, ''),
        'Keterangan tidak bertugas wajib',
        'keterangan tidak bertugas wajib diisi'
    );

    Presensi::tandaiTidakBertugas($idPresensiTidak, $kepalaId, 'Izin keluarga');

    $harusGagal(
        static fn () => Presensi::datang($petugasId, $tTidak, $tTidak . ' 07:00:00'),
        'tidak bertugas',
        'datang pada hari tidak bertugas ditolak'
    );

    $harusGagal(
        static fn () => Presensi::pulang($petugasId, $tTidak, '', $tTidak . ' 15:00:00'),
        'tidak bertugas',
        'pulang pada hari tidak bertugas ditolak'
    );

    $statusTidak = Presensi::statusHari($petugasId, $tTidak);
    $cek($statusTidak['aksi'] === 'tidak_bertugas', 'halaman presensi menampilkan hari tidak bertugas');
    $cek(!$statusTidak['terlambat'] && !$statusTidak['pulang_awal'], 'hari tidak bertugas bukan pelanggaran');

    $daftar = Presensi::daftarKepatuhan($tTidak);
    $barisTidak = null;
    foreach ($daftar as $baris) {
        if ((int) $baris['pengguna_id'] === $petugasId) {
            $barisTidak = $baris;
            break;
        }
    }
    $cek($barisTidak !== null && (string) $barisTidak['status_hari'] === 'tidak_bertugas', 'Kepala UKS melihat penanda tidak bertugas');
    $cek($barisTidak !== null && (string) $barisTidak['keterangan_tidak_bertugas'] === 'Izin keluarga', 'keterangan tampil di kepatuhan');

    $harusGagal(
        static fn () => Presensi::tandaiBertugasKembali($idPresensiTidak, $kepalaId, ''),
        'Alasan wajib',
        'alasan bertugas kembali wajib diisi'
    );

    Presensi::tandaiBertugasKembali($idPresensiTidak, $kepalaId, 'Izin selesai');
    Presensi::datang($petugasId, $tTidak, $tTidak . ' 08:05:00');

    $jenisTidak = $jenisPeristiwa(Presensi::peristiwa($idPresensiTidak));
    $cek(
        in_array('tidak_bertugas', $jenisTidak, true) && in_array('bertugas_kembali', $jenisTidak, true),
        'perubahan status hari tercatat permanen'
    );

    // -----------------------------------------------------------------
    // 9. Hook layanan: draf saat ada perubahan petugas pada hari yang sama
    //
    // Memakai petugas uji yang baru dibuat di dalam transaksi supaya tidak
    // bentrok dengan baris presensi nyata pada tanggal hari ini.
    // -----------------------------------------------------------------
    $jumlahAwalHariIni = $hitungLayanan($petugasLainId, $hariIni);
    $layananPertama = Layanan::simpan($nilaiLayanan($hariIni), $petugasLainId);

    LaporanHarian::submit($petugasLainId, $hariIni, false, 'Laporan dengan satu layanan uji');
    $laporanHariIni = LaporanHarian::data($petugasLainId, $hariIni);

    $cek(
        $laporanHariIni !== null && (int) $laporanHariIni['jumlah_layanan'] === $jumlahAwalHariIni + 1,
        'submit menyimpan salinan jumlah layanan'
    );

    // Perbaikan oleh petugas pada hari yang sama mengembalikan laporan ke draf.
    Layanan::perbarui(
        $layananPertama,
        $nilaiLayanan($hariIni, ['status' => 'di_kamar']),
        $petugasLainId
    );
    $cek((string) LaporanHarian::data($petugasLainId, $hariIni)['status'] === 'draf', 'perbaikan petugas mengembalikan draf');

    $idLaporanHariIni = (int) $laporanHariIni['id'];
    $jumlahPeristiwaSebelum = count(LaporanHarian::peristiwa($idLaporanHariIni));

    LaporanHarian::submit($petugasLainId, $hariIni, false, 'Laporan diperbarui');
    Presensi::datang($petugasLainId, $hariIni, $hariIni . ' 07:05:00');
    Presensi::pulang($petugasLainId, $hariIni, '', $hariIni . ' 15:05:00');

    // Setelah pulang, layanan baru tidak boleh mengembalikan ke draf karena
    // petugas sudah tidak dapat mengulang presensi pulang.
    Layanan::simpan($nilaiLayanan($hariIni, ['status' => 'dirujuk']), $petugasLainId);
    $laporanSesudahPulang = LaporanHarian::data($petugasLainId, $hariIni);

    $cek((string) $laporanSesudahPulang['status'] === 'submitted', 'layanan baru setelah pulang tidak membuka draf');
    $cek(
        (int) $laporanSesudahPulang['jumlah_layanan'] === $jumlahAwalHariIni + 1,
        'jumlah_layanan tetap salinan saat submit'
    );
    $cek(
        count(LaporanHarian::peristiwa($idLaporanHariIni)) === $jumlahPeristiwaSebelum + 1,
        'tidak ada peristiwa dikembali_draf baru setelah pulang'
    );

    // Void oleh Kepala UKS sengaja tidak memicu penghitungan ulang.
    Layanan::batalkan($layananPertama, $kepalaId, 'Uji void kepala');
    $cek(
        (string) LaporanHarian::data($petugasLainId, $hariIni)['status'] === 'submitted',
        'void Kepala UKS tidak mengembalikan laporan ke draf'
    );

    // Perbaikan pada tanggal lampau juga tidak memicu draf.
    $layananLampau = Layanan::simpan($nilaiLayanan($tLampau), $petugasId);
    LaporanHarian::submit($petugasId, $tLampau, false, 'Laporan tanggal lampau');
    Layanan::perbarui(
        $layananLampau,
        $nilaiLayanan($tLampau, ['status' => 'di_kamar']),
        $petugasId
    );
    $cek(
        (string) LaporanHarian::data($petugasId, $tLampau)['status'] === 'submitted',
        'perbaikan tanggal lampau tidak mengembalikan draf'
    );

    // -----------------------------------------------------------------
    // 9b. Void petugas sebelum pulang mengembalikan laporan ke draf.
    // Memakai petugas uji ketiga supaya hitungan kasus 9 tidak berubah.
    // -----------------------------------------------------------------
    $pdo->prepare(
        "INSERT INTO pengguna (nama, username, password_hash, role, aktif, harus_ganti_sandi)
         VALUES (?, ?, ?, 'petugas_uks', 1, 0)"
    )->execute([
        'Uji Void Petugas HTTP',
        'uji_void_' . bin2hex(random_bytes(4)),
        password_hash('uks12345', PASSWORD_DEFAULT),
    ]);
    $petugasVoidId = (int) $pdo->lastInsertId();
    $cek($petugasVoidId > 0, 'petugas uji untuk void tersedia');

    $voidLayanan = Layanan::simpan($nilaiLayanan($hariIni), $petugasVoidId);
    LaporanHarian::submit($petugasVoidId, $hariIni, false, 'Laporan sebelum void petugas');
    $laporanVoidAwal = LaporanHarian::data($petugasVoidId, $hariIni);
    $cek($laporanVoidAwal !== null && (string) $laporanVoidAwal['status'] === 'submitted', 'laporan uji void disubmit');

    $idLaporanVoid = (int) $laporanVoidAwal['id'];
    $jumlahPeristiwaVoidAwal = count(LaporanHarian::peristiwa($idLaporanVoid));

    Presensi::datang($petugasVoidId, $hariIni, $hariIni . ' 07:10:00');
    Layanan::batalkan($voidLayanan, $petugasVoidId, 'Uji void petugas');

    $laporanSesudahVoid = LaporanHarian::data($petugasVoidId, $hariIni);
    $cek($laporanSesudahVoid !== null && (string) $laporanSesudahVoid['status'] === 'draf', 'void petugas mengembalikan laporan ke draf');

    $peristiwaVoid = LaporanHarian::peristiwa($idLaporanVoid);
    $cek(count($peristiwaVoid) === $jumlahPeristiwaVoidAwal + 1, 'void petugas menambah satu peristiwa draf');
    $terakhirVoid = $peristiwaVoid[count($peristiwaVoid) - 1];
    $cek((string) $terakhirVoid['jenis'] === 'dikembali_draf', 'peristiwa void petugas adalah dikembali_draf');
    $cek(str_contains((string) $terakhirVoid['alasan'], 'Uji void petugas'), 'alasan void ikut tercatat di laporan');

    LaporanHarian::submit($petugasVoidId, $hariIni, true, 'Laporan nihil setelah void');
    Presensi::pulang($petugasVoidId, $hariIni, '', $hariIni . ' 15:10:00');

    $layananSetelahPulang = Layanan::simpan($nilaiLayanan($hariIni), $petugasVoidId);
    $harusGagal(
        static fn () => Layanan::batalkan($layananSetelahPulang, $petugasVoidId, 'Uji void setelah pulang'),
        'presensi pulang',
        'void petugas setelah pulang ditolak'
    );
    $cek(
        (string) LaporanHarian::data($petugasVoidId, $hariIni)['status'] === 'submitted',
        'penolakan void setelah pulang tidak mengubah laporan'
    );

    Layanan::batalkan($layananSetelahPulang, $kepalaId, 'Uji void kepala');
    $cek(
        (string) LaporanHarian::data($petugasVoidId, $hariIni)['status'] === 'submitted',
        'void Kepala UKS tetap tidak mengembalikan laporan ke draf'
    );

    // -----------------------------------------------------------------
    // 10. Ringkasan harian mengikuti tanggal dan pengguna
    // -----------------------------------------------------------------
    $ringkasan = LaporanHarian::ringkasan($petugasId, $tAwal);
    $cek($ringkasan['jumlah'] === 0 && $ringkasan['nihil'], 'ringkasan tanggal awal tetap nihil');
    $cek($ringkasan['status'] === 'draf', 'ringkasan mengikuti status laporan terkini');

    $daftarHariIni = Presensi::daftarKepatuhan($hariIni);
    $adaPetugas = false;
    foreach ($daftarHariIni as $baris) {
        if ((int) $baris['pengguna_id'] === $petugasLainId) {
            $adaPetugas = true;
            $cek((string) $baris['laporan_status'] === 'submitted', 'kepatuhan menampilkan laporan submitted');
        }
    }
    $cek($adaPetugas, 'petugas uji muncul di daftar kepatuhan');
    $cek(
        !in_array($kepalaId, array_map(static fn (array $b): int => (int) $b['pengguna_id'], $daftarHariIni), true),
        'Kepala UKS tidak masuk daftar kepatuhan'
    );

    $pdo->rollBack();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $e;
}

echo "Lulus: pengujian presensi kerja UKS dan laporan harian.\n";
