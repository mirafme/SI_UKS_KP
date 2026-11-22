<?php
declare(strict_types=1);

/**
 * Data untuk modul Laporan.
 *
 * Satu panggilan = satu rentang tanggal. Rentang itu bisa sehari, sebulan,
 * atau setahun penuh - modul ini tidak peduli, karena semuanya hanya batas
 * `BETWEEN`. Semua kueri menyaring `void = 0`, jadi layanan yang dibatalkan
 * tidak pernah ikut terhitung.
 *
 * Bentuk data dibuat dua lapis dengan sengaja:
 *
 *   * `layanan`  - satu baris per kunjungan, dengan daftar obat/tindakan
 *                  menempel pada barisnya. Ini yang dipakai lembar Excel,
 *                  karena yang membaca mata manusia.
 *   * `obat` dan `tindakan` - baris terpisah, satu baris per pemberian.
 *                  Ini yang dipakai berkas CSV analitik, supaya tidak ada
 *                  data yang terduplikasi dan tidak ada sel gabungan.
 *
 * Keduanya bersumber dari kueri yang sama, jadi angkanya tidak mungkin
 * berbeda satu sama lain.
 */
final class Laporan
{
    /** Jumlah kolom obat/tindakan paling sedikit pada lembar Excel. */
    private const KOLOM_MIN = 2;

    /**
     * Sebutan untuk kunjungan yang belum punya kategori keluhan.
     *
     * Konstanta, bukan teks lepas, supaya rekap di halaman Laporan dan panel
     * Dashboard tidak pernah memakai istilah yang berbeda untuk hal yang sama.
     */
    public const TANPA_KATEGORI = 'Belum dikategorikan';

    /**
     * Rincian lengkap satu periode (dipakai tabel rinci dan berkas unduhan).
     *
     * @return array{
     *     awal: string,
     *     akhir: string,
     *     layanan: list<array<string,mixed>>,
     *     obat: list<array<string,mixed>>,
     *     tindakan: list<array<string,mixed>>,
     *     pembatalan: list<array<string,mixed>>,
     *     kolom_obat: int,
     *     kolom_tindakan: int,
     *     ringkas: array{total:int,uks:int,kamar:int,rujuk:int,belum:int}
     * }
     */
    public static function periode(string $awal, string $akhir): array
    {
        $layanan  = self::layanan($awal, $akhir);
        $obat     = self::relasi($awal, $akhir, 'obat');
        $tindakan = self::relasi($awal, $akhir, 'tindakan');

        // Kelompokkan relasi per layanan, lalu tempelkan ke barisnya.
        $obatPerLayanan     = self::kelompokkan($obat);
        $tindakanPerLayanan = self::kelompokkan($tindakan);

        $maksObat     = 0;
        $maksTindakan = 0;

        foreach ($layanan as $index => $baris) {
            $id = (int) $baris['id'];

            $daftarObat     = $obatPerLayanan[$id] ?? [];
            $daftarTindakan = $tindakanPerLayanan[$id] ?? [];

            $layanan[$index]['obat']     = $daftarObat;
            $layanan[$index]['tindakan'] = $daftarTindakan;

            $maksObat     = max($maksObat, count($daftarObat));
            $maksTindakan = max($maksTindakan, count($daftarTindakan));
        }

        return [
            'awal'           => $awal,
            'akhir'          => $akhir,
            'layanan'        => $layanan,
            'obat'           => $obat,
            'tindakan'       => $tindakan,
            'pembatalan'     => self::pembatalan($awal, $akhir),
            'kolom_obat'     => max(self::KOLOM_MIN, $maksObat),
            'kolom_tindakan' => max(self::KOLOM_MIN, $maksTindakan),
            'ringkas'        => self::ringkasBaris($layanan),
        ];
    }

