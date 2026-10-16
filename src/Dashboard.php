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
    /** Panjang jendela grafik tren, dalam hari. */
    private const WINDOW_DAYS = 14;

    /**
     * Semua data yang dibutuhkan Dashboard.
     *
     * @return array<string,mixed>
     */
    public static function all(): array
    {
        $today = date('Y-m-d');
        $start = date('Y-m-d', strtotime('-' . (self::WINDOW_DAYS - 1) . ' days'));

        $previousStart = date('Y-m-d', strtotime('-' . self::WINDOW_DAYS . ' days'));
        $previousEnd   = date('Y-m-d', strtotime('-1 day'));

        $series = self::series($start, $today);

        // Panel "Keluhan Terbanyak" memakai bulan berjalan penuh, bukan jendela
        // 14 hari - pertanyaan "keluhan apa yang sedang banyak" lebih masuk akal
        // diukur bulanan daripada harian.
        $bulan = periode_bulanan((int) date('Y'), (int) date('n'));

        return [
            'today'          => $today,
            'windowStart'    => $start,
            'windowDays'     => self::WINDOW_DAYS,
            'kpi'            => self::kpi($today, $previousStart, $previousEnd),
            'series'         => $series,
            'seriesTotal'    => array_sum(array_column($series, 'value')),
            'peak'           => self::peak($series),
            'keluhan'        => self::keluhanTerbanyak($bulan),
            'recent'         => self::recent(5),
            'totalLayanan'   => self::totalLayanan(),
        ];
    }

    /**
     * Kartu KPI: kunjungan hari ini, di kamar, dirujuk, dan perlu verifikasi.
     *
     * @return array<string,mixed>
     */
    private static function kpi(string $today, string $previousStart, string $previousEnd): array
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

        $sebelumnya = self::scalar(
            'SELECT COUNT(*) FROM layanan WHERE void = 0 AND tanggal_layanan BETWEEN ? AND ?',
            [$previousStart, $previousEnd]
        );

        $rataRata = $sebelumnya / self::WINDOW_DAYS;

        return [
            'kunjungan'   => $kunjungan,
            'kamar'       => $kamar,
            'rujuk'       => $rujuk,
            'belum'       => self::scalar(
                'SELECT COUNT(*) FROM siswa WHERE terverifikasi = 0 AND status = ?',
                ['aktif']
            ),
            'rata_rata'   => $rataRata,
            'selisih'     => $rataRata > 0 ? (($kunjungan - $rataRata) / $rataRata) * 100 : null,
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
