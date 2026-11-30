<?php
declare(strict_types=1);

/**
 * Laporan Kerja Harian.
 *
 * Isi laporan TIDAK diketik ulang: ringkasannya selalu dihitung dari
 * `layanan` yang dicatat pengguna itu pada tanggal bersangkutan (`void = 0`).
 * Submit hanyalah konfirmasi bahwa ringkasan itu sudah diperiksa.
 *
 * Aturan yang dijaga di sini (bukan di tombol tampilan):
 *   * satu laporan per (pengguna, tanggal), status draf -> submitted;
 *   * hari tanpa kunjungan wajib dikonfirmasi sebagai nihil;
 *   * submitted tidak bisa diubah petugas, hanya Kepala UKS dengan alasan;
 *   * layanan baru/perbaikan/void petugas pada hari yang sama mengembalikan
 *     laporan ke draf, KECUALI presensi pulang hari itu sudah tercatat
 *     (saat itu penanganannya menjadi wewenang Kepala UKS);
 *   * void oleh Kepala UKS TIDAK memicu draf; `jumlah_layanan` adalah salinan
 *     saat submit, bukan angka yang dihitung ulang otomatis.
 *
 * Semua perubahan dicatat di `laporan_harian_peristiwa` (append-only).
 */
final class LaporanHarian
{
    /** Panjang maksimal alasan/keterangan sesuai kolom VARCHAR(255). */
    private const MAKS_ALASAN = 255;

