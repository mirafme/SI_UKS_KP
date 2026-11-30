<?php
declare(strict_types=1);

/**
 * Presensi Kerja UKS.
 *
 * Ini MEKANISME KONTROL PELAPORAN, bukan absensi kepegawaian. Presensi pulang
 * hanya terbuka bila laporan harian hari itu sudah submitted, kecuali Kepala
 * UKS membuka kuncinya untuk satu pemakaian. Aturan dicek ulang di server di
 * dalam transaksi, termasuk bila pengguna mengakses rute secara langsung.
 *
 * Penanda terlambat/pulang awal bersifat informasi, bukan penghalang, dan
 * hanya dihitung bila shift pegawai sudah diatur. Kunci darurat, pembukaan
 * kembali laporan, dan setiap perubahan status tercatat permanen di
 * `presensi_kerja_peristiwa` (append-only).
 */
final class Presensi
{
    /** Panjang maksimal alasan/keterangan sesuai kolom VARCHAR(255). */
    private const MAKS_ALASAN = 255;

    /**
     * Jam mulai dan selesai shift pegawai. Null berarti belum diatur.
     *
     * @return array{mulai:?string,selesai:?string}
     */
    public static function shift(int $penggunaId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT shift_mulai, shift_selesai FROM pengguna WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$penggunaId]);
        $baris = $stmt->fetch();

        if ($baris === false) {
            throw new InvalidArgumentException('Pengguna tidak ditemukan.');
        }

        return [
            'mulai'   => $baris['shift_mulai'] === null ? null : (string) $baris['shift_mulai'],
            'selesai' => $baris['shift_selesai'] === null ? null : (string) $baris['shift_selesai'],
        ];
    }

    /**
     * Mengatur shift per pegawai. Hanya Kepala UKS.
     *
     * Kosongkan kedua kolom untuk menyatakan "belum diatur". Bila salah satu
     * diisi, keduanya wajib diisi dan jam selesai harus setelah jam mulai.
     *
     * @throws InvalidArgumentException
     */
    public static function aturShift(int $penggunaId, ?string $mulai, ?string $selesai, int $kepalaId): void
    {
        $bersihMulai   = self::bersihJam($mulai);
        $bersihSelesai = self::bersihJam($selesai);

        if (($bersihMulai === null) !== ($bersihSelesai === null)) {
            throw new InvalidArgumentException('Jam mulai dan jam selesai wajib diisi berdua.');
        }

        if ($bersihMulai !== null && $bersihSelesai !== null && $bersihSelesai <= $bersihMulai) {
            throw new InvalidArgumentException('Jam selesai shift harus setelah jam mulai.');
        }

        self::transaksi(static function (PDO $pdo) use ($penggunaId, $bersihMulai, $bersihSelesai, $kepalaId): void {
            self::pastiKepala($pdo, $kepalaId);

            $ubah = $pdo->prepare(
                'UPDATE pengguna SET shift_mulai = ?, shift_selesai = ? WHERE id = ?'
            );
            $ubah->execute([$bersihMulai, $bersihSelesai, $penggunaId]);

            if ($ubah->rowCount() === 0) {
                $cari = $pdo->prepare('SELECT id FROM pengguna WHERE id = ?');
                $cari->execute([$penggunaId]);

                if ($cari->fetchColumn() === false) {
                    throw new InvalidArgumentException('Pengguna tidak ditemukan.');
                }
            }
        });
    }

    /**
     * Baris presensi satu pegawai pada satu tanggal, atau null.
     *
     * @return array<string,mixed>|null
     */
    public static function data(int $penggunaId, string $tanggal): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM presensi_kerja
              WHERE pengguna_id = ? AND tanggal = ?
              LIMIT 1'
        );
        $stmt->execute([$penggunaId, $tanggal]);
        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    /**
     * Keadaan ringkas untuk kartu "Hari ini" dan halaman presensi.
     *
     * @return array{tanggal:string,status_hari:string,datang:?string,pulang:?string,laporan:string,laporan_submitted:bool,kunci_tersedia:bool,terkunci:bool,aksi:string,shift_diatur:bool,terlambat:bool,pulang_awal:bool}
     */
    public static function statusHari(int $penggunaId, string $tanggal): array
    {
        $presensi = self::data($penggunaId, $tanggal);
        $shift    = self::shift($penggunaId);
        $laporan  = LaporanHarian::status($penggunaId, $tanggal);

        $datang  = $presensi === null || $presensi['jam_datang'] === null ? null : (string) $presensi['jam_datang'];
        $pulang  = $presensi === null || $presensi['jam_pulang'] === null ? null : (string) $presensi['jam_pulang'];
        $status  = $presensi === null ? 'bertugas' : (string) $presensi['status_hari'];
        $submitted = $laporan === 'submitted';
        $kunci   = $presensi !== null
            && $presensi['kunci_dibuka_oleh'] !== null
            && $presensi['kunci_digunakan_pada'] === null;

        if ($status === 'tidak_bertugas') {
            $aksi = 'tidak_bertugas';
        } elseif ($datang === null) {
            $aksi = 'datang';
        } elseif ($pulang !== null) {
            $aksi = 'selesai';
        } elseif ($submitted || $kunci) {
            $aksi = 'pulang';
        } else {
            $aksi = 'submit';
        }

        return [
            'tanggal'           => $tanggal,
            'status_hari'       => $status,
            'datang'            => $datang,
            'pulang'            => $pulang,
            'laporan'           => $laporan,
            'laporan_submitted' => $submitted,
            'kunci_tersedia'    => $kunci,
            'terkunci'          => $pulang === null && !$submitted && !$kunci && $status === 'bertugas',
            'aksi'              => $aksi,
            'shift_diatur'      => $shift['mulai'] !== null && $shift['selesai'] !== null,
            'terlambat'         => $presensi !== null && (int) $presensi['terlambat'] === 1,
            'pulang_awal'       => $presensi !== null && (int) $presensi['pulang_awal'] === 1,
        ];
    }

    /**
     * Catat presensi datang. Bebas jam, sekali per pegawai per tanggal.
     *
     * @param string|null $jam dipakai pengujian; null = waktu sekarang
     *
     * @throws InvalidArgumentException
     */
    public static function datang(int $penggunaId, string $tanggal, ?string $jam = null): void
    {
        $jam = self::waktu($jam);

        self::transaksi(static function (PDO $pdo) use ($penggunaId, $tanggal, $jam): void {
            self::validasiTanggal($tanggal);

            if (self::apakahKepala($pdo, $penggunaId)) {
                throw new InvalidArgumentException('Kepala UKS tidak wajib mencatat presensi kerja.');
            }

            $presensi = self::cariAtauBuat($pdo, $penggunaId, $tanggal);

            if ((string) $presensi['status_hari'] !== 'bertugas') {
                throw new InvalidArgumentException('Tanggal ini ditandai tidak bertugas.');
            }

            if ($presensi['jam_datang'] !== null) {
                throw new InvalidArgumentException('Presensi datang hari ini sudah tercatat.');
            }

            $shift     = self::shift($penggunaId);
            $terlambat = self::hitungTerlambat($shift['mulai'], $jam);

            $ubah = $pdo->prepare(
                'UPDATE presensi_kerja
                    SET jam_datang = ?, terlambat = ?
                  WHERE id = ? AND jam_datang IS NULL'
            );
            $ubah->execute([$jam, $terlambat, (int) $presensi['id']]);

            if ($ubah->rowCount() === 0) {
                throw new InvalidArgumentException('Presensi datang hari ini sudah tercatat.');
            }

            self::catatPeristiwa($pdo, (int) $presensi['id'], 'datang', $penggunaId, null, $jam);
        });
    }

    /**
     * Catat presensi pulang.
     *
     * Ditolak bila laporan harian belum submitted dan kunci darurat tidak
     * tersedia. Kunci darurat hanya dipakai sekali: setelah pemakaian, kolom
     * `kunci_digunakan_pada` diisi, tetapi jejak pembukaannya tetap ada.
     *
     * @param string|null $jam dipakai pengujian; null = waktu sekarang
     *
     * @throws InvalidArgumentException
     */
    public static function pulang(
        int $penggunaId,
        string $tanggal,
        string $alasanPulangAwal = '',
        ?string $jam = null
    ): void {
        $jam    = self::waktu($jam);
        $alasan = trim($alasanPulangAwal);

        if (mb_strlen($alasan) > self::MAKS_ALASAN) {
            throw new InvalidArgumentException('Alasan terlalu panjang (maksimal 255 karakter).');
        }

        self::transaksi(static function (PDO $pdo) use ($penggunaId, $tanggal, $jam, $alasan): void {
            self::validasiTanggal($tanggal);

            if (self::apakahKepala($pdo, $penggunaId)) {
                throw new InvalidArgumentException('Kepala UKS tidak wajib mencatat presensi kerja.');
            }

            $presensi = self::cariAtauBuat($pdo, $penggunaId, $tanggal);

            if ((string) $presensi['status_hari'] !== 'bertugas') {
                throw new InvalidArgumentException('Tanggal ini ditandai tidak bertugas.');
            }

            if ($presensi['jam_datang'] === null) {
                throw new InvalidArgumentException('Catat presensi datang terlebih dahulu.');
            }

            if ($presensi['jam_pulang'] !== null) {
                throw new InvalidArgumentException('Presensi pulang hari ini sudah tercatat.');
            }

            /*
             | Cek ulang di server, di dalam transaksi yang sama. Memakai
             | FOR UPDATE supaya submit laporan yang bersamaan tidak bisa
             | mengubah status di tengah jalan.
             */
            $laporan = $pdo->prepare(
                'SELECT status FROM laporan_harian
                  WHERE pengguna_id = ? AND tanggal = ?
                  FOR UPDATE'
            );
            $laporan->execute([$penggunaId, $tanggal]);
            $status = $laporan->fetchColumn();
            $submitted = $status === 'submitted';

            $kunciTersedia = $presensi['kunci_dibuka_oleh'] !== null
                && $presensi['kunci_digunakan_pada'] === null;

            if (!$submitted && !$kunciTersedia) {
                throw new InvalidArgumentException('Selesaikan dan submit laporan harian dulu.');
            }

            $shift      = self::shift($penggunaId);
            $pulangAwal = self::hitungPulangAwal($shift['selesai'], $jam);

            if ($pulangAwal === 1 && $alasan === '') {
                throw new InvalidArgumentException('Alasan pulang lebih awal wajib diisi.');
            }

            $pakaiKunci = !$submitted && $kunciTersedia;
            $waktuKunci = $pakaiKunci ? $jam : $presensi['kunci_digunakan_pada'];

            $ubah = $pdo->prepare(
                'UPDATE presensi_kerja
                    SET jam_pulang = ?, pulang_awal = ?, alasan_pulang_awal = ?,
                        kunci_digunakan_pada = ?
                  WHERE id = ? AND jam_pulang IS NULL'
            );
            $ubah->execute([
                $jam,
                $pulangAwal,
                $pulangAwal === 1 ? $alasan : null,
                $waktuKunci,
                (int) $presensi['id'],
            ]);

            if ($ubah->rowCount() === 0) {
                throw new InvalidArgumentException('Presensi pulang hari ini sudah tercatat.');
            }

            if ($pakaiKunci) {
                self::catatPeristiwa($pdo, (int) $presensi['id'], 'kunci_digunakan', $penggunaId, null, $jam);
            }

            self::catatPeristiwa($pdo, (int) $presensi['id'], 'pulang', $penggunaId, $alasan === '' ? null : $alasan, $jam);
        });
    }

    /**
     * Kepala UKS membuka kunci pulang untuk SATU pemakaian.
     *
     * Kunci yang sudah dipakai habis dengan sendirinya. Untuk pemakaian
     * berikutnya Kepala UKS membuka lagi dengan alasan baru; jejak lama tetap
     * tersimpan permanen.
     *
     * @throws InvalidArgumentException
     */
    public static function bukaKunci(int $presensiId, int $kepalaId, string $alasan): void
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan pembukaan kunci wajib diisi.');
        }

        if (mb_strlen($alasan) > self::MAKS_ALASAN) {
            throw new InvalidArgumentException('Alasan terlalu panjang (maksimal 255 karakter).');
        }

        self::transaksi(static function (PDO $pdo) use ($presensiId, $kepalaId, $alasan): void {
            self::pastiKepala($pdo, $kepalaId);

            $cari = $pdo->prepare('SELECT id FROM presensi_kerja WHERE id = ? FOR UPDATE');
            $cari->execute([$presensiId]);

            if ($cari->fetchColumn() === false) {
                throw new InvalidArgumentException('Data presensi tidak ditemukan.');
            }

            $waktu = date('Y-m-d H:i:s');
            $ubah  = $pdo->prepare(
                'UPDATE presensi_kerja
                    SET kunci_dibuka_oleh = ?, kunci_dibuka_pada = ?,
                        alasan_buka_kunci = ?, kunci_digunakan_pada = NULL
                  WHERE id = ?'
            );
            $ubah->execute([$kepalaId, $waktu, $alasan, $presensiId]);

            self::catatPeristiwa($pdo, $presensiId, 'kunci_dibuka', $kepalaId, $alasan, $waktu);
        });
    }

    /**
     * Kepala UKS menandai seorang pegawai tidak bertugas pada tanggal itu.
     *
     * Hari tersebut tidak diwajibkan presensi/laporan dan tidak dihitung
     * sebagai pelanggaran. Keterangan wajib diisi.
     *
     * @throws InvalidArgumentException
     */
    public static function tandaiTidakBertugas(int $presensiId, int $kepalaId, string $keterangan): void
    {
        $keterangan = trim($keterangan);

        if ($keterangan === '') {
            throw new InvalidArgumentException('Keterangan tidak bertugas wajib diisi.');
        }

        if (mb_strlen($keterangan) > self::MAKS_ALASAN) {
            throw new InvalidArgumentException('Keterangan terlalu panjang (maksimal 255 karakter).');
        }

        self::transaksi(static function (PDO $pdo) use ($presensiId, $kepalaId, $keterangan): void {
            self::pastiKepala($pdo, $kepalaId);

            $cari = $pdo->prepare(
                'SELECT status_hari, jam_datang, jam_pulang FROM presensi_kerja WHERE id = ? FOR UPDATE'
            );
            $cari->execute([$presensiId]);
            $baris = $cari->fetch();

            if ($baris === false) {
                throw new InvalidArgumentException('Data presensi tidak ditemukan.');
            }

            if ($baris['jam_datang'] !== null || $baris['jam_pulang'] !== null) {
                throw new InvalidArgumentException('Tanggal ini sudah ada presensi, jadi tidak dapat ditandai tidak bertugas.');
            }

            if ((string) $baris['status_hari'] === 'tidak_bertugas') {
                throw new InvalidArgumentException('Tanggal ini sudah ditandai tidak bertugas.');
            }

            $waktu = date('Y-m-d H:i:s');
            $ubah  = $pdo->prepare(
                "UPDATE presensi_kerja
                    SET status_hari = 'tidak_bertugas', keterangan_tidak_bertugas = ?
                  WHERE id = ? AND status_hari = 'bertugas'"
            );
            $ubah->execute([$keterangan, $presensiId]);

            if ($ubah->rowCount() === 0) {
                throw new InvalidArgumentException('Tanggal ini sudah ditandai tidak bertugas.');
            }

            self::catatPeristiwa($pdo, $presensiId, 'tidak_bertugas', $kepalaId, $keterangan, $waktu);
        });
    }

    /**
     * Mengembalikan penanda ke "bertugas". Alasan wajib, tercatat permanen.
     *
     * @throws InvalidArgumentException
     */
    public static function tandaiBertugasKembali(int $presensiId, int $kepalaId, string $alasan): void
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan wajib diisi.');
        }

        if (mb_strlen($alasan) > self::MAKS_ALASAN) {
            throw new InvalidArgumentException('Alasan terlalu panjang (maksimal 255 karakter).');
        }

        self::transaksi(static function (PDO $pdo) use ($presensiId, $kepalaId, $alasan): void {
            self::pastiKepala($pdo, $kepalaId);

            $cari = $pdo->prepare('SELECT status_hari FROM presensi_kerja WHERE id = ? FOR UPDATE');
            $cari->execute([$presensiId]);

            if ($cari->fetchColumn() === false) {
                throw new InvalidArgumentException('Data presensi tidak ditemukan.');
            }

            $waktu = date('Y-m-d H:i:s');
            $ubah  = $pdo->prepare(
                "UPDATE presensi_kerja
                    SET status_hari = 'bertugas', keterangan_tidak_bertugas = NULL
                  WHERE id = ? AND status_hari = 'tidak_bertugas'"
            );
            $ubah->execute([$presensiId]);

            if ($ubah->rowCount() === 0) {
                throw new InvalidArgumentException('Tanggal ini memang sudah bertugas.');
            }

            self::catatPeristiwa($pdo, $presensiId, 'bertugas_kembali', $kepalaId, $alasan, $waktu);
        });
    }

    /**
     * Daftar kepatuhan pegawai pada satu tanggal untuk halaman Kepala UKS.
     *
     * Baris presensi dibuat kosong bila pegawai belum beraksi, supaya Kepala
     * UKS tetap melihat siapa yang belum datang/melapor.
     *
     * @return list<array<string,mixed>>
     */
    public static function daftarKepatuhan(string $tanggal): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT u.id AS pengguna_id, u.nama, u.username,
                    u.shift_mulai, u.shift_selesai,
                    pk.id AS presensi_id, pk.status_hari,
                    pk.keterangan_tidak_bertugas, pk.jam_datang, pk.jam_pulang,
                    pk.terlambat, pk.pulang_awal, pk.alasan_pulang_awal,
                    pk.kunci_dibuka_oleh, pk.kunci_dibuka_pada,
                    pk.alasan_buka_kunci, pk.kunci_digunakan_pada,
                    k.nama AS kunci_oleh_nama,
                    lh.id AS laporan_id, lh.status AS laporan_status,
                    lh.submitted_at, lh.jumlah_layanan,
                    lh.dibuka_kembali_oleh, lh.dibuka_kembali_pada,
                    lh.alasan_dibuka_kembali, b.nama AS dibuka_oleh_nama
               FROM pengguna u
          LEFT JOIN presensi_kerja pk
                 ON pk.pengguna_id = u.id AND pk.tanggal = ?
          LEFT JOIN laporan_harian lh
                 ON lh.pengguna_id = u.id AND lh.tanggal = ?
          LEFT JOIN pengguna k ON k.id = pk.kunci_dibuka_oleh
          LEFT JOIN pengguna b ON b.id = lh.dibuka_kembali_oleh
              WHERE u.aktif = 1 AND u.role = \'petugas_uks\'
              ORDER BY u.nama ASC'
        );
        $stmt->execute([$tanggal, $tanggal]);

        return $stmt->fetchAll();
    }

    /**
     * Riwayat permanen sebuah presensi, urut waktu.
     *
     * @return list<array<string,mixed>>
     */
    public static function peristiwa(int $presensiId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT p.id, p.jenis, p.alasan, p.terjadi_pada, p.created_at,
                    p.oleh, u.nama AS oleh_nama
               FROM presensi_kerja_peristiwa p
               JOIN pengguna u ON u.id = p.oleh
              WHERE p.presensi_id = ?
              ORDER BY p.terjadi_pada ASC, p.id ASC'
        );
        $stmt->execute([$presensiId]);

        return $stmt->fetchAll();
    }

    /**
     * Ambil atau buat baris presensi tanpa mencatat datang.
     *
     * Dipakai halaman Kepala UKS sebelum menandai tidak bertugas atau
     * membuka kunci untuk pegawai yang belum berinteraksi dengan presensi.
     *
     * @return array<string,mixed>
     */
    public static function ambilAtauBuat(int $penggunaId, string $tanggal): array
    {
        return self::transaksi(static function (PDO $pdo) use ($penggunaId, $tanggal): array {
            self::validasiTanggal($tanggal);

            return self::cariAtauBuat($pdo, $penggunaId, $tanggal);
        });
    }

    /**
     * Ambil atau buat baris presensi, lalu kunci baris itu untuk ditulis.
     *
     * INSERT IGNORE memakai kunci UNIQUE (pengguna_id, tanggal), jadi dua
     * permintaan bersamaan tidak menghasilkan dua baris.
     *
     * @return array<string,mixed>
     */
    private static function cariAtauBuat(PDO $pdo, int $penggunaId, string $tanggal): array
    {
        $pdo->prepare(
            'INSERT IGNORE INTO presensi_kerja (pengguna_id, tanggal, status_hari)
             VALUES (?, ?, \'bertugas\')'
        )->execute([$penggunaId, $tanggal]);

        $stmt = $pdo->prepare(
            'SELECT * FROM presensi_kerja
              WHERE pengguna_id = ? AND tanggal = ?
              FOR UPDATE'
        );
        $stmt->execute([$penggunaId, $tanggal]);
        $baris = $stmt->fetch();

        if ($baris === false) {
            throw new RuntimeException('Data presensi tidak dapat disiapkan.');
        }

        return $baris;
    }

    /** 1 bila datang setelah jam mulai shift; 0 bila shift belum diatur. */
    private static function hitungTerlambat(?string $shiftMulai, string $jam): int
    {
        if ($shiftMulai === null) {
            return 0;
        }

        return substr($jam, 11, 8) > $shiftMulai ? 1 : 0;
    }

    /** 1 bila pulang sebelum jam selesai shift; 0 bila shift belum diatur. */
    private static function hitungPulangAwal(?string $shiftSelesai, string $jam): int
    {
        if ($shiftSelesai === null) {
            return 0;
        }

        return substr($jam, 11, 8) < $shiftSelesai ? 1 : 0;
    }

    private static function bersihJam(?string $nilai): ?string
    {
        if ($nilai === null || trim($nilai) === '') {
            return null;
        }

        $nilai = trim($nilai);

        if (preg_match('/\A([01]\d|2[0-3]):[0-5]\d\z/', $nilai) !== 1) {
            throw new InvalidArgumentException('Jam harus ditulis HH:MM, contoh 07:00.');
        }

        return $nilai . ':00';
    }

    private static function waktu(?string $nilai): string
    {
        if ($nilai === null) {
            return date('Y-m-d H:i:s');
        }

        $waktu = strtotime($nilai);

        if ($waktu === false || date('Y-m-d H:i:s', $waktu) !== $nilai) {
            throw new InvalidArgumentException('Waktu tidak valid.');
        }

        return $nilai;
    }

    /** @throws InvalidArgumentException */
    private static function validasiTanggal(string $tanggal): void
    {
        if (tanggal_valid($tanggal) === null) {
            throw new InvalidArgumentException('Tanggal presensi tidak valid.');
        }

        if ($tanggal > date('Y-m-d')) {
            throw new InvalidArgumentException('Presensi tidak dapat dibuat untuk tanggal mendatang.');
        }
    }

    private static function apakahKepala(PDO $pdo, int $penggunaId): bool
    {
        $stmt = $pdo->prepare('SELECT role FROM pengguna WHERE id = ? LIMIT 1');
        $stmt->execute([$penggunaId]);

        return $stmt->fetchColumn() === 'kepala_uks';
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
        int $presensiId,
        string $jenis,
        int $oleh,
        ?string $alasan,
        string $waktu
    ): void {
        $stmt = $pdo->prepare(
            'INSERT INTO presensi_kerja_peristiwa
                (presensi_id, jenis, oleh, alasan, terjadi_pada)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$presensiId, $jenis, $oleh, $alasan, $waktu]);
    }

    /**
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
