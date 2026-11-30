<?php
declare(strict_types=1);

/**
 * Kueri untuk ringkasan Dashboard.
 *
 * Aturan analitik yang dipatuhi di sini:
 *   * SEMUA angka menyaring `void = 0`. Layanan yang dibatalkan tidak boleh
 *     ikut menaikkan statistik.
 *   * Hari dihitung dari `tanggal_layanan` (tanggal layanan terjadi), BUKAN
 *     dari `created_at` (kapan dicatat).
 *   * Tanggal dihitung di PHP lalu dikirim sebagai parameter, supaya tidak
 *     bergantung pada zona waktu server basis data.
 */
final class Dashboard
{
    /**
     * Panjang jendela grafik dan pembanding, dalam hari kalender.
     *
     * Diambil dari konfigurasi `rata_hari` supaya satu angka mengatur
     * sekaligus: judul/panjang grafik "Kunjungan N Hari Terakhir" dan
     * pembagi rata-rata pada kartu "Kunjungan Hari Ini". Dengan begitu
     * angka pembanding selalu sejajar dengan jendela diagram.
     */
    private static function windowDays(): int
    {
        return max(1, (int) config('rata_hari', 14));
    }

    /**
     * Semua data yang dibutuhkan Dashboard.
     *
     * @return array<string,mixed>
     */
    public static function all(): array
    {
        $hari = self::windowDays();

        $today = date('Y-m-d');
        $start = date('Y-m-d', strtotime('-' . ($hari - 1) . ' days'));

        $series      = self::series($start, $today);
        $seriesTotal = (int) array_sum(array_column($series, 'value'));

        /*
         | Pembanding kartu "Kunjungan Hari Ini": rata-rata hari kalender
         | pada jendela yang SAMA dengan grafik ($start..$today), supaya
         | angkanya bisa langsung dicocokkan dengan diagram di bawahnya.
         | Dibagi panjang jendela (bukan jumlah hari yang berisi), jadi hari
         | bernilai nol tetap ikut sebagai penyebut.
         */
        $rataRata = $seriesTotal / $hari;

        // Panel "Keluhan Terbanyak" memakai bulan berjalan penuh, bukan jendela
        // 14 hari - pertanyaan "keluhan apa yang sedang banyak" lebih masuk akal
        // diukur bulanan daripada harian.
        $bulan = periode_bulanan((int) date('Y'), (int) date('n'));

        return [
            'today'          => $today,
            'windowStart'    => $start,
            'windowDays'     => $hari,
            'kpi'            => self::kpi($today, $rataRata),
            'series'         => $series,
            'seriesTotal'    => $seriesTotal,
            'peak'           => self::peak($series),
            'keluhan'        => self::keluhanTerbanyak($bulan),
            'recent'         => self::recent(5),
            'totalLayanan'   => self::totalLayanan(),
            // Antrean kerja: hanya jendela yang sama dengan grafik. Catatan
            // lama sengaja tidak ikut supaya angkanya tidak menyesatkan.
            'kasusTerbuka'   => self::kasusTerbuka($start, $today),
            'kasusLamaTanpaPenutupan' => self::kasusLamaTanpaPenutupan($start),
        ];
    }

    /**
     * Kartu KPI: kunjungan hari ini, di kamar, dirujuk, dan perlu verifikasi.
     *
     * Rata-rata pembanding dihitung di `all()` dari jendela grafik yang sama,
     * lalu diteruskan ke sini - bukan dihitung dari jendela terpisah, supaya
     * kartu dan diagram tidak pernah memakai angka pembanding yang berbeda.
     *
     * @return array<string,mixed>
     */
    private static function kpi(string $today, float $rataRata): array
    {
        $kunjungan = self::scalar(
            'SELECT COUNT(*) FROM layanan WHERE void = 0 AND tanggal_layanan = ?',
            [$today]
        );

        $kamar = self::scalar(
            'SELECT COUNT(*) FROM layanan WHERE void = 0 AND tanggal_layanan = ? AND status = ?',
            [$today, 'di_kamar']
        );

        $rujuk = self::scalar(
            'SELECT COUNT(*) FROM layanan WHERE void = 0 AND tanggal_layanan = ? AND status = ?',
            [$today, 'dirujuk']
        );

        return [
            'kunjungan'   => $kunjungan,
            'kamar'       => $kamar,
            'rujuk'       => $rujuk,
            'belum'       => self::scalar(
                'SELECT COUNT(*) FROM siswa WHERE terverifikasi = 0 AND status = ?',
                ['aktif']
            ),
            'rata_rata'   => $rataRata,
        ];
    }

