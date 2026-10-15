<?php
declare(strict_types=1);

/**
 * Data contoh (dummy) untuk demo dashboard.
 *
 * Dipakai oleh tools/seed-demo.php dan tools/hapus-demo.php.
 *
 * Prinsip:
 *  - HANYA untuk pengembangan/demo. Bukan data produksi.
 *  - Baris yang disisipkan dicatat di tabel pembukuan `_seed_demo`, sehingga
 *    bisa dibersihkan tanpa menyentuh data lain sama sekali.
 *  - Tabel `_seed_demo` sengaja di luar skema produk (sql/schema.sql) dan
 *    harus dibuang sebelum serah terima.
 */
final class DemoSeed
{
    /** Tabel pembukuan baris demo. */
    public const TABEL = '_seed_demo';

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
     * Daftar layanan contoh.
     *
     * `hari_lalu` 0 = hari ini, 13 = tiga belas hari sebelum hari ini.
     * `suhu` = suhu tubuh dalam derajat Celsius, boleh null (tidak diukur).
     * `tindakan` dan `obat` diisi NAMA master (bukan id), supaya aman kalau
     * id master berubah. `kategori` juga diisi NAMA master `kategori_keluhan`.
     *
     * @return list<array<string,mixed>>
     */
    public static function entri(): array
    {
        return [
            // --- Hari ini ---
            [
                'hari_lalu' => 0, 'nisn' => '0134407329', 'jam' => '08:15',
                'keluhan' => 'Pusing dan lemas setelah upacara bendera',
                'kategori' => 'Sakit kepala / pusing',
                'suhu' => 36.8,
                'status' => 'di_uks',
                'keterangan' => 'Dikompres, istirahat 15 menit, sudah kembali ke kelas',
                'tindakan' => ['Kompres'], 'obat' => ['Paracetamol'],
            ],
            [
                'hari_lalu' => 0, 'nisn' => '0141581685', 'jam' => '09:40',
                'keluhan' => 'Terjatuh saat olahraga, lutut kanan lecet',
                'kategori' => 'Luka / lecet / benturan',
                'suhu' => 36.5,
                'status' => 'di_kamar',
                'keterangan' => 'Luka dibersihkan dan ditutup plester, diistirahatkan di kamar',
                'tindakan' => ['P3K luka ringan'], 'obat' => [],
            ],
            [
                'hari_lalu' => 0, 'nisn' => '0144439363', 'jam' => '10:20',
                'keluhan' => 'Demam dan mual sejak pagi',
                'kategori' => 'Demam',
                'suhu' => 39.0,
                'status' => 'dirujuk',
                'keterangan' => 'Dirujuk ke puskesmas, orang tua sudah dihubungi',
                'tindakan' => ['Kompres'], 'obat' => ['Paracetamol', 'Antasida'],
            ],

            // --- Riwayat 14 hari terakhir ---
            [
                'hari_lalu' => 1, 'nisn' => '3136031843', 'jam' => '09:10',
                'keluhan' => 'Sakit kepala saat pelajaran',
                'kategori' => 'Sakit kepala / pusing',
                'suhu' => 37.8,
                'status' => 'di_uks',
                'keterangan' => 'Dikompres, kembali ke kelas',
                'tindakan' => ['Kompres'], 'obat' => ['Paracetamol'],
            ],
            [
                'hari_lalu' => 1, 'nisn' => '0132127116', 'jam' => '11:30',
                'keluhan' => 'Mual setelah makan siang',
                'kategori' => 'Nyeri perut / mual',
                'suhu' => 36.7,
                'status' => 'di_uks',
                'keterangan' => 'Diberi antasida, istirahat 10 menit',
                'tindakan' => [], 'obat' => ['Antasida'],
            ],
            [
                'hari_lalu' => 2, 'nisn' => '3149022584', 'jam' => '07:45',
                'keluhan' => 'Tersandung di tangga, siku lecet',
                'kategori' => 'Luka / lecet / benturan',
                'suhu' => 36.6,
                'status' => 'di_uks',
                'keterangan' => 'Luka dibersihkan dan ditutup plester',
                'tindakan' => ['P3K luka ringan'], 'obat' => [],
            ],
            [
                'hari_lalu' => 3, 'nisn' => '0147311650', 'jam' => '10:05',
                'keluhan' => 'Demam',
                'kategori' => 'Demam',
                'suhu' => 38.2,
                'status' => 'di_kamar',
                'keterangan' => 'Diistirahatkan di kamar, dipantau petugas',
                'tindakan' => ['Kompres'], 'obat' => ['Paracetamol'],
            ],
            [
                'hari_lalu' => 4, 'nisn' => '3142303934', 'jam' => '08:50',
                'keluhan' => 'Nyeri perut',
                'kategori' => 'Nyeri perut / mual',
                'suhu' => 36.8,
                'status' => 'di_uks',
                'keterangan' => 'Diberi antasida, keluhan berkurang',
                'tindakan' => [], 'obat' => ['Antasida'],
            ],
            [
                'hari_lalu' => 6, 'nisn' => '0149620270', 'jam' => '13:20',
                'keluhan' => 'Terkilir saat olahraga',
                'kategori' => 'Terkilir / nyeri otot',
                'suhu' => null,
                'status' => 'di_kamar',
                'keterangan' => 'Dikompres, diistirahatkan di kamar',
                'tindakan' => ['Kompres'], 'obat' => [],
            ],
            [
                'hari_lalu' => 8, 'nisn' => '0147179359', 'jam' => '09:35',
                'keluhan' => 'Pusing',
                'kategori' => 'Sakit kepala / pusing',
                'suhu' => 36.9,
                'status' => 'di_uks',
                'keterangan' => 'Dikompres, kembali ke kelas',
                'tindakan' => ['Kompres'], 'obat' => [],
            ],
            [
                'hari_lalu' => 9, 'nisn' => '0141172576', 'jam' => '07:55',
                'keluhan' => 'Jatuh saat istirahat, lutut lecet',
                'kategori' => 'Luka / lecet / benturan',
                'suhu' => 36.6,
                'status' => 'di_uks',
                'keterangan' => 'Luka dibersihkan dan ditutup plester',
                'tindakan' => ['P3K luka ringan'], 'obat' => [],
            ],
            [
                'hari_lalu' => 11, 'nisn' => '0146442513', 'jam' => '11:15',
                'keluhan' => 'Lemas dan demam',
                'kategori' => 'Demam',
                'suhu' => 38.7,
                'status' => 'dirujuk',
                'keterangan' => 'Dirujuk ke puskesmas, orang tua dihubungi',
                'tindakan' => ['Kompres'], 'obat' => ['Paracetamol'],
            ],
            [
                'hari_lalu' => 13, 'nisn' => '3139596892', 'jam' => '08:25',
                'keluhan' => 'Sakit perut',
                'kategori' => 'Nyeri perut / mual',
                'suhu' => 36.7,
                'status' => 'di_uks',
                'keterangan' => 'Diberi antasida, istirahat 15 menit',
                'tindakan' => [], 'obat' => ['Antasida'],
            ],
        ];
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

        $pdo->prepare("DELETE FROM `layanan_obat`    WHERE `layanan_id` IN ({$tanda})")->execute($ids);
        $pdo->prepare("DELETE FROM `layanan_tindakan` WHERE `layanan_id` IN ({$tanda})")->execute($ids);
        $pdo->prepare("DELETE FROM `layanan`          WHERE `id`         IN ({$tanda})")->execute($ids);

        $pdo->exec('DELETE FROM `' . self::TABEL . '`');

        return count($ids);
    }

