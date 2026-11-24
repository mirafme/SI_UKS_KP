<?php
declare(strict_types=1);

/**
 * Data contoh (dummy) untuk demo dashboard dan halaman Analitik.
 *
 * Dipakai oleh tools/seed-demo.php dan tools/hapus-demo.php.
 *
 * Prinsip:
 *  - HANYA untuk pengembangan/demo. Bukan data produksi.
 *  - Baris yang disisipkan dicatat di tabel pembukuan `_seed_demo`, sehingga
 *    bisa dibersihkan tanpa menyentuh data lain sama sekali.
 *  - Tabel `_seed_demo` sengaja di luar skema produk (sql/schema.sql) dan
 *    harus dibuang sebelum serah terima.
 *  - Pembangkitnya deterministik: benih acak tetap, sehingga data demo yang
 *    sama dihasilkan berulang kali. Tanggal bergeser mengikuti hari ini.
 *  - Skrip menolak berjalan bila sudah ada layanan NON-demo, supaya data
 *    sungguhan tidak tercampur tanpa disadari. Gunakan --izinkan-campur bila
 *    memang ingin menambah data demo di samping data lain.
 */
final class DemoSeed
{
    /** Tabel pembukuan baris demo. */
    public const TABEL = '_seed_demo';

    /** Panjang riwayat demo, dalam hari kalender (sekitar 13 bulan). */
    private const PANJANG_HARI = 400;

    /** Benih tetap: mengubah angka ini mengubah pola data demo. */
    private const BENIH = 20261015;