    /**
     * Deret kunjungan harian untuk grafik tren.
     *
     * @return list<array{label:string,value:int,today:bool,judul:string}>
     */
    private static function series(string $start, string $end): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT tanggal_layanan AS tanggal, COUNT(*) AS jumlah
               FROM layanan
              WHERE void = 0 AND tanggal_layanan BETWEEN ? AND ?
              GROUP BY tanggal_layanan'
        );
        $stmt->execute([$start, $end]);

        $jumlah = [];
        foreach ($stmt->fetchAll() as $row) {
            $jumlah[(string) $row['tanggal']] = (int) $row['jumlah'];
        }

        $series = [];
        $cursor = (int) strtotime($start);
        $akhir  = (int) strtotime($end);

        while ($cursor <= $akhir) {
            $tanggal = date('Y-m-d', $cursor);
            $nilai   = $jumlah[$tanggal] ?? 0;

            $series[] = [
                'label'   => date('j', $cursor),
                'value'   => $nilai,
                'today'   => $tanggal === $end,
                'tanggal' => $tanggal,
                'judul'   => format_tanggal_id($tanggal, 'short') . ': ' . $nilai . ' kunjungan',
            ];

            $cursor = (int) strtotime('+1 day', $cursor);
        }

        return $series;
    }

    /**
     * Hari dengan kunjungan terbanyak pada jendela grafik.
     *
     * @param list<array{label:string,value:int,today:bool,tanggal:string,judul:string}> $series
     * @return array{value:int,tanggal:string}|null
     */
    private static function peak(array $series): ?array
    {
        $tertinggi = null;

        foreach ($series as $point) {
            if ($point['value'] > 0 && ($tertinggi === null || $point['value'] > $tertinggi['value'])) {
                $tertinggi = ['value' => $point['value'], 'tanggal' => (string) $point['tanggal']];
            }
        }

        return $tertinggi;
    }

    /**
     * Lima kategori keluhan terbanyak pada satu bulan.
     *
     * Memanggil ulang Laporan::rekapKategori() dengan sengaja, supaya angka
     * panel ini SELALU sama dengan rekap kategori di halaman Laporan: satu
     * sumber angka, bukan dua kueri yang berbeda untuk hal yang sama.
     *
     * Kunjungan yang belum dikategorikan dipisahkan di sini, karena itu masalah
     * mutu pencatatan - bukan jenis keluhan - sehingga tidak pantas masuk
     * peringkat. Jumlahnya tetap dilaporkan di catatan kaki, supaya akuntansi
     * angkanya tetap tertutup.
     *
     * @param array{awal:string,akhir:string,label:string} $bulan
     * @return array{label:string,baris:list<array{kategori:string,total:int}>,total:int,belum:int}
     */
    private static function keluhanTerbanyak(array $bulan): array
    {
        $baris = [];
        $belum = 0;

        foreach (Laporan::rekapKategori($bulan['awal'], $bulan['akhir']) as $rekap) {
            if ($rekap['kategori'] === Laporan::TANPA_KATEGORI) {
                $belum = $rekap['total'];
                continue;
            }

            $baris[] = $rekap;
        }

        return [
            'label' => (string) $bulan['label'],
            'baris' => array_slice($baris, 0, 5),
            // Pembagil persentase: hanya kunjungan yang sudah terkategori.
            'total' => array_sum(array_column($baris, 'total')),
            'belum' => $belum,
        ];
    }

    /**
     * Kasus belum ditutup pada jendela grafik (bawaan 14 hari).
     *
     * Yang dicari adalah keadaan administratif `selesai_pada IS NULL`,
     * BUKAN `status`. `status` hanya berarti tindak lanjut saat layanan
     * dicatat, jadi tidak boleh dibaca sebagai "masih sakit sekarang".
     * Data lama tanpa penutupan tidak di-backfill dan tidak masuk antrean.
     *
     * @return list<array<string,mixed>>
     */
    private static function kasusTerbuka(string $start, string $today): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT l.id, l.tanggal_layanan, l.status, l.keluhan,
                    s.id AS siswa_id, s.nama AS siswa_nama,
                    COALESCE(NULLIF(l.kelas_saat_itu, \'\'), s.kelas) AS siswa_kelas,
                    p.nama AS dicatat_oleh
               FROM layanan l
               JOIN siswa s ON s.id = l.siswa_id
          LEFT JOIN pengguna p ON p.id = l.dicatat_oleh
              WHERE l.void = 0
                AND l.selesai_pada IS NULL
                AND l.tanggal_layanan BETWEEN ? AND ?
              ORDER BY l.tanggal_layanan ASC, l.id ASC'
        );
        $stmt->execute([$start, $today]);

        $baris = $stmt->fetchAll();

        foreach ($baris as &$b) {
            $b['hasil_usulan'] = Layanan::hasilDefault((string) $b['status']);
        }
        unset($b);

        return $baris;
    }

    /** Jumlah catatan lama tanpa penutupan, di luar antrean Dashboard. */
    private static function kasusLamaTanpaPenutupan(string $start): int
    {
        return self::scalar(
            'SELECT COUNT(*) FROM layanan
              WHERE void = 0
                AND selesai_pada IS NULL
                AND tanggal_layanan < ?',
            [$start]
        );
    }

    /**
     * Riwayat layanan terbaru (lintas tanggal layanan).
     *
     * @return list<array<string,mixed>>
     */
    private static function recent(int $limit): array
    {
        $limit = max(1, min(50, $limit));

        $stmt = Database::pdo()->prepare(
            'SELECT l.tanggal_layanan, l.status, l.keluhan, l.suhu,
                    s.nama, s.kelas, s.terverifikasi,
                    (SELECT GROUP_CONCAT(o.nama SEPARATOR ", ")
                       FROM layanan_obat lo
                       JOIN obat o ON o.id = lo.obat_id
                      WHERE lo.layanan_id = l.id) AS obat
               FROM layanan l
               JOIN siswa s ON s.id = l.siswa_id
              WHERE l.void = 0
              ORDER BY l.tanggal_layanan DESC, l.created_at DESC, l.id DESC
              LIMIT ' . $limit
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** Jumlah seluruh layanan yang belum dibatalkan. */
    private static function totalLayanan(): int
    {
        return self::scalar('SELECT COUNT(*) FROM layanan WHERE void = 0');
    }

    /**
     * Menjalankan kueri yang mengembalikan satu nilai bilangan bulat.
     *
     * Nama parameter sengaja tidak diulang agar aman pada prepared statement
     * asli MySQL (PDO::ATTR_EMULATE_PREPARES = false).
     *
     * @param list<mixed> $params
     */
    private static function scalar(string $sql, array $params = []): int
    {
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }
}