    /**
     * Bersihkan lalu isi ulang data contoh.
     *
     * @return array{dihapus:int,layanan:int,tindakan:int,obat:int,dilewati:list<string>}
     */
    public static function jalankan(PDO $pdo, bool $dryRun = false): array
    {
        $hasil = ['dihapus' => 0, 'layanan' => 0, 'tindakan' => 0, 'obat' => 0, 'dilewati' => []];

        if ($dryRun) {
            // Mode uji: hanya periksa kecukupan data acuan.
            self::siapkanAcuan($pdo, $hasil);

            foreach (self::entri() as $entri) {
                if (!isset($hasil['_siswa'][$entri['nisn']])) {
                    $hasil['dilewati'][] = $entri['nisn'];
                }
            }

            return $hasil;
        }

        self::pastikanTabel($pdo);

        $pdo->beginTransaction();

        try {
            $hasil['dihapus'] = self::bersihkan($pdo);

            $ref = self::siapkanAcuan($pdo, $hasil);

            $insLayanan = $pdo->prepare(
                'INSERT INTO `layanan`
                   (`siswa_id`, `tanggal_layanan`, `keluhan`, `kategori_keluhan_id`,
                    `suhu`, `status`, `keterangan_tindak_lanjut`, `dicatat_oleh`,
                    `created_at`, `updated_at`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insTindakan = $pdo->prepare(
                'INSERT INTO `layanan_tindakan` (`layanan_id`, `tindakan_id`) VALUES (?, ?)'
            );
            $insObat = $pdo->prepare(
                'INSERT INTO `layanan_obat` (`layanan_id`, `obat_id`) VALUES (?, ?)'
            );
            $insCatat = $pdo->prepare(
                'INSERT INTO `' . self::TABEL . '` (`layanan_id`) VALUES (?)'
            );

            $hariIni = new DateTimeImmutable('today');

            foreach (self::entri() as $entri) {
                $nisn = (string) $entri['nisn'];

                if (!isset($ref['siswa'][$nisn])) {
                    $hasil['dilewati'][] = $nisn;
                    continue;
                }

                $tanggal = $hariIni
                    ->modify('-' . (int) $entri['hari_lalu'] . ' day')
                    ->format('Y-m-d');

                $waktu = $tanggal . ' ' . (string) $entri['jam'] . ':00';

                $insLayanan->execute([
                    $ref['siswa'][$nisn],
                    $tanggal,
                    (string) $entri['keluhan'],
                    $ref['kategori'][(string) $entri['kategori']] ?? null,
                    $entri['suhu'] === null ? null : (float) $entri['suhu'],
                    (string) $entri['status'],
                    (string) $entri['keterangan'],
                    $ref['petugas'],
                    $waktu,
                    $waktu,
                ]);

                $layananId = (int) $pdo->lastInsertId();
                $insCatat->execute([$layananId]);
                $hasil['layanan']++;

                foreach ((array) $entri['tindakan'] as $nama) {
                    if (isset($ref['tindakan'][$nama])) {
                        $insTindakan->execute([$layananId, $ref['tindakan'][$nama]]);
                        $hasil['tindakan']++;
                    }
                }

                foreach ((array) $entri['obat'] as $nama) {
                    if (isset($ref['obat'][$nama])) {
                        $insObat->execute([$layananId, $ref['obat'][$nama]]);
                        $hasil['obat']++;
                    }
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        unset($hasil['_siswa']);

        return $hasil;
    }

    /**
     * Peta id acuan: siswa (per NISN), tindakan, obat, kategori keluhan, dan
     * pengguna petugas.
     *
     * @param array<string,mixed> $hasil
     * @return array{siswa:array<string,int>,tindakan:array<string,int>,obat:array<string,int>,kategori:array<string,int>,petugas:int}
     */
    private static function siapkanAcuan(PDO $pdo, array &$hasil): array
    {
        $siswa = [];
        foreach ($pdo->query('SELECT `id`, `nisn` FROM `siswa` WHERE `nisn` IS NOT NULL')->fetchAll() as $row) {
            $siswa[(string) $row['nisn']] = (int) $row['id'];
        }

        $tindakan = [];
        foreach ($pdo->query('SELECT `id`, `nama` FROM `tindakan` WHERE `aktif` = 1')->fetchAll() as $row) {
            $tindakan[(string) $row['nama']] = (int) $row['id'];
        }

        $obat = [];
        foreach ($pdo->query('SELECT `id`, `nama` FROM `obat` WHERE `aktif` = 1')->fetchAll() as $row) {
            $obat[(string) $row['nama']] = (int) $row['id'];
        }

        $kategori = [];
        foreach ($pdo->query('SELECT `id`, `nama` FROM `kategori_keluhan` WHERE `aktif` = 1')->fetchAll() as $row) {
            $kategori[(string) $row['nama']] = (int) $row['id'];
        }

        $petugas = (int) $pdo->query("SELECT `id` FROM `pengguna` WHERE `username` = 'petugas'")->fetchColumn();

        if ($petugas <= 0) {
            throw new RuntimeException("Pengguna dengan username 'petugas' tidak ditemukan.");
        }

        if ($tindakan === [] || $obat === [] || $kategori === []) {
            throw new RuntimeException('Master tindakan/obat/kategori keluhan kosong. Jalankan seed master lebih dulu.');
        }

        $hasil['_siswa'] = $siswa;

        return [
            'siswa'    => $siswa,
            'tindakan' => $tindakan,
            'obat'     => $obat,
            'kategori' => $kategori,
            'petugas'  => $petugas,
        ];
    }
}