    /**
     * Buat tabel pembukuan bila belum ada.
     */
    public static function pastikanTabel(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `' . self::TABEL . '` ('
            . ' `layanan_id` INT UNSIGNED NOT NULL,'
            . ' `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,'
            . ' PRIMARY KEY (`layanan_id`)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    private static function tabelAda(PDO $pdo): bool
    {
        $stmt = $pdo->query("SHOW TABLES LIKE '" . self::TABEL . "'");

        return $stmt !== false && $stmt->fetchColumn() !== false;
    }

    /**
     * Rencana data contoh, dibangkitkan dari siswa & master yang ada.
     *
     * Dipakai mode --dry-run supaya jumlah dan rentangnya bisa diperiksa
     * tanpa menyentuh basis data.
     *
     * @return list<array<string,mixed>>
     */
    public static function rencana(PDO $pdo): array
    {
        $ref = self::siapkanAcuan($pdo);

        return self::bangunEntri(
            $ref['siswa'],
            array_map('strval', array_keys($ref['kategori'])),
            array_map('strval', array_keys($ref['tindakan'])),
            array_map('strval', array_keys($ref['obat'])),
            $ref['tindakanWajib'],
            array_map('strval', array_keys($ref['gejala']))
        );
    }

    /**
     * Hapus seluruh baris yang tercatat di tabel pembukuan.
     *
     * Urutan penting: relasi (layanan_tindakan/layanan_obat) lebih dulu karena
     * semua foreign key memakai ON DELETE RESTRICT.
     *
     * @return int jumlah layanan yang dihapus
     */
    public static function bersihkan(PDO $pdo): int
    {
        if (!self::tabelAda($pdo)) {
            return 0;
        }

        $ids = array_map('intval', $pdo->query(
            'SELECT `layanan_id` FROM `' . self::TABEL . '`'
        )->fetchAll(PDO::FETCH_COLUMN));

        if ($ids === []) {
            return 0;
        }

        $tanda = implode(',', array_fill(0, count($ids), '?'));

        $pdo->prepare("DELETE FROM `layanan_gejala`   WHERE `layanan_id` IN ({$tanda})")->execute($ids);
        $pdo->prepare("DELETE FROM `layanan_peristiwa` WHERE `layanan_id` IN ({$tanda})")->execute($ids);
        $pdo->prepare("DELETE FROM `layanan_obat`    WHERE `layanan_id` IN ({$tanda})")->execute($ids);
        $pdo->prepare("DELETE FROM `layanan_tindakan` WHERE `layanan_id` IN ({$tanda})")->execute($ids);
        $pdo->prepare("DELETE FROM `layanan`          WHERE `id`         IN ({$tanda})")->execute($ids);

        $pdo->exec('DELETE FROM `' . self::TABEL . '`');

        return count($ids);
    }

    /**
     * Apakah masih ada baris demo di basis data.
     */
    public static function adaDataDemo(PDO $pdo): bool
    {
        if (!self::tabelAda($pdo)) {
            return false;
        }

        return (int) $pdo->query('SELECT COUNT(*) FROM `' . self::TABEL . '`')->fetchColumn() > 0;
    }

    /**
     * Bersihkan lalu isi ulang data contoh.
     *
     * @return array{dihapus:int,layanan:int,tindakan:int,obat:int,gejala:int,peristiwa:int,ditutup:int,void:int,dilewati:list<string>}
     */
    public static function jalankan(PDO $pdo, bool $dryRun = false, bool $izinkanDataLain = false): array
    {
        $hasil = [
            'dihapus'   => 0,
            'layanan'   => 0,
            'tindakan'  => 0,
            'obat'      => 0,
            'gejala'    => 0,
            'peristiwa' => 0,
            'ditutup'   => 0,
            'void'      => 0,
            'dilewati'  => [],
        ];

        if ($dryRun) {
            $entri = self::rencana($pdo);
            $hasil['layanan'] = count($entri);

            foreach ($entri as $baris) {
                if (($baris['void'] ?? false) === true) {
                    $hasil['void']++;
                }
                if (($baris['hasil_akhir'] ?? null) !== null) {
                    $hasil['ditutup']++;
                }
                foreach ((array) $baris['tindakan'] as $_) {
                    $hasil['tindakan']++;
                }
                foreach ((array) $baris['obat'] as $_) {
                    $hasil['obat']++;
                }
                foreach ((array) $baris['gejala'] as $_) {
                    $hasil['gejala']++;
                }
            }

            return $hasil;
        }

        if (!$izinkanDataLain) {
            self::pastikanTidakMencampur($pdo);
        }

        self::pastikanTabel($pdo);

        $pdo->beginTransaction();

        try {
            $hasil['dihapus'] = self::bersihkan($pdo);

            $ref = self::siapkanAcuan($pdo);
            $entri = self::bangunEntri(
                $ref['siswa'],
                array_map('strval', array_keys($ref['kategori'])),
                array_map('strval', array_keys($ref['tindakan'])),
                array_map('strval', array_keys($ref['obat'])),
                $ref['tindakanWajib'],
                array_map('strval', array_keys($ref['gejala']))
            );

            $insLayanan = $pdo->prepare(
                'INSERT INTO `layanan`
                   (`siswa_id`, `tanggal_layanan`, `kelas_saat_itu`, `keluhan`,
                    `kategori_keluhan_id`, `suhu`, `status`, `keterangan_tindak_lanjut`,
                    `hasil_akhir`, `selesai_pada`, `ditutup_oleh`,
                    `dicatat_oleh`, `created_at`, `updated_at`,
                    `void`, `alasan_void`, `void_oleh`, `void_pada`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insTindakan = $pdo->prepare(
                'INSERT INTO `layanan_tindakan` (`layanan_id`, `tindakan_id`) VALUES (?, ?)'
            );
            $insObat = $pdo->prepare(
                'INSERT INTO `layanan_obat` (`layanan_id`, `obat_id`, `dosis`) VALUES (?, ?, ?)'
            );
            $insGejala = $pdo->prepare(
                'INSERT INTO `layanan_gejala` (`layanan_id`, `gejala_id`) VALUES (?, ?)'
            );
            $insPeristiwa = $pdo->prepare(
                'INSERT INTO `layanan_peristiwa`
                    (`layanan_id`, `jenis`, `dari_status`, `ke_status`, `keterangan`, `dicatat_oleh`, `terjadi_pada`)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insCatat = $pdo->prepare(
                'INSERT INTO `' . self::TABEL . '` (`layanan_id`) VALUES (?)'
            );

            $hariIni = new DateTimeImmutable('today');

            foreach ($entri as $baris) {
                $nisn = (string) $baris['nisn'];

                if (!isset($ref['siswa'][$nisn])) {
                    $hasil['dilewati'][] = $nisn;
                    continue;
                }

                $tanggal = $hariIni
                    ->modify('-' . (int) $baris['hari_lalu'] . ' day')
                    ->format('Y-m-d');

                $waktu = $tanggal . ' ' . (string) $baris['jam'] . ':00';
                $void  = ($baris['void'] ?? false) === true;

                $voidPada = null;
                if ($void) {
                    $voidPada = date('Y-m-d H:i:s', strtotime($waktu . ' +' . (2 + (int) $baris['void_jam']) . ' hours'));
                }

                $selesaiPada = null;
                if (($baris['hasil_akhir'] ?? null) !== null) {
                    $selesaiPada = date(
                        'Y-m-d H:i:s',
                        strtotime($waktu . ' +' . (int) $baris['selesai_jam'] . ' hours')
                    );
                }

                $statusDiubahPada = null;
                if (($baris['status_diubah'] ?? false) === true) {
                    $statusDiubahPada = date('Y-m-d H:i:s', strtotime($waktu . ' +1 hour'));
                }

                $insLayanan->execute([
                    $ref['siswa'][$nisn]['id'],
                    $tanggal,
                    $ref['siswa'][$nisn]['kelas'],
                    (string) $baris['keluhan'],
                    $baris['kategori'] !== null ? ($ref['kategori'][(string) $baris['kategori']] ?? null) : null,
                    $baris['suhu'] === null ? null : (float) $baris['suhu'],
                    (string) $baris['status'],
                    (string) $baris['keterangan'],
                    $baris['hasil_akhir'] ?? null,
                    $selesaiPada,
                    $selesaiPada !== null ? $ref['petugas'] : null,
                    $ref['petugas'],
                    $waktu,
                    $waktu,
                    $void ? 1 : 0,
                    $void ? (string) $baris['alasan_void'] : null,
                    $void ? $ref['kepala'] : null,
                    $voidPada,
                ]);

                $layananId = (int) $pdo->lastInsertId();
                $insCatat->execute([$layananId]);
                $hasil['layanan']++;

                if ($void) {
                    $hasil['void']++;
                }

                if ($selesaiPada !== null) {
                    $hasil['ditutup']++;
                }

                // Timeline kasus selalu dimulai dari "dibuat", lalu peristiwa
                // lain mengikuti waktunya masing-masing.
                $insPeristiwa->execute([
                    $layananId, 'dibuat', null, (string) $baris['status'], null, $ref['petugas'], $waktu,
                ]);
                $hasil['peristiwa']++;

                if ($statusDiubahPada !== null) {
                    $insPeristiwa->execute([
                        $layananId,
                        'status_diubah',
                        'di_uks',
                        (string) $baris['status'],
                        'Status tindak lanjut diperbarui',
                        $ref['petugas'],
                        $statusDiubahPada,
                    ]);
                    $hasil['peristiwa']++;
                }

                if ($selesaiPada !== null) {
                    $insPeristiwa->execute([
                        $layananId,
                        'selesai',
                        (string) $baris['status'],
                        (string) $baris['status'],
                        'Hasil akhir: ' . (string) $baris['hasil_akhir'],
                        $ref['petugas'],
                        $selesaiPada,
                    ]);
                    $hasil['peristiwa']++;
                }

                if ($void) {
                    $insPeristiwa->execute([
                        $layananId,
                        'dibatalkan',
                        (string) $baris['status'],
                        null,
                        (string) $baris['alasan_void'],
                        $ref['kepala'],
                        $voidPada,
                    ]);
                    $hasil['peristiwa']++;
                }

                foreach ((array) $baris['gejala'] as $nama) {
                    if (isset($ref['gejala'][$nama])) {
                        $insGejala->execute([$layananId, $ref['gejala'][$nama]]);
                        $hasil['gejala']++;
                    }
                }

                foreach ((array) $baris['tindakan'] as $nama) {
                    if (isset($ref['tindakan'][$nama])) {
                        $insTindakan->execute([$layananId, $ref['tindakan'][$nama]]);
                        $hasil['tindakan']++;
                    }
                }

                foreach ((array) $baris['obat'] as $nama) {
                    if (isset($ref['obat'][$nama])) {
                        $insObat->execute([
                            $layananId,
                            $ref['obat'][$nama],
                            (string) ($ref['dosis'][$nama] ?? ''),
                        ]);
                        $hasil['obat']++;
                    }
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $hasil;
    }

    /**
     * Tolak pencampuran data demo dengan layanan non-demo.
     */
    private static function pastikanTidakMencampur(PDO $pdo): void
    {
        if (self::tabelAda($pdo)) {
            $jumlah = (int) $pdo->query(
                'SELECT COUNT(*)
                   FROM `layanan` l
              LEFT JOIN `' . self::TABEL . '` d ON d.`layanan_id` = l.`id`
                  WHERE d.`layanan_id` IS NULL'
            )->fetchColumn();
        } else {
            $jumlah = (int) $pdo->query('SELECT COUNT(*) FROM `layanan`')->fetchColumn();
        }

        if ($jumlah > 0) {
            throw new RuntimeException(
                'Ditemukan ' . $jumlah . ' layanan non-demo di basis data. '
                . 'Data demo tidak dijalankan supaya data sungguhan tidak tercampur. '
                . 'Bila memang ingin mencampur, jalankan ulang dengan --izinkan-campur '
                . 'atau kosongkan data layanan lebih dulu.'
            );
        }
    }

    /**
     * Peta id acuan: siswa (per NISN), tindakan, obat, kategori, dan pengguna.
     *
     * @return array{
     *     siswa:array<string,array{id:int,kelas:string}>,
     *     tindakan:array<string,int>,
     *     tindakanWajib:array<string,bool>,
     *     obat:array<string,int>,
     *     dosis:array<string,string>,
     *     kategori:array<string,int>,
     *     gejala:array<string,int>,
     *     petugas:int,
     *     kepala:int
     * }
     */
    private static function siapkanAcuan(PDO $pdo): array
    {
        self::pastikanTabelFase2($pdo);

        $siswa = [];
        foreach ($pdo->query('SELECT `id`, `nisn`, `kelas` FROM `siswa` WHERE `nisn` IS NOT NULL AND `status` = \'aktif\'')->fetchAll() as $row) {
            $siswa[(string) $row['nisn']] = [
                'id'    => (int) $row['id'],
                'kelas' => (string) $row['kelas'],
            ];
        }

        $tindakan      = [];
        $tindakanWajib = [];
        foreach ($pdo->query('SELECT `id`, `nama`, `wajib_obat` FROM `tindakan` WHERE `aktif` = 1')->fetchAll() as $row) {
            $nama = (string) $row['nama'];

            $tindakan[$nama]      = (int) $row['id'];
            $tindakanWajib[$nama] = (int) ($row['wajib_obat'] ?? 0) === 1;
        }

        $obat  = [];
        $dosis = [];
        foreach ($pdo->query('SELECT `id`, `nama`, `dosis` FROM `obat` WHERE `aktif` = 1')->fetchAll() as $row) {
            $obat[(string) $row['nama']]  = (int) $row['id'];
            $dosis[(string) $row['nama']] = (string) ($row['dosis'] ?? '');
        }

        $kategori = [];
        foreach ($pdo->query('SELECT `id`, `nama` FROM `kategori_keluhan` WHERE `aktif` = 1')->fetchAll() as $row) {
            $kategori[(string) $row['nama']] = (int) $row['id'];
        }

        $gejala = [];
        foreach ($pdo->query('SELECT `id`, `nama` FROM `gejala` WHERE `aktif` = 1')->fetchAll() as $row) {
            $gejala[(string) $row['nama']] = (int) $row['id'];
        }

        $petugas = (int) $pdo->query("SELECT `id` FROM `pengguna` WHERE `username` = 'petugas'")->fetchColumn();
        $kepala  = (int) $pdo->query("SELECT `id` FROM `pengguna` WHERE `username` IN ('kepala', 'admin') ORDER BY `id` LIMIT 1")->fetchColumn();

        if ($petugas <= 0) {
            throw new RuntimeException("Pengguna dengan username 'petugas' tidak ditemukan.");
        }

        if ($kepala <= 0) {
            $kepala = $petugas;
        }

        if ($siswa === []) {
            throw new RuntimeException('Tidak ada siswa aktif dengan NISN. Jalankan impor siswa lebih dulu.');
        }

        if ($tindakan === [] || $obat === [] || $kategori === []) {
            throw new RuntimeException('Master tindakan/obat/kategori keluhan kosong. Jalankan seed master lebih dulu.');
        }

        return [
            'siswa'         => $siswa,
            'tindakan'      => $tindakan,
            'tindakanWajib' => $tindakanWajib,
            'obat'          => $obat,
            'dosis'         => $dosis,
            'kategori'      => $kategori,
            'gejala'        => $gejala,
            'petugas'       => $petugas,
            'kepala'        => $kepala,
        ];
    }

    /**
     * Memastikan tabel Fase 2 sudah ada sebelum data demo ditulis.
     *
     * Pesan galatnya sengaja menyebut berkas migrasi supaya operator tahu
     * langkah berikutnya, bukan hanya melihat galat SQL mentah.
     */
    private static function pastikanTabelFase2(PDO $pdo): void
    {
        foreach (['gejala', 'layanan_gejala', 'layanan_peristiwa'] as $tabel) {
            $stmt = $pdo->query("SHOW TABLES LIKE '{$tabel}'");

            if ($stmt === false || $stmt->fetchColumn() === false) {
                throw new RuntimeException(
                    'Tabel ' . $tabel . ' belum ada. Jalankan migrasi '
                    . 'sql/migrasi/003-siklus-kasus-gejala.sql lebih dulu.'
                );
            }
        }
    }

    /**
     * Bangun daftar entri demo.
     *
     * @param array<string,array{id:int,kelas:string}> $siswa
     * @param list<string> $kategoriTersedia
     * @param list<string> $tindakanTersedia
     * @param list<string> $obatTersedia
     * @param array<string,bool> $tindakanWajib
     * @param list<string> $gejalaTersedia
     * @return list<array<string,mixed>>
     */
    private static function bangunEntri(
        array $siswa,
        array $kategoriTersedia,
        array $tindakanTersedia,
        array $obatTersedia,
        array $tindakanWajib,
        array $gejalaTersedia
    ): array {
        if ($siswa === []) {
            return [];
        }

        mt_srand(self::BENIH);

        $daftarNisn = array_map('strval', array_keys($siswa));

        $profil = self::profilKategori();
        $profil = array_values(array_filter(
            $profil,
            static fn (array $p): bool => in_array($p['kategori'], $kategoriTersedia, true)
        ));

        if ($profil === []) {
            return [];
        }

        // Sebagian siswa sengaja lebih sering datang, supaya analisis kunjungan
        // berulang punya pola yang bisa dibaca - bukan acak merata. Kelompok
        // sering dipilih berimbang per kelas agar perbandingan kelas tidak
        // condong hanya karena undian.
        $perKelas = [];
        foreach ($siswa as $nisn => $data) {
            $perKelas[(string) $data['kelas']][] = (string) $nisn;
        }

        $nisnSering = [];
        foreach ($perKelas as $daftarKelas) {
            shuffle($daftarKelas);
            $ambil = max(4, (int) round(count($daftarKelas) * 0.30));
            $nisnSering = array_merge($nisnSering, array_slice($daftarKelas, 0, $ambil));
        }

        $hariIni = new DateTimeImmutable('today');
        $entri   = [];

        for ($offset = self::PANJANG_HARI; $offset >= 0; $offset--) {
            $tanggal = $hariIni->modify('-' . $offset . ' day');
            $bobotHari = match ((int) $tanggal->format('N')) {
                1 => 1.25,
                2 => 1.10,
                3 => 1.00,
                4 => 1.00,
                5 => 1.05,
                6 => 0.75,
                default => 0.60,
            };

            $bulan    = (int) $tanggal->format('n');
            $musimHujan = in_array($bulan, [11, 12, 1, 2, 3, 4], true);
            $musim    = $musimHujan ? 1.15 : 1.00;
            $jitter   = 0.55 + self::acak() * 0.90;

            $jumlah = (int) round(2.20 * $bobotHari * $musim * $jitter);
            $jumlah = max(0, min(6, $jumlah));

            // Hari ini selalu ada beberapa kunjungan, supaya dashboard
            // operasional tidak tampak kosong saat demo.
            if ($offset === 0) {
                $jumlah = max(4, $jumlah);
            }

            for ($i = 0; $i < $jumlah; $i++) {
                $nisn = self::acak() < 0.62
                    ? $nisnSering[self::acakInt(0, count($nisnSering) - 1)]
                    : $daftarNisn[self::acakInt(0, count($daftarNisn) - 1)];

                $entri[] = self::buatEntri(
                    $nisn,
                    $offset,
                    $musimHujan,
                    $profil,
                    $tindakanTersedia,
                    $obatTersedia,
                    $tindakanWajib,
                    $gejalaTersedia
                );
            }
        }

        return $entri;
    }

    /**
     * Satu baris layanan demo yang konsisten dengan profil kategorinya.
     *
     * @param list<array<string,mixed>> $profil
     * @param array<string,bool> $tindakanWajib
     * @param list<string> $gejalaTersedia
     * @return array<string,mixed>
     */
    private static function buatEntri(
        string $nisn,
        int $hariLalu,
        bool $musimHujan,
        array $profil,
        array $tindakanTersedia,
        array $obatTersedia,
        array $tindakanWajib,
        array $gejalaTersedia
    ): array {
        $bobot = [];
        foreach ($profil as $p) {
            $nilai = (float) $p['bobot'];

            $nilai *= match ($p['kategori']) {
                'Demam'                    => $musimHujan ? 1.55 : 0.75,
                'Batuk / pilek'            => $musimHujan ? 1.45 : 0.80,
                'Sakit tenggorokan'        => $musimHujan ? 1.35 : 0.85,
                'Sesak napas'              => $musimHujan ? 1.25 : 0.85,
                'Diare'                    => $musimHujan ? 0.90 : 1.20,
                'Ruam / gatal kulit'       => $musimHujan ? 0.80 : 1.25,
                'Alergi'                   => $musimHujan ? 0.75 : 1.30,
                'Luka / lecet / benturan'  => $musimHujan ? 0.95 : 1.15,
                'Terkilir / nyeri otot'    => $musimHujan ? 0.95 : 1.10,
                default                    => 1.00,
            };

            $bobot[] = $nilai * (0.80 + self::acak() * 0.40);
        }

        $pilih = self::pilihBobot($bobot);
        $p     = $profil[$pilih];

        $suhu = self::pilihSuhu((string) $p['kategori']);
        $status = self::pilihStatus((string) $p['kategori']);
        $jam = self::pilihJam();

        $tindakan = [];
        $obat     = [];

        // Sebagian kunjungan memilih sebagian tindakan/obat yang disarankan.
        if (self::acak() >= 0.15) {
            foreach ((array) $p['tindakan'] as $nama) {
                if (self::acak() < 0.82) {
                    $tindakan[] = $nama;
                }
            }
            foreach ((array) $p['obat'] as $nama) {
                if (self::acak() < 0.78) {
                    $obat[] = $nama;
                }
            }
        }

        $tindakan = array_values(array_unique(array_filter(
            $tindakan,
            static fn (string $nama): bool => in_array($nama, $tindakanTersedia, true)
        )));
        $obat = array_values(array_unique(array_filter(
            $obat,
            static fn (string $nama): bool => in_array($nama, $obatTersedia, true)
        )));

        if ($tindakan === []) {
            // Utamakan tindakan yang tidak mewajibkan obat supaya entri demo
            // tidak memaksa relasi obat. Penanda diambil dari kolom
            // wajib_obat, bukan dari nama tindakan.
            $tindakanLain = array_values(array_filter(
                $tindakanTersedia,
                static fn (string $nama): bool => ($tindakanWajib[$nama] ?? false) === false
            ));

            if ($tindakanLain !== []) {
                $tindakan[] = $tindakanLain[0];
            } elseif ($obatTersedia !== []) {
                $tindakanWajibPertama = array_values(array_filter(
                    $tindakanTersedia,
                    static fn (string $nama): bool => ($tindakanWajib[$nama] ?? false) === true
                ));

                if ($tindakanWajibPertama !== []) {
                    $tindakan[] = $tindakanWajibPertama[0];
                    $obat[]     = $obatTersedia[0];
                }
            }
        }

        $butuhObat = false;
        foreach ($tindakan as $nama) {
            if (($tindakanWajib[$nama] ?? false) === true) {
                $butuhObat = true;
                break;
            }
        }

        if ($butuhObat && $obat === [] && $obatTersedia !== []) {
            $obat[] = $obatTersedia[0];
        }

        $kategori = (string) $p['kategori'];

        $void = self::acak() < 0.02;

        $gejala = self::pilihGejala($kategori, $gejalaTersedia);

        // Kasus hari ini dibiarkan terbuka supaya demo "kasus berjalan"
        // tetap ada; kasus lama sebagian besar sudah ditutup.
        $tutup = !$void && $hariLalu > 0 && self::acak() < 0.62;
        $hasil = $tutup ? self::pilihHasil($status) : null;
        $selesaiJam = $tutup ? self::acakInt(2, 48) : null;

        // Sebagian kasus pernah berubah status sebelum ditutup. Kejadiannya
        // selalu setelah dibuat, jadi status tidak "berubah" di masa lalu.
        $statusDiubah = !$void && $status !== 'di_uks' && self::acak() < 0.20;

        return [
            'hari_lalu'     => $hariLalu,
            'nisn'          => $nisn,
            'jam'           => $jam,
            'keluhan'       => self::pilihKeluhan($p),
            'kategori'      => $kategori,
            'suhu'          => $suhu,
            'status'        => $status,
            'keterangan'    => self::keterangan($status, $p),
            'tindakan'      => array_values(array_unique($tindakan)),
            'obat'          => array_values(array_unique($obat)),
            'gejala'        => $gejala,
            'hasil_akhir'   => $hasil,
            'selesai_jam'   => $selesaiJam,
            'status_diubah' => $statusDiubah,
            'void'          => $void,
            'void_jam'      => self::acakInt(1, 30),
            'alasan_void'   => $void
                ? ['Duplikat entri', 'Salah pilih siswa', 'Catatan uji dibatalkan'][self::acakInt(0, 2)]
                : null,
        ];
    }

    /**
     * Gejala yang masuk akal untuk tiap kategori.
     *
     * Semua nama harus ada di master gejala. Nama yang tidak tersedia
     * otomatis dilewati saat penyisipan.
     *
     * @return array<string,list<string>>
     */
    private static function petaGejala(): array
    {
        return [
            'Demam'                   => ['Demam', 'Lemas', 'Sakit kepala'],
            'Batuk / pilek'           => ['Batuk', 'Pilek', 'Sakit tenggorokan'],
            'Sakit tenggorokan'       => ['Sakit tenggorokan', 'Demam'],
            'Sakit kepala / pusing'   => ['Sakit kepala', 'Pusing', 'Mual'],
            'Nyeri perut / maag'      => ['Nyeri perut', 'Kembung', 'Mual'],
            'Mual / muntah'           => ['Mual', 'Muntah', 'Pusing'],
            'Diare'                   => ['Diare', 'Nyeri perut', 'Lemas'],
            'Luka / lecet / benturan' => ['Luka', 'Bengkak', 'Nyeri otot'],
            'Terkilir / nyeri otot'   => ['Nyeri otot', 'Bengkak'],
            'Lemas / pingsan'         => ['Lemas', 'Pusing'],
            'Sesak napas'             => ['Sesak napas', 'Batuk'],
            'Ruam / gatal kulit'      => ['Ruam', 'Gatal'],
            'Alergi'                  => ['Gatal', 'Ruam'],
            'Sakit mata / telinga'    => ['Sakit mata', 'Sakit telinga'],
            'Sakit gigi / mulut'      => ['Sakit gigi'],
            'Lain-lain'               => ['Demam', 'Lemas', 'Sakit kepala'],
        ];
    }

    /**
     * Satu sampai dua gejala untuk sebuah kunjungan.
     *
     * @param list<string> $tersedia
     * @return list<string>
     */
    private static function pilihGejala(string $kategori, array $tersedia): array
    {
        $kandidat = self::petaGejala()[$kategori] ?? [];
        $kandidat = array_values(array_filter(
            $kandidat,
            static fn (string $nama): bool => in_array($nama, $tersedia, true)
        ));

        if ($kandidat === []) {
            return [];
        }

        $hasil  = [];
        $jumlah = (self::acak() < 0.35 && count($kandidat) > 1) ? 2 : 1;

        for ($i = 0; $i < $jumlah; $i++) {
            $pilih    = self::acakInt(0, count($kandidat) - 1);
            $hasil[]  = $kandidat[$pilih];

            array_splice($kandidat, $pilih, 1);
        }

        return $hasil;
    }

    /**
     * Hasil akhir penutupan, sedikit bervariasi dari status tindak lanjut.
     */
    private static function pilihHasil(string $status): string
    {
        $bobot = match ($status) {
            'dirujuk'  => ['dirujuk' => 82, 'membaik' => 10, 'lainnya' => 8],
            'di_kamar' => ['membaik' => 68, 'tuntas' => 27, 'lainnya' => 5],
            default    => ['tuntas' => 84, 'membaik' => 13, 'lainnya' => 3],
        };

        $nama = array_keys($bobot);

        return (string) $nama[self::pilihBobot(array_map('floatval', array_values($bobot)))];
    }

    /**
     * Profil tiap kategori: bobot, suhu, status, keluhan, obat, tindakan.
     *
     * Semua nama harus ada di master. Nama tindakan/obat yang tidak tersedia
     * otomatis dilewati saat penyisipan.
     *
     * @return list<array<string,mixed>>
     */
    private static function profilKategori(): array
    {
        static $profil = null;

        if ($profil !== null) {
            return $profil;
        }

        $profil = [
            [
                'kategori' => 'Demam', 'bobot' => 14,
                'suhu' => [37.8, 39.6], 'status' => ['di_kamar' => 45, 'dirujuk' => 20, 'di_uks' => 35],
                'keluhan' => ['Demam sejak pagi', 'Badan panas dan lemas', 'Demam disertai menggigil', 'Panas naik turun sejak semalam'],
                'tindakan' => ['Kompres'], 'obat' => ['Paracetamol'],
            ],
            [
                'kategori' => 'Batuk / pilek', 'bobot' => 14,
                'suhu' => [36.4, 37.7], 'status' => ['di_uks' => 78, 'di_kamar' => 18, 'dirujuk' => 4],
                'keluhan' => ['Batuk berdahak sejak dua hari', 'Pilek dan bersin-bersin', 'Batuk kering saat malam', 'Tenggorokan gatal dan pilek'],
                'tindakan' => [], 'obat' => ['Paracetamol'],
            ],
            [
                'kategori' => 'Sakit tenggorokan', 'bobot' => 6,
                'suhu' => [36.6, 38.0], 'status' => ['di_uks' => 80, 'di_kamar' => 15, 'dirujuk' => 5],
                'keluhan' => ['Tenggorokan nyeri saat menelan', 'Radang tenggorokan sejak semalam', 'Tenggorokan kering dan perih', 'Nyeri tenggorokan disertai demam ringan'],
                'tindakan' => [], 'obat' => ['Paracetamol'],
            ],
            [
                'kategori' => 'Sakit kepala / pusing', 'bobot' => 12,
                'suhu' => [36.4, 37.8], 'status' => ['di_uks' => 82, 'di_kamar' => 15, 'dirujuk' => 3],
                'keluhan' => ['Pusing setelah upacara', 'Sakit kepala sejak bangun', 'Kepala terasa berat', 'Pusing saat belajar'],
                'tindakan' => ['Kompres'], 'obat' => ['Paracetamol'],
            ],
            [
                'kategori' => 'Nyeri perut / maag', 'bobot' => 8,
                'suhu' => [36.4, 37.6], 'status' => ['di_uks' => 76, 'di_kamar' => 20, 'dirujuk' => 4],
                'keluhan' => ['Nyeri perut bagian atas', 'Perut kembung dan nyeri', 'Sakit perut sejak pagi', 'Nyeri ulu hati setelah makan'],
                'tindakan' => [], 'obat' => ['Antasida'],
            ],
            [
                'kategori' => 'Mual / muntah', 'bobot' => 5,
                'suhu' => [36.3, 37.6], 'status' => ['di_uks' => 70, 'di_kamar' => 25, 'dirujuk' => 5],
                'keluhan' => ['Mual setelah makan', 'Muntah sekali setelah sarapan', 'Perut mual dan pusing', 'Mual sejak bangun pagi'],
                'tindakan' => [], 'obat' => [],
            ],
            [
                'kategori' => 'Diare', 'bobot' => 4,
                'suhu' => [36.5, 38.2], 'status' => ['di_uks' => 55, 'di_kamar' => 35, 'dirujuk' => 10],
                'keluhan' => ['Buang air besar cair sejak semalam', 'Diare lebih dari tiga kali', 'Perut mulas dan diare', 'Diare disertai lemas'],
                'tindakan' => [], 'obat' => [],
            ],
            [
                'kategori' => 'Luka / lecet / benturan', 'bobot' => 12,
                'suhu' => [36.3, 37.2], 'status' => ['di_uks' => 74, 'di_kamar' => 21, 'dirujuk' => 5],
                'keluhan' => ['Terjatuh saat olahraga, lutut lecet', 'Tersandung di tangga, siku lecet', 'Luka kecil saat bermain', 'Benturan saat kegiatan luar'],
                'tindakan' => ['P3K luka ringan'], 'obat' => [],
            ],
            [
                'kategori' => 'Terkilir / nyeri otot', 'bobot' => 8,
                'suhu' => [36.3, 37.0], 'status' => ['di_uks' => 42, 'di_kamar' => 53, 'dirujuk' => 5],
                'keluhan' => ['Terkilir saat olahraga', 'Nyeri otot setelah kegiatan fisik', 'Pergelangan kaki terkilir', 'Punggung pegal setelah membersihkan'],
                'tindakan' => ['Kompres'], 'obat' => [],
            ],
            [
                'kategori' => 'Lemas / pingsan', 'bobot' => 5,
                'suhu' => [36.2, 37.4], 'status' => ['di_uks' => 30, 'di_kamar' => 50, 'dirujuk' => 20],
                'keluhan' => ['Lemas setelah kegiatan pagi', 'Hampir pingsan saat upacara', 'Badan lemas dan tidak bertenaga', 'Pusing lalu lemas'],
                'tindakan' => ['Kompres'], 'obat' => [],
            ],
            [
                'kategori' => 'Sesak napas', 'bobot' => 3,
                'suhu' => [36.5, 37.8], 'status' => ['di_uks' => 10, 'di_kamar' => 30, 'dirujuk' => 60],
                'keluhan' => ['Sesak napas saat olahraga', 'Napas pendek dan dada sesak', 'Mengi sejak malam', 'Sulit bernapas saat kegiatan luar'],
                'tindakan' => [], 'obat' => [],
            ],
            [
                'kategori' => 'Ruam / gatal kulit', 'bobot' => 4,
                'suhu' => [36.4, 37.6], 'status' => ['di_uks' => 84, 'di_kamar' => 13, 'dirujuk' => 3],
                'keluhan' => ['Gatal dan ruam di lengan', 'Kulit gatal sejak malam', 'Bentol merah di leher', 'Ruam kemerahan di punggung'],
                'tindakan' => [], 'obat' => [],
            ],
            [
                'kategori' => 'Alergi', 'bobot' => 3,
                'suhu' => [36.4, 37.4], 'status' => ['di_uks' => 86, 'di_kamar' => 11, 'dirujuk' => 3],
                'keluhan' => ['Alergi setelah makan', 'Biduran setelah kegiatan luar', 'Gatal akibat debu', 'Alergi ringan, perlu antihistamin'],
                'tindakan' => [], 'obat' => [],
            ],
            [
                'kategori' => 'Sakit mata / telinga', 'bobot' => 3,
                'suhu' => [36.4, 37.8], 'status' => ['di_uks' => 78, 'di_kamar' => 12, 'dirujuk' => 10],
                'keluhan' => ['Mata merah dan berair', 'Telinga nyeri sejak semalam', 'Mata perih setelah kegiatan luar', 'Telinga terasa penuh'],
                'tindakan' => [], 'obat' => [],
            ],
            [
                'kategori' => 'Sakit gigi / mulut', 'bobot' => 4,
                'suhu' => [36.5, 38.0], 'status' => ['di_uks' => 74, 'di_kamar' => 18, 'dirujuk' => 8],
                'keluhan' => ['Sakit gigi sejak semalam', 'Gusi bengkak dan nyeri', 'Sariawan menyulitkan makan', 'Nyeri rahang saat mengunyah'],
                'tindakan' => [], 'obat' => ['Paracetamol'],
            ],
            [
                'kategori' => 'Lain-lain', 'bobot' => 6,
                'suhu' => [36.3, 37.8], 'status' => ['di_uks' => 68, 'di_kamar' => 22, 'dirujuk' => 10],
                'keluhan' => ['Keluhan ringan, perlu istirahat', 'Tidak enak badan sejak pagi', 'Mata perih dan berair', 'Keluhan lain saat kegiatan'],
                'tindakan' => [], 'obat' => [],
            ],
        ];

        return $profil;
    }

    /**
     * @param list<float> $bobot
     */
    private static function pilihBobot(array $bobot): int
    {
        $total = array_sum($bobot);
        $titik = self::acak() * $total;

        foreach ($bobot as $index => $nilai) {
            $titik -= $nilai;
            if ($titik <= 0) {
                return $index;
            }
        }

        return count($bobot) - 1;
    }

    private static function pilihSuhu(string $kategori): float
    {
        foreach (self::profilKategori() as $p) {
            if ($p['kategori'] !== $kategori) {
                continue;
            }

            [$min, $max] = $p['suhu'];

            return round($min + self::acak() * ($max - $min), 1);
        }

        return round(36.2 + self::acak() * 1.6, 1);
    }

    /**
     * @param array<string,int> $aturan
     */
    private static function pilihStatus(string $kategori): string
    {
        foreach (self::profilKategori() as $p) {
            if ($p['kategori'] !== $kategori) {
                continue;
            }

            $nama = array_keys($p['status']);
            $bobot = array_values($p['status']);

            return (string) $nama[self::pilihBobot(array_map('floatval', $bobot))];
        }

        return 'di_uks';
    }

    /**
     * @param array<string,mixed> $p
     */
    private static function pilihKeluhan(array $p): string
    {
        $daftar = (array) $p['keluhan'];

        return (string) $daftar[self::acakInt(0, count($daftar) - 1)];
    }

    /**
     * @param array<string,mixed> $p
     */
    private static function keterangan(string $status, array $p): string
    {
        if ($status === 'dirujuk') {
            return 'Dirujuk ke puskesmas, orang tua sudah dihubungi';
        }

        if ($status === 'di_kamar') {
            return 'Diistirahatkan di kamar, dipantau petugas UKS';
        }

        $pilihan = [
            'Dikompres, istirahat 15 menit, sudah kembali ke kelas',
            'Keluhan berkurang setelah istirahat, kembali ke kelas',
            'Diberi penanganan ringan, siswa kembali ke kelas',
            'Diobservasi sebentar di UKS, lalu kembali ke kelas',
        ];

        return $pilihan[self::acakInt(0, count($pilihan) - 1)];
    }

    /**
     * Jam pencatatan (bukan jam kunjungan - kolom itu tidak ada di skema).
     */
    private static function pilihJam(): string
    {
        $menit = [0, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55];

        // Lebih padat pada jam istirahat dan setelah kegiatan pagi.
        $jam = self::acak() < 0.65
            ? self::acakInt(7, 11)
            : self::acakInt(12, 15);

        return sprintf('%02d:%02d', $jam, $menit[self::acakInt(0, count($menit) - 1)]);
    }

    private static function acak(): float
    {
        return mt_rand() / mt_getrandmax();
    }

    private static function acakInt(int $min, int $max): int
    {
        return mt_rand($min, $max);
    }
}