    /**
     * Ringkasan angka satu periode, dihitung di basis data tanpa memuat
     * barisnya.
     *
     * Dipakai tampilan tahunan, yang tidak menampilkan daftar rinci - jadi
     * tidak ada gunanya mengambil ribuan baris hanya untuk menghitung angka.
     *
     * @return array{total:int,uks:int,kamar:int,rujuk:int,belum:int}
     */
    public static function ringkasPeriode(string $awal, string $akhir): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(COALESCE(l.status, \'di_uks\') = \'di_kamar\'), 0) AS kamar,
                    COALESCE(SUM(COALESCE(l.status, \'di_uks\') = \'dirujuk\'), 0) AS rujuk,
                    COALESCE(SUM(COALESCE(l.status, \'di_uks\') NOT IN (\'di_kamar\', \'dirujuk\')), 0) AS uks,
                    COALESCE(SUM(s.terverifikasi = 0), 0) AS belum
               FROM layanan l
               JOIN siswa s ON s.id = l.siswa_id
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?'
        );
        $stmt->execute([$awal, $akhir]);

        $baris = $stmt->fetch();

        if ($baris === false) {
            return ['total' => 0, 'uks' => 0, 'kamar' => 0, 'rujuk' => 0, 'belum' => 0];
        }

        return [
            'total' => (int) $baris['total'],
            'uks'   => (int) $baris['uks'],
            'kamar' => (int) $baris['kamar'],
            'rujuk' => (int) $baris['rujuk'],
            'belum' => (int) $baris['belum'],
        ];
    }

    /**
     * Rekap per kategori keluhan pada sebuah rentang, urut dari terbanyak.
     *
     * Satu kunjungan dihitung satu kali (kategori bersifat tunggal), jadi
     * jumlah baris di sini selalu sama dengan total kunjungan.
     *
     * Daftar ini sengaja hanya peringkat dalam satu periode. Untuk melihat
     * silang kategori x bulan, berkas Excel lebih tepat - di sana bisa
     * langsung dibuat Pivot Table.
     *
     * @return list<array{kategori:string,total:int}>
     */
    public static function rekapKategori(string $awal, string $akhir): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COALESCE(k.nama, ?) AS kategori,
                    COUNT(*) AS total
               FROM layanan l
          LEFT JOIN kategori_keluhan k ON k.id = l.kategori_keluhan_id
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?
              GROUP BY kategori
              ORDER BY total DESC, kategori ASC'
        );
        $stmt->execute([self::TANPA_KATEGORI, $awal, $akhir]);

        $hasil = [];

        foreach ($stmt->fetchAll() as $baris) {
            $hasil[] = [
                'kategori' => (string) $baris['kategori'],
                'total'    => (int) $baris['total'],
            ];
        }

        return $hasil;
    }

    /**
     * Daftar tahun yang punya data, untuk pilihan periode tahunan.
     *
     * Tahun berjalan selalu ikut ditampilkan, supaya sekolah bisa memilih
     * tahun yang masih berjalan walau belum ada layanan tercatat.
     *
     * @return list<string>
     */
    public static function tahunTersedia(): array
    {
        $stmt = Database::pdo()->query(
            'SELECT DISTINCT YEAR(tanggal_layanan) AS tahun
               FROM layanan
              WHERE void = 0
              ORDER BY tahun DESC'
        );

        $tahun = array_map(static fn (array $r): string => (string) $r['tahun'], $stmt->fetchAll());

        if (!in_array(date('Y'), $tahun, true)) {
            $tahun[] = date('Y');
        }

        rsort($tahun);

        return array_values($tahun);
    }

    /**
     * Rekap per bulan dalam sebuah rentang.
     *
     * @return array<string,array{total:int,uks:int,kamar:int,rujuk:int}>
     *         kunci berbentuk 'YYYY-MM'
     */
    public static function rekapBulanan(string $awal, string $akhir): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT DATE_FORMAT(l.tanggal_layanan, \'%Y-%m\') AS bulan,
                    COUNT(*) AS total,
                    COALESCE(SUM(COALESCE(l.status, \'di_uks\') = \'di_kamar\'), 0) AS kamar,
                    COALESCE(SUM(COALESCE(l.status, \'di_uks\') = \'dirujuk\'), 0) AS rujuk,
                    COALESCE(SUM(COALESCE(l.status, \'di_uks\') NOT IN (\'di_kamar\', \'dirujuk\')), 0) AS uks
               FROM layanan l
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?
              GROUP BY bulan
              ORDER BY bulan ASC'
        );
        $stmt->execute([$awal, $akhir]);

        $hasil = [];

        foreach ($stmt->fetchAll() as $baris) {
            $hasil[(string) $baris['bulan']] = [
                'total' => (int) $baris['total'],
                'uks'   => (int) $baris['uks'],
                'kamar' => (int) $baris['kamar'],
                'rujuk' => (int) $baris['rujuk'],
            ];
        }

        return $hasil;
    }

    /**
     * Satu baris per kunjungan pada rentang tersebut.
     *
     * Urutan: tanggal terbaru lebih dulu, lalu kelas dan nama di hari yang
     * sama agar kunjungan terbaru mudah ditemukan.
     *
     * Kelas diambil dari `kelas_saat_itu` (kelas ketika layanan dicatat) dan
     * hanya jatuh ke `siswa.kelas` untuk baris lama yang belum punya salinan.
     * Memakai `siswa.kelas` langsung akan salah setelah siswa naik kelas.
     *
     * @return list<array<string,mixed>>
     */
    private static function layanan(string $awal, string $akhir): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT l.id, l.tanggal_layanan, l.created_at, l.keluhan, l.kategori_keluhan_id,
                    l.kelas_saat_itu, l.suhu, l.status,
                    l.keterangan_tindak_lanjut,
                    s.id AS siswa_id, s.nisn, s.nama, s.terverifikasi,
                    COALESCE(NULLIF(l.kelas_saat_itu, \'\'), s.kelas) AS kelas,
                    k.nama AS kategori
               FROM layanan l
               JOIN siswa s ON s.id = l.siswa_id
          LEFT JOIN kategori_keluhan k ON k.id = l.kategori_keluhan_id
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?
              ORDER BY l.tanggal_layanan DESC, kelas ASC, s.nama ASC, l.id DESC'
        );
        $stmt->execute([$awal, $akhir]);

        return $stmt->fetchAll();
    }

    /**
     * Layanan yang dibatalkan (void) pada rentang tersebut.
     *
     * CSV lama menyimpan detail pembatalan secara terpisah. Baris dikelompokkan
     * menurut tanggal layanan agar sejalan dengan berkas kunjungan.
     *
     * @return list<array<string,mixed>>
     */
    private static function pembatalan(string $awal, string $akhir): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT l.id, l.tanggal_layanan, l.siswa_id, l.kategori_keluhan_id,
                    l.kelas_saat_itu, l.status, l.suhu, l.void_pada, l.alasan_void,
                    COALESCE(NULLIF(l.kelas_saat_itu, \'\'), s.kelas) AS kelas,
                    s.nama, s.terverifikasi, k.nama AS kategori,
                    u.nama AS void_oleh
               FROM layanan l
               JOIN siswa s ON s.id = l.siswa_id
          LEFT JOIN kategori_keluhan k ON k.id = l.kategori_keluhan_id
          LEFT JOIN pengguna u ON u.id = l.void_oleh
              WHERE l.void = 1 AND l.tanggal_layanan BETWEEN ? AND ?
              ORDER BY l.tanggal_layanan ASC, l.id ASC'
        );
        $stmt->execute([$awal, $akhir]);

        return $stmt->fetchAll();
    }

    /**
     * Baris relasi (obat atau tindakan) pada rentang tersebut.
     *
     * @param string $jenis 'obat' atau 'tindakan'
     *
     * @return list<array<string,mixed>>
     */
    private static function relasi(string $awal, string $akhir, string $jenis): array
    {
        if ($jenis === 'obat') {
            $sql = 'SELECT lo.layanan_id, lo.obat_id, o.nama, lo.dosis,
                           l.siswa_id, l.tanggal_layanan
                      FROM layanan_obat lo
                      JOIN obat o ON o.id = lo.obat_id
                      JOIN layanan l ON l.id = lo.layanan_id
                     WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?
                     ORDER BY l.tanggal_layanan ASC, lo.layanan_id ASC, o.nama ASC';
        } else {
            $sql = 'SELECT lt.layanan_id, lt.tindakan_id, t.nama, NULL AS dosis,
                           l.siswa_id, l.tanggal_layanan
                      FROM layanan_tindakan lt
                      JOIN tindakan t ON t.id = lt.tindakan_id
                      JOIN layanan l ON l.id = lt.layanan_id
                     WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?
                     ORDER BY l.tanggal_layanan ASC, lt.layanan_id ASC, t.nama ASC';
        }

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$awal, $akhir]);

        return $stmt->fetchAll();
    }

    /**
     * @param list<array<string,mixed>> $relasi
     *
     * @return array<int,list<string>> id layanan -> daftar nama
     */
    private static function kelompokkan(array $relasi): array
    {
        $hasil = [];

        foreach ($relasi as $baris) {
            $hasil[(int) $baris['layanan_id']][] = (string) $baris['nama'];
        }

        return $hasil;
    }

    /**
     * @param list<array<string,mixed>> $layanan
     *
     * @return array{total:int,uks:int,kamar:int,rujuk:int,belum:int}
     */
    private static function ringkasBaris(array $layanan): array
    {
        $uks   = 0;
        $kamar = 0;
        $rujuk = 0;
        $belum = 0;

        foreach ($layanan as $baris) {
            $status = (string) $baris['status'];

            if ($status === 'di_kamar') {
                $kamar++;
            } elseif ($status === 'dirujuk') {
                $rujuk++;
            } else {
                $uks++;
            }

            if ((int) $baris['terverifikasi'] !== 1) {
                $belum++;
            }
        }

        return [
            'total' => count($layanan),
            'uks'   => $uks,
            'kamar' => $kamar,
            'rujuk' => $rujuk,
            'belum' => $belum,
        ];
    }
}