    /**
     * Satu baris laporan, atau null bila belum ada.
     *
     * @return array<string,mixed>|null
     */
    public static function data(int $penggunaId, string $tanggal): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM laporan_harian
              WHERE pengguna_id = ? AND tanggal = ?
              LIMIT 1'
        );
        $stmt->execute([$penggunaId, $tanggal]);
        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    /**
     * Status laporan. Belum ada baris dianggap masih draf.
     */
    public static function status(int $penggunaId, string $tanggal): string
    {
        $baris = self::data($penggunaId, $tanggal);

        return $baris === null ? 'draf' : (string) $baris['status'];
    }

    /**
     * Ringkasan otomatis dari data layanan pada hari itu.
     *
     * Satu baris = satu kunjungan. Urutan memakai waktu pencatatan supaya
     * tampilannya sama dengan urutan petugas memasuki data.
     *
     * @return array{status:string,jumlah:int,nihil:bool,baris:list<array<string,mixed>>,catatan:?string,submitted_at:?string,dibuka_kembali_pada:?string,alasan_dibuka_kembali:?string}
     */
    public static function ringkasan(int $penggunaId, string $tanggal): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT l.id, l.tanggal_layanan, l.keluhan, l.status, l.suhu,
                    s.nama AS siswa, s.kelas, k.nama AS kategori
               FROM layanan l
               JOIN siswa s ON s.id = l.siswa_id
          LEFT JOIN kategori_keluhan k ON k.id = l.kategori_keluhan_id
              WHERE l.dicatat_oleh = ?
                AND l.tanggal_layanan = ?
                AND l.void = 0
              ORDER BY l.created_at ASC, l.id ASC'
        );
        $stmt->execute([$penggunaId, $tanggal]);
        $baris = $stmt->fetchAll();

        $laporan = self::data($penggunaId, $tanggal);

        return [
            'status'               => $laporan === null ? 'draf' : (string) $laporan['status'],
            'jumlah'               => count($baris),
            'nihil'                => count($baris) === 0,
            'baris'                => $baris,
            'catatan'              => $laporan === null ? null : ($laporan['catatan'] === null ? null : (string) $laporan['catatan']),
            'submitted_at'         => $laporan === null || $laporan['submitted_at'] === null ? null : (string) $laporan['submitted_at'],
            'dibuka_kembali_pada'  => $laporan === null || $laporan['dibuka_kembali_pada'] === null ? null : (string) $laporan['dibuka_kembali_pada'],
            'alasan_dibuka_kembali' => $laporan === null || $laporan['alasan_dibuka_kembali'] === null ? null : (string) $laporan['alasan_dibuka_kembali'],
        ];
    }

    /**
     * Meng-submit laporan (konfirmasi akhir).
     *
     * Identitas pengguna datang dari pemanggil (rute memakai sesi), bukan
     * dari masukan form. Jumlah layanan dihitung ulang di dalam transaksi
     * yang sama dengan penulisan status, sehingga tidak ada celah antara
     * "melihat ringkasan" dan "mengonfirmasi".
     *
     * @throws InvalidArgumentException
     */
    public static function submit(int $penggunaId, string $tanggal, bool $nihil, string $catatan = ''): void
    {
        $catatan = trim($catatan);

        if (mb_strlen($catatan) > 1000) {
            throw new InvalidArgumentException('Catatan terlalu panjang (maksimal 1000 karakter).');
        }

        self::transaksi(static function (PDO $pdo) use ($penggunaId, $tanggal, $nihil, $catatan): void {
            self::validasiTanggal($tanggal);

            if (self::apakahKepala($pdo, $penggunaId)) {
                throw new InvalidArgumentException('Kepala UKS tidak menyusun laporan harian petugas.');
            }

            $pdo->prepare(
                "INSERT IGNORE INTO laporan_harian (pengguna_id, tanggal, status, nihil)
                 VALUES (?, ?, 'draf', 0)"
            )->execute([$penggunaId, $tanggal]);

            $cari = $pdo->prepare(
                'SELECT id, status FROM laporan_harian
                  WHERE pengguna_id = ? AND tanggal = ?
                  FOR UPDATE'
            );
            $cari->execute([$penggunaId, $tanggal]);
            $laporan = $cari->fetch();

            if ($laporan === false) {
                throw new RuntimeException('Laporan harian tidak dapat disiapkan.');
            }

            if ((string) $laporan['status'] === 'submitted') {
                throw new InvalidArgumentException('Laporan hari ini sudah disubmit.');
            }

            $hitung = $pdo->prepare(
                'SELECT COUNT(*) FROM layanan
                  WHERE dicatat_oleh = ? AND tanggal_layanan = ? AND void = 0'
            );
            $hitung->execute([$penggunaId, $tanggal]);
            $jumlah = (int) $hitung->fetchColumn();

            /*
             | Nihil bukan pilihan gaya: kalau memang tidak ada kunjungan,
             | pengguna harus memberi konfirmasi eksplisit lewat checkbox.
             */
            if ($jumlah === 0 && !$nihil) {
                throw new InvalidArgumentException('Laporan nihil perlu konfirmasi eksplisit.');
            }

            $nilaiNihil = $jumlah === 0 ? 1 : 0;
            $waktu      = date('Y-m-d H:i:s');

            $ubah = $pdo->prepare(
                "UPDATE laporan_harian
                    SET status = 'submitted', nihil = ?, jumlah_layanan = ?, catatan = ?,
                        submitted_at = ?, dibuka_kembali_oleh = NULL,
                        dibuka_kembali_pada = NULL, alasan_dibuka_kembali = NULL
                  WHERE id = ? AND status = 'draf'"
            );
            $ubah->execute([$nilaiNihil, $jumlah, $catatan === '' ? null : $catatan, $waktu, (int) $laporan['id']]);

            if ($ubah->rowCount() === 0) {
                throw new InvalidArgumentException('Laporan hari ini sudah disubmit.');
            }

            self::catatPeristiwa($pdo, (int) $laporan['id'], 'disubmit', $penggunaId, null, $waktu);
        });
    }

    /**
     * Kepala UKS membuka kembali laporan yang sudah disubmit.
     *
     * Alasan wajib, dan jejaknya tidak bisa dihapus. Peristiwa submit lama
     * tetap ada di tabel peristiwa walaupun kolom ringkasan dikosongkan.
     *
     * @throws InvalidArgumentException
     */
    public static function bukaKembali(int $laporanId, int $kepalaId, string $alasan): void
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan pembukaan kembali wajib diisi.');
        }

        if (mb_strlen($alasan) > self::MAKS_ALASAN) {
            throw new InvalidArgumentException('Alasan terlalu panjang (maksimal 255 karakter).');
        }

        self::transaksi(static function (PDO $pdo) use ($laporanId, $kepalaId, $alasan): void {
            self::pastiKepala($pdo, $kepalaId);

            $cari = $pdo->prepare('SELECT * FROM laporan_harian WHERE id = ? FOR UPDATE');
            $cari->execute([$laporanId]);
            $laporan = $cari->fetch();

            if ($laporan === false) {
                throw new InvalidArgumentException('Laporan harian tidak ditemukan.');
            }

            if ((string) $laporan['status'] !== 'submitted') {
                throw new InvalidArgumentException('Laporan ini masih berstatus draf.');
            }

            $waktu = date('Y-m-d H:i:s');

            $ubah = $pdo->prepare(
                "UPDATE laporan_harian
                    SET status = 'draf', submitted_at = NULL,
                        dibuka_kembali_oleh = ?, dibuka_kembali_pada = ?,
                        alasan_dibuka_kembali = ?
                  WHERE id = ? AND status = 'submitted'"
            );
            $ubah->execute([$kepalaId, $waktu, $alasan, $laporanId]);

            if ($ubah->rowCount() === 0) {
                throw new InvalidArgumentException('Laporan ini sudah dibuka kembali.');
            }

            self::catatPeristiwa($pdo, $laporanId, 'dibuka_kembali', $kepalaId, $alasan, $waktu);
        });
    }

    /**
     * Dipanggil Layanan::simpan() di dalam transaksi yang sama.
     *
     * Layanan baru mengubah isi laporan, jadi laporan submitted harus
     * kembali ke draf - kecuali pulang sudah tercatat (butuh Kepala UKS).
     */
    public static function setelahLayananBaru(int $penggunaId, string $tanggal, int $oleh): void
    {
        self::transaksi(static function (PDO $pdo) use ($penggunaId, $tanggal, $oleh): void {
            if (self::apakahKepala($pdo, $oleh)) {
                return;
            }

            self::kembalikanKeDraf(
                $pdo,
                $penggunaId,
                $tanggal,
                $oleh,
                'Layanan baru tercatat pada hari ini.'
            );
        });
    }

    /**
     * Dipanggil Layanan::perbarui() di dalam transaksi yang sama.
     *
     * Hanya perbaikan yang dilakukan petugas pada hari layanan yang sama
     * yang memicu draf. Tanggal lama ikut diperiksa bila tanggalnya diubah,
     * supaya laporan di kedua tanggal tidak menyimpan angka yang sudah usang.
     */
    public static function setelahLayananDiubah(
        int $penggunaId,
        string $tanggalLama,
        string $tanggalBaru,
        int $oleh
    ): void {
        self::transaksi(static function (PDO $pdo) use ($penggunaId, $tanggalLama, $tanggalBaru, $oleh): void {
            if (self::apakahKepala($pdo, $oleh)) {
                return;
            }

            $hariIni = date('Y-m-d');

            if ($tanggalBaru === $hariIni) {
                self::kembalikanKeDraf(
                    $pdo,
                    $penggunaId,
                    $tanggalBaru,
                    $oleh,
                    'Catatan layanan diperbaiki petugas pada hari ini.'
                );
            }

            if ($tanggalLama !== $tanggalBaru && $tanggalLama === $hariIni) {
                self::kembalikanKeDraf(
                    $pdo,
                    $penggunaId,
                    $tanggalLama,
                    $oleh,
                    'Catatan layanan dipindah dari tanggal ini oleh petugas.'
                );
            }
        });
    }

    /**
     * Dipanggil Layanan::batalkan() di dalam transaksi yang sama.
     *
     * Void oleh petugas pada hari layanan mengubah isi laporan yang mungkin
     * sudah disubmit, jadi laporannya kembali ke draf - selama pulang belum
     * tercatat. Void oleh Kepala UKS sengaja TIDAK memicu aturan ini.
     */
    public static function setelahLayananDibatalkan(
        int $penggunaId,
        string $tanggal,
        int $oleh,
        string $alasan
    ): void {
        self::transaksi(static function (PDO $pdo) use ($penggunaId, $tanggal, $oleh, $alasan): void {
            if (self::apakahKepala($pdo, $oleh)) {
                return;
            }

            if ($tanggal !== date('Y-m-d')) {
                return;
            }

            self::kembalikanKeDraf(
                $pdo,
                $penggunaId,
                $tanggal,
                $oleh,
                'Catatan layanan dibatalkan petugas pada hari ini: ' . $alasan
            );
        });
    }

    /**
     * Riwayat permanen sebuah laporan, urut waktu.
     *
     * @return list<array<string,mixed>>
     */
    public static function peristiwa(int $laporanId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT p.id, p.jenis, p.alasan, p.terjadi_pada, p.created_at,
                    p.oleh, u.nama AS oleh_nama
               FROM laporan_harian_peristiwa p
               JOIN pengguna u ON u.id = p.oleh
              WHERE p.laporan_id = ?
              ORDER BY p.terjadi_pada ASC, p.id ASC'
        );
        $stmt->execute([$laporanId]);

        return $stmt->fetchAll();
    }

    /**
     * Kembalikan laporan ke draf bila masih memungkinkan.
     *
     * Dipakai oleh kedua hook layanan. Pemeriksaan ulang dilakukan di sini,
     * di dalam transaksi pemanggil, dengan FOR UPDATE pada baris laporan.
     */
    private static function kembalikanKeDraf(
        PDO $pdo,
        int $penggunaId,
        string $tanggal,
        int $oleh,
        string $alasan
    ): void {
        $cari = $pdo->prepare(
            'SELECT id, status FROM laporan_harian
              WHERE pengguna_id = ? AND tanggal = ?
              FOR UPDATE'
        );
        $cari->execute([$penggunaId, $tanggal]);
        $laporan = $cari->fetch();

        if ($laporan === false || (string) $laporan['status'] !== 'submitted') {
            return;
        }

        /*
         | Pulang sudah tercatat: petugas tidak bisa mengulang presensi
         | pulang, jadi draf otomatis hanya akan membingungkan. Kepala UKS
         | yang membuka kembali laporan dengan alasan.
         */
        $presensi = $pdo->prepare(
            'SELECT jam_pulang FROM presensi_kerja
              WHERE pengguna_id = ? AND tanggal = ?
              LIMIT 1'
        );
        $presensi->execute([$penggunaId, $tanggal]);
        $baris = $presensi->fetch();

        if ($baris !== false && $baris['jam_pulang'] !== null) {
            return;
        }

        $waktu = date('Y-m-d H:i:s');
        $ubah  = $pdo->prepare(
            "UPDATE laporan_harian
                SET status = 'draf', submitted_at = NULL
              WHERE id = ? AND status = 'submitted'"
        );
        $ubah->execute([(int) $laporan['id']]);

        if ($ubah->rowCount() > 0) {
            self::catatPeristiwa($pdo, (int) $laporan['id'], 'dikembali_draf', $oleh, $alasan, $waktu);
        }
    }

    /** @throws InvalidArgumentException */
    private static function validasiTanggal(string $tanggal): void
    {
        if (tanggal_valid($tanggal) === null) {
            throw new InvalidArgumentException('Tanggal laporan tidak valid.');
        }

        if ($tanggal > date('Y-m-d')) {
            throw new InvalidArgumentException('Laporan tidak dapat dibuat untuk tanggal mendatang.');
        }
    }

    private static function apakahKepala(PDO $pdo, int $penggunaId): bool
    {
        $stmt = $pdo->prepare('SELECT role FROM pengguna WHERE id = ? LIMIT 1');
        $stmt->execute([$penggunaId]);
        $role = $stmt->fetchColumn();

        return $role === 'kepala_uks';
    }

    /** @throws InvalidArgumentException */
    private static function pastiKepala(PDO $pdo, int $penggunaId): void
    {
        if (!self::apakahKepala($pdo, $penggunaId)) {
            throw new InvalidArgumentException('Hanya Kepala UKS yang dapat melakukan tindakan ini.');
        }
    }

    private static function catatPeristiwa(
        PDO $pdo,
        int $laporanId,
        string $jenis,
        int $oleh,
        ?string $alasan,
        string $waktu
    ): void {
        $stmt = $pdo->prepare(
            'INSERT INTO laporan_harian_peristiwa
                (laporan_id, jenis, oleh, alasan, terjadi_pada)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$laporanId, $jenis, $oleh, $alasan, $waktu]);
    }

    /**
     * Transaksi yang bisa dipanggil dari dalam transaksi Layanan.
     * Bila pemanggil sudah membuka transaksi, transaksi itu yang dipakai.
     *
     * @template T
     * @param callable(PDO):T $kerja
     * @return T
     */
    private static function transaksi(callable $kerja): mixed
    {
        $pdo   = Database::pdo();
        $milik = !$pdo->inTransaction();

        if ($milik) {
            $pdo->beginTransaction();
        }

        try {
            $hasil = $kerja($pdo);

            if ($milik) {
                $pdo->commit();
            }

            return $hasil;
        } catch (Throwable $e) {
            if ($milik && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }
}
