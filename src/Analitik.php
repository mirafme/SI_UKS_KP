<?php
declare(strict_types=1);

/**
 * Data untuk halaman Analitik.
 *
 * Halaman ini sengaja terpisah dari Dashboard operasional:
 *   * Dashboard menjawab "apa yang terjadi hari ini";
 *   * Analitik menjawab "apa yang berubah, mengapa, dan apa tindak lanjutnya".
 *
 * Aturan yang dipatuhi seluruh kueri di sini:
 *   * hanya `void = 0` yang dihitung sebagai layanan sah;
 *   * tanggal memakai `tanggal_layanan`, BUKAN `created_at`;
 *   * tidak ada dimensi yang tidak ada di skema (jenis kelamin, usia, jam
 *     kunjungan tidak pernah dikarang);
 *   * angka kategori mengikuti aturan rekap Laporan (satu kunjungan satu
 *     kategori, hanya layanan sah), sehingga tanpa filter angkanya sama;
 *   * bila sampel terlalu kecil, kesimpulan dan persentase ditahan.
 */
final class Analitik
{
    /** Jenis periode bawaan. */
    public const JENIS_BAWAAN = 'bulan';

    /** Jenis periode yang diizinkan. Nilai lain jatuh ke bawaan. */
    public const JENIS = ['bulan', 'semester', 'tahun'];

    /** Di bawah jumlah ini, arah tren/persentase tidak disimpulkan. */
    private const AMBANG_SAMPEL = 20;

    /**
     * Menerjemahkan pilihan jenis + nilai periode menjadi rentang tanggal.
     *
     * Jenis dan nilai:
     *   * `bulan`    -> `YYYY-MM`, mis. `2026-10`;
     *   * `semester` -> `YYYY-ganjil` / `YYYY-genap`;
     *   * `tahun`    -> `YYYY`.
     *
     * Semester mengikuti kalender sekolah: Ganjil Juli-Desember, Genap
     * Januari-Juni. Tahun ajaran ditulis `2026/2027`.
     *
     * @return array<string,mixed>
     */
    public static function periode(?string $jenis = null, ?string $nilai = null): array
    {
        $jenis = in_array((string) $jenis, self::JENIS, true)
            ? (string) $jenis
            : self::JENIS_BAWAAN;

        $hariIni = date('Y-m-d');
        $rentang = self::rentangData();
        $opsi    = self::opsiNilai($jenis, $rentang['awal'], $hariIni);
        $sah     = array_column($opsi, 'nilai');

        if ($nilai === null || !in_array((string) $nilai, $sah, true)) {
            $nilai = self::nilaiBawaan($jenis, $rentang['akhir'], $hariIni);
        }

        $nilai  = (string) $nilai;
        $detail = self::detailPeriode($jenis, $nilai);

        // Cadangan terakhir: opsi teratas. Seharusnya tidak pernah terjadi.
        if ($detail === null && $opsi !== []) {
            $nilai  = (string) $opsi[0]['nilai'];
            $detail = self::detailPeriode($jenis, $nilai);
        }

        $detail ??= self::detailPeriode(self::JENIS_BAWAAN, date('Y-m')) ?? [
            'awal'        => $hariIni,
            'akhir_alami' => $hariIni,
            'label'       => 'Periode',
        ];

        $berjalan = $detail['akhir_alami'] > $hariIni;
        $akhir    = $berjalan ? $hariIni : $detail['akhir_alami'];

        $pembanding   = null;
        $nilaiSebelum = self::sebelumnya($jenis, $nilai);

        if ($nilaiSebelum !== null) {
            $detailSebelum = self::detailPeriode($jenis, $nilaiSebelum);

            if ($detailSebelum !== null) {
                /*
                 | Pembanding hanya sah bila seluruh rentangnya tercakup data.
                 | Contoh: pada data 13 bulan, Semester Genap 2025/2026 punya
                 | pembanding Ganjil 2025/2026 yang baru terisi sebagian.
                 */
                $lengkap = $rentang['awal'] !== null
                    && $rentang['akhir'] !== null
                    && $detailSebelum['awal'] >= $rentang['awal']
                    && $detailSebelum['akhir_alami'] <= $rentang['akhir'];

                $pembanding = [
                    'nilai'      => $nilaiSebelum,
                    'label'      => $detailSebelum['label'],
                    'awal'       => $detailSebelum['awal'],
                    'akhir'      => $detailSebelum['akhir_alami'],
                    'lengkap'    => $lengkap,
                    'data_awal'  => $rentang['awal'],
                    'data_akhir' => $rentang['akhir'],
                ];
            }
        }

        return [
            'jenis'       => $jenis,
            'nilai'       => $nilai,
            'label'       => $detail['label'],
            'awal'        => $detail['awal'],
            'akhir'       => $akhir,
            'akhir_alami' => $detail['akhir_alami'],
            'hari'        => self::selisihHari($detail['awal'], $akhir),
            'berjalan'    => $berjalan,
            'pembanding'  => $pembanding,
        ];
    }

    /**
     * Pilihan dropdown jenis dan nilai periode.
     *
     * Daftar nilai mengikuti jenis yang dipilih dan hanya memuat periode yang
     * masuk akal untuk data yang ada (dari bulan/tahun data pertama sampai
     * periode berjalan sekarang).
     *
     * @return array{
     *     jenis:list<array{nilai:string,label:string}>,
     *     nilai:list<array{nilai:string,label:string,berjalan:bool}>
     * }
     */
    public static function opsiPeriode(?array $periode = null): array
    {
        $periode = $periode ?? self::periode();
        $rentang = self::rentangData();

        return [
            'jenis' => [
                ['nilai' => 'bulan', 'label' => 'Bulan'],
                ['nilai' => 'semester', 'label' => 'Semester'],
                ['nilai' => 'tahun', 'label' => 'Tahun'],
            ],
            'nilai' => self::opsiNilai(
                (string) $periode['jenis'],
                $rentang['awal'],
                date('Y-m-d')
            ),
        ];
    }

    /**
     * Rentang tanggal data sah yang tersedia.
     *
     * @return array{awal:?string,akhir:?string}
     */
    private static function rentangData(): array
    {
        $baris = Database::pdo()->query(
            'SELECT MIN(tanggal_layanan) AS awal, MAX(tanggal_layanan) AS akhir
               FROM layanan
              WHERE void = 0'
        )->fetch() ?: [];

        return [
            'awal'  => isset($baris['awal']) && $baris['awal'] !== null ? (string) $baris['awal'] : null,
            'akhir' => isset($baris['akhir']) && $baris['akhir'] !== null ? (string) $baris['akhir'] : null,
        ];
    }

    /**
     * Nilai periode bawaan: periode lengkap terakhir yang memuat data terakhir;
     * bila periode berjalan belum selesai, mundur satu periode.
     */
    private static function nilaiBawaan(string $jenis, ?string $acuan, string $hariIni): string
    {
        $acuan = $acuan ?? $hariIni;

        if ($jenis === 'bulan') {
            $nilai  = date('Y-m', strtotime($acuan));
            $detail = self::detailPeriode('bulan', $nilai);

            if ($detail !== null && $detail['akhir_alami'] > $hariIni) {
                $nilai = date('Y-m', strtotime($nilai . '-01 -1 month'));
            }

            return $nilai;
        }

        if ($jenis === 'semester') {
            $nilai  = self::semesterDariTanggal($acuan);
            $detail = self::detailPeriode('semester', $nilai);

            if ($detail !== null && $detail['akhir_alami'] > $hariIni) {
                $nilai = (string) self::sebelumnya('semester', $nilai);
            }

            return $nilai;
        }

        $tahun = (int) date('Y', strtotime($acuan));

        if ($tahun . '-12-31' > $hariIni) {
            $tahun--;
        }

        return (string) $tahun;
    }

    /**
     * Daftar nilai periode untuk satu jenis, terbaru lebih dulu.
     *
     * @return list<array{nilai:string,label:string,berjalan:bool}>
     */
    private static function opsiNilai(string $jenis, ?string $awalData, string $hariIni): array
    {
        $daftar = [];

        if ($jenis === 'bulan') {
            $selesai = (int) strtotime(date('Y-m-01', strtotime($hariIni)));
            $mulai   = $awalData !== null
                ? (int) strtotime(date('Y-m-01', strtotime($awalData)))
                : (int) strtotime(date('Y-m-01', strtotime($hariIni . ' -1 month')));

            if ($mulai > $selesai) {
                $mulai = $selesai;
            }

            for ($cursor = $selesai; $cursor >= $mulai; $cursor = (int) strtotime('-1 month', $cursor)) {
                $nilai  = date('Y-m', $cursor);
                $detail = self::detailPeriode('bulan', $nilai);

                if ($detail === null) {
                    continue;
                }

                $berjalan = $detail['akhir_alami'] > $hariIni;
                $daftar[] = [
                    'nilai'    => $nilai,
                    'label'    => $detail['label'] . ($berjalan ? ' (berjalan)' : ''),
                    'berjalan' => $berjalan,
                ];
            }

            return $daftar;
        }

        if ($jenis === 'semester') {
            $selesai = self::semesterDariTanggal($hariIni);
            $mulai   = $awalData !== null
                ? self::semesterDariTanggal($awalData)
                : (string) self::sebelumnya('semester', $selesai);

            $cursor = $selesai;
            for ($i = 0; $i < 200; $i++) {
                $detail = self::detailPeriode('semester', $cursor);

                if ($detail === null) {
                    break;
                }

                $berjalan = $detail['akhir_alami'] > $hariIni;
                $daftar[] = [
                    'nilai'    => $cursor,
                    'label'    => $detail['label'] . ($berjalan ? ' (berjalan)' : ''),
                    'berjalan' => $berjalan,
                ];

                if ($cursor === $mulai) {
                    break;
                }

                $cursor = (string) self::sebelumnya('semester', $cursor);
            }

            return $daftar;
        }

        $selesai = (int) date('Y', strtotime($hariIni));
        $mulai   = $awalData !== null ? (int) date('Y', strtotime($awalData)) : $selesai - 1;

        if ($mulai > $selesai) {
            $mulai = $selesai;
        }

        for ($tahun = $selesai; $tahun >= $mulai; $tahun--) {
            $detail = self::detailPeriode('tahun', (string) $tahun);

            if ($detail === null) {
                continue;
            }

            $berjalan = $detail['akhir_alami'] > $hariIni;
            $daftar[] = [
                'nilai'    => (string) $tahun,
                'label'    => $detail['label'] . ($berjalan ? ' (berjalan)' : ''),
                'berjalan' => $berjalan,
            ];
        }

        return $daftar;
    }

    private static function semesterDariTanggal(string $tanggal): string
    {
        $waktu = (int) strtotime($tanggal);
        $tahun = (int) date('Y', $waktu);
        $bulan = (int) date('n', $waktu);

        return $bulan >= 7 ? $tahun . '-ganjil' : $tahun . '-genap';
    }

    private static function sebelumnya(string $jenis, string $nilai): ?string
    {
        if ($jenis === 'bulan') {
            $waktu = strtotime($nilai . '-01');

            return $waktu === false ? null : date('Y-m', strtotime('-1 month', $waktu));
        }

        if ($jenis === 'tahun') {
            return ctype_digit($nilai) ? (string) ((int) $nilai - 1) : null;
        }

        if ($jenis === 'semester' && preg_match('/^(\d{4})-(ganjil|genap)$/', $nilai, $cocok)) {
            $tahun = (int) $cocok[1];

            return $cocok[2] === 'ganjil'
                ? $tahun . '-genap'
                : ($tahun - 1) . '-ganjil';
        }

        return null;
    }

    /**
     * @return array{awal:string,akhir_alami:string,label:string}|null
     */
    private static function detailPeriode(string $jenis, string $nilai): ?array
    {
        if ($jenis === 'bulan') {
            if (!preg_match('/^(\d{4})-(\d{2})$/', $nilai, $cocok)) {
                return null;
            }

            $tahun = (int) $cocok[1];
            $bulan = (int) $cocok[2];

            if ($bulan < 1 || $bulan > 12) {
                return null;
            }

            $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
            [$panjang] = nama_bulan();

            return [
                'awal'        => $awal,
                'akhir_alami' => date('Y-m-t', (int) strtotime($awal)),
                'label'       => $panjang[$bulan - 1] . ' ' . $tahun,
            ];
        }

        if ($jenis === 'semester') {
            if (!preg_match('/^(\d{4})-(ganjil|genap)$/', $nilai, $cocok)) {
                return null;
            }

            $tahun = (int) $cocok[1];

            if ($cocok[2] === 'ganjil') {
                return [
                    'awal'        => sprintf('%04d-07-01', $tahun),
                    'akhir_alami' => sprintf('%04d-12-31', $tahun),
                    'label'       => 'Semester Ganjil ' . $tahun . '/' . ($tahun + 1),
                ];
            }

            return [
                'awal'        => sprintf('%04d-01-01', $tahun),
                'akhir_alami' => sprintf('%04d-06-30', $tahun),
                'label'       => 'Semester Genap ' . ($tahun - 1) . '/' . $tahun,
            ];
        }

        if ($jenis === 'tahun' && preg_match('/^\d{4}$/', $nilai)) {
            $tahun = (int) $nilai;

            if ($tahun < 1900 || $tahun > 2200) {
                return null;
            }

            return [
                'awal'        => $tahun . '-01-01',
                'akhir_alami' => $tahun . '-12-31',
                'label'       => 'Tahun ' . $tahun,
            ];
        }

        return null;
    }

    /**
     * Semua data yang dibutuhkan halaman Analitik.
     *
     * @return array<string,mixed>
     */
    public static function all(?string $jenis = null, ?string $nilai = null, array $filters = []): array
    {
        $periode = self::periode($jenis, $nilai);
        $filters = self::normaliseFilters($filters);

        $ringkas = self::ringkas($periode['awal'], $periode['akhir'], $periode['hari'], $filters);
        $pembanding = null;

        if ($periode['pembanding'] !== null) {
            $hariPembanding = self::selisihHari(
                (string) $periode['pembanding']['awal'],
                (string) $periode['pembanding']['akhir']
            );

            $pembanding = self::ringkas(
                $periode['pembanding']['awal'],
                $periode['pembanding']['akhir'],
                $hariPembanding,
                $filters
            );
            $pembanding['nilai']     = $periode['pembanding']['nilai'];
            $pembanding['label']     = $periode['pembanding']['label'];
            $pembanding['awal']      = $periode['pembanding']['awal'];
            $pembanding['akhir']     = $periode['pembanding']['akhir'];
            $pembanding['lengkap']   = (bool) $periode['pembanding']['lengkap'];
            $pembanding['data_awal'] = $periode['pembanding']['data_awal'];
        }

        $kategori  = self::kategori($periode['awal'], $periode['akhir'], $filters);
        $kelas     = self::kelas($periode['awal'], $periode['akhir'], $filters);
        $berulang  = self::berulang($periode['awal'], $periode['akhir'], $filters);
        $suhu      = self::suhu($periode['awal'], $periode['akhir'], $filters);
        $obat      = self::obat($periode['awal'], $periode['akhir'], $filters);
        $tindakan  = self::tindakan($periode['awal'], $periode['akhir'], $filters);
        $profil    = self::profilHari($periode['awal'], $periode['akhir'], $filters);
        $tren      = self::tren(
            $periode['awal'],
            $periode['akhir'],
            $periode['jenis'] === 'bulan' ? 'harian' : 'bulanan',
            $filters
        );
        $mutu      = self::mutu($periode, $ringkas, $filters);

        return [
            'periode'    => $periode,
            'periode_opsi' => self::opsiPeriode($periode),
            'ringkas'    => $ringkas,
            'pembanding' => $pembanding,
            'tren'       => $tren,
            'profil'     => $profil,
            'kategori'   => $kategori,
            'kelas'      => $kelas,
            'berulang'   => $berulang,
            'suhu'       => $suhu,
            'obat'       => $obat,
            'tindakan'   => $tindakan,
            'mutu'       => $mutu,
            'filters'    => $filters,
            'filter_options' => self::filterOptions(),
            'insight'    => self::insight($periode, $ringkas, $pembanding, $kategori, $profil, $berulang),
            'demo'       => self::adaDataDemo(),
        ];
    }

    /**
     * Nilai dropdown dimensi yang memang tersedia di skema UKS.
     *
     * @return array{kategori:list<array{id:int,nama:string}>,kelas:list<string>,status:list<array{id:string,nama:string}>}
     */
    public static function filterOptions(): array
    {
        $pdo = Database::pdo();
        $kategori = [];
        foreach ($pdo->query("SELECT id, nama FROM kategori_keluhan WHERE aktif = 1 ORDER BY nama ASC")->fetchAll() as $baris) {
            $kategori[] = ['id' => (int) $baris['id'], 'nama' => (string) $baris['nama']];
        }

        $kelas = [];
        foreach ($pdo->query("SELECT DISTINCT COALESCE(NULLIF(l.kelas_saat_itu, ''), s.kelas) AS kelas FROM layanan l LEFT JOIN siswa s ON s.id = l.siswa_id WHERE l.void = 0 AND COALESCE(NULLIF(l.kelas_saat_itu, ''), s.kelas) IS NOT NULL ORDER BY kelas ASC")->fetchAll() as $baris) {
            $kelas[] = (string) $baris['kelas'];
        }

        return [
            'kategori' => $kategori,
            'kelas' => $kelas,
            'status' => [
                ['id' => 'di_uks', 'nama' => 'Di UKS'],
                ['id' => 'di_kamar', 'nama' => 'Di kamar'],
                ['id' => 'dirujuk', 'nama' => 'Dirujuk'],
            ],
        ];
    }

    /** @return array{kategori:string,kelas:string,status:string} */
    private static function normaliseFilters(array $filters): array
    {
        $kategori = (string) ($filters['kategori'] ?? '');

        return [
            'kategori' => $kategori === 'tanpa' || ctype_digit($kategori) ? $kategori : '',
            'kelas' => trim((string) ($filters['kelas'] ?? '')),
            'status' => in_array((string) ($filters['status'] ?? ''), ['di_uks', 'di_kamar', 'dirujuk'], true)
                ? (string) $filters['status']
                : '',
        ];
    }

    /** @param array{kategori:string,kelas:string,status:string} $filters */
    private static function filterSql(array $filters, array &$params, string $alias = 'l'): string
    {
        $sql = '';
        if ($filters['kategori'] === 'tanpa') {
            $sql .= " AND {$alias}.kategori_keluhan_id IS NULL";
        } elseif ($filters['kategori'] !== '') {
            $sql .= " AND {$alias}.kategori_keluhan_id = ?";
            $params[] = (int) $filters['kategori'];
        }
        if ($filters['kelas'] !== '') {
            $sql .= " AND COALESCE(NULLIF({$alias}.kelas_saat_itu, ''), (SELECT s2.kelas FROM siswa s2 WHERE s2.id = {$alias}.siswa_id)) = ?";
            $params[] = $filters['kelas'];
        }
        if ($filters['status'] !== '') {
            $sql .= " AND COALESCE({$alias}.status, 'di_uks') = ?";
            $params[] = $filters['status'];
        }
        return $sql;
    }

    /**
     * Angka inti satu rentang.
     *
     * @return array<string,int|float>
     */
    private static function ringkas(string $awal, string $akhir, int $hari, array $filters = []): array
    {
        $params = [$awal, $akhir];
        $where = self::filterSql($filters, $params);
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) AS total,
                    COUNT(DISTINCT l.siswa_id) AS siswa,
                    COALESCE(SUM(COALESCE(l.status, \'di_uks\') = \'di_uks\'), 0) AS uks,
                    COALESCE(SUM(COALESCE(l.status, \'di_uks\') = \'di_kamar\'), 0) AS kamar,
                    COALESCE(SUM(COALESCE(l.status, \'di_uks\') = \'dirujuk\'), 0) AS rujuk,
                    COALESCE(SUM(l.kategori_keluhan_id IS NULL), 0) AS tanpa_kategori,
                    COALESCE(SUM(l.suhu IS NULL), 0) AS tanpa_suhu,
                    COALESCE(SUM(l.suhu >= 38.0), 0) AS suhu_tinggi,
                    AVG(l.suhu) AS rata_suhu
               FROM layanan l
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $where
        );
        $stmt->execute($params);
        $baris = $stmt->fetch() ?: [];

        $total = (int) ($baris['total'] ?? 0);

        return [
            'total'           => $total,
            'siswa'           => (int) ($baris['siswa'] ?? 0),
            'uks'             => (int) ($baris['uks'] ?? 0),
            'kamar'           => (int) ($baris['kamar'] ?? 0),
            'rujuk'           => (int) ($baris['rujuk'] ?? 0),
            'tanpa_kategori'  => (int) ($baris['tanpa_kategori'] ?? 0),
            'tanpa_suhu'      => (int) ($baris['tanpa_suhu'] ?? 0),
            'suhu_tinggi'     => (int) ($baris['suhu_tinggi'] ?? 0),
            'rata_suhu'       => $baris['rata_suhu'] !== null ? (float) $baris['rata_suhu'] : null,
            'hari'            => max(1, $hari),
            'rata_harian'     => $hari > 0 ? $total / $hari : 0.0,
            'persen_rujuk'    => $total > 0 ? ((int) ($baris['rujuk'] ?? 0) / $total * 100) : 0.0,
            'persen_kamar'    => $total > 0 ? ((int) ($baris['kamar'] ?? 0) / $total * 100) : 0.0,
            'persen_terkategori' => $total > 0
                ? (($total - (int) ($baris['tanpa_kategori'] ?? 0)) / $total * 100)
                : 0.0,
        ];
    }

    /**
     * Tren kunjungan dengan butir waktu mengikuti jenis periode.
     *
     * Bulan -> harian; semester/tahun -> bulanan. Tujuannya agar grafik tetap
     * terbaca tanpa memaksa ratusan batang. Butir pertama/terakhir yang belum
     * penuh ditandai `sebagian` lalu dikeluarkan dari rata-rata.
     *
     * @return array<string,mixed>
     */
    private static function tren(string $awal, string $akhir, string $mode, array $filters = []): array
    {
        $params = [$awal, $akhir];
        $where = self::filterSql($filters, $params);
        $stmt = Database::pdo()->prepare(
            'SELECT l.tanggal_layanan AS tanggal, COUNT(*) AS jumlah
               FROM layanan l
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $where . '
              GROUP BY l.tanggal_layanan
              ORDER BY l.tanggal_layanan ASC'
        );
        $stmt->execute($params);

        $perTanggal = [];
        foreach ($stmt->fetchAll() as $baris) {
            $perTanggal[(string) $baris['tanggal']] = (int) $baris['jumlah'];
        }

        $butir  = [];
        $awalTs = (int) strtotime($awal);
        $batas  = (int) strtotime($akhir);
        $cursor = $awalTs;
        $hariIni = date('Y-m-d');

        while ($cursor <= $batas) {
            $tanggal = date('Y-m-d', $cursor);

            if ($mode === 'harian') {
                $kunci = $tanggal;
                $label = format_tanggal_id($tanggal, 'hari_bulan');
                $judul = format_tanggal_id($tanggal, 'short');
                // Hari berjalan belum selesai, jadi tidak ikut rata-rata.
                $sebagian = $tanggal === $hariIni;
            } else {
                $kunci = date('Y-m', $cursor);
                [$panjang] = nama_bulan();
                $label = $panjang[(int) date('n', $cursor) - 1] . ' ' . date('Y', $cursor);
                $judul = $label;

                $awalBulan  = (int) strtotime(date('Y-m-01', $cursor));
                $akhirBulan = (int) strtotime(date('Y-m-t', $cursor));
                $sebagian   = max($awalBulan, $awalTs) > $awalBulan
                    || min($akhirBulan, $batas) < $akhirBulan;
            }

            if (!isset($butir[$kunci])) {
                $butir[$kunci] = [
                    'kunci'    => $kunci,
                    'label'    => $label,
                    'judul'    => $judul,
                    'value'    => 0,
                    'sebagian' => $sebagian,
                ];
            } elseif ($sebagian) {
                $butir[$kunci]['sebagian'] = true;
            }

            $butir[$kunci]['value'] += $perTanggal[$tanggal] ?? 0;
            $cursor = (int) strtotime('+1 day', $cursor);
        }

        $series = array_values($butir);
        $total  = (int) array_sum(array_column($series, 'value'));
        $puncak = null;
        $nilaiPenuh  = 0;
        $jumlahPenuh = 0;
        $sebagian    = 0;

        foreach ($series as $titik) {
            if ($titik['value'] > 0 && ($puncak === null || $titik['value'] > $puncak['value'])) {
                $puncak = $titik;
            }

            if ($titik['sebagian']) {
                $sebagian++;
            } else {
                $nilaiPenuh += (int) $titik['value'];
                $jumlahPenuh++;
            }
        }

        foreach ($series as $index => $titik) {
            $series[$index]['judul'] = $titik['judul'] . ': ' . $titik['value'] . ' kunjungan'
                . ($titik['sebagian'] ? ' (belum penuh)' : '');
        }

        return [
            'mode'     => $mode,
            'series'   => $series,
            'total'    => $total,
            'puncak'   => $puncak,
            // Rata-rata hanya dari butir penuh, supaya garis bantu tidak
            // tertarik turun oleh butir pertama/terakhir yang belum lengkap.
            'rata'     => $jumlahPenuh > 0
                ? $nilaiPenuh / $jumlahPenuh
                : ($series !== [] ? $total / count($series) : 0.0),
            'sebagian' => $sebagian,
        ];
    }

    /**
     * Profil kunjungan menurut hari dalam seminggu.
     *
     * @return array<string,mixed>
     */
    private static function profilHari(string $awal, string $akhir, array $filters = []): array
    {
        $params = [$awal, $akhir];
        $where = self::filterSql($filters, $params);
        $stmt = Database::pdo()->prepare(
            'SELECT DAYOFWEEK(l.tanggal_layanan) AS hari, COUNT(*) AS jumlah
               FROM layanan l
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $where . '
              GROUP BY DAYOFWEEK(l.tanggal_layanan)'
        );
        $stmt->execute($params);

        $jumlah = array_fill(1, 7, 0);
        foreach ($stmt->fetchAll() as $baris) {
            $jumlah[(int) $baris['hari']] = (int) $baris['jumlah'];
        }

        $kemunculan = array_fill(1, 7, 0);
        $cursor = (int) strtotime($awal);
        $batas  = (int) strtotime($akhir);

        while ($cursor <= $batas) {
            $kemunculan[(int) date('w', $cursor) + 1]++;
            $cursor = (int) strtotime('+1 day', $cursor);
        }

        $nama = [1 => 'Minggu', 2 => 'Senin', 3 => 'Selasa', 4 => 'Rabu', 5 => 'Kamis', 6 => 'Jumat', 7 => 'Sabtu'];
        $urut = [2, 3, 4, 5, 6, 7, 1];
        $total = array_sum($jumlah);

        $baris = [];
        foreach ($urut as $index) {
            $baris[] = [
                'label'    => $nama[$index],
                'total'    => $jumlah[$index],
                'hari'     => $kemunculan[$index],
                'rata'     => $kemunculan[$index] > 0 ? $jumlah[$index] / $kemunculan[$index] : 0.0,
                'persen'   => $total > 0 ? $jumlah[$index] / $total * 100 : 0.0,
            ];
        }

        $tertinggi = null;
        $terendah  = null;

        foreach ($baris as $satu) {
            if ($satu['hari'] <= 0) {
                continue;
            }
            if ($tertinggi === null || $satu['rata'] > $tertinggi['rata']) {
                $tertinggi = $satu;
            }
            if ($terendah === null || $satu['rata'] < $terendah['rata']) {
                $terendah = $satu;
            }
        }

        return [
            'baris'      => $baris,
            'total'      => $total,
            'rata'       => $total > 0 ? $total / max(1, array_sum($kemunculan)) : 0.0,
            'tertinggi'  => $tertinggi,
            'terendah'   => $terendah,
        ];
    }

    /**
     * Pareto kategori keluhan, memakai ulang rekap Laporan.
     *
     * @return array<string,mixed>
     */
    private static function kategori(string $awal, string $akhir, array $filters = []): array
    {
        $params = [Laporan::TANPA_KATEGORI, $awal, $akhir];
        $where = self::filterSql($filters, $params);
        $stmt = Database::pdo()->prepare(
            'SELECT COALESCE(k.nama, ?) AS kategori, COUNT(*) AS total
               FROM layanan l
          LEFT JOIN kategori_keluhan k ON k.id = l.kategori_keluhan_id
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $where . '
              GROUP BY kategori
              ORDER BY total DESC, kategori ASC'
        );
        $stmt->execute($params);
        $rekap = $stmt->fetchAll();
        $baris = [];
        $tanpa = 0;

        foreach ($rekap as $satu) {
            if ($satu['kategori'] === Laporan::TANPA_KATEGORI) {
                $tanpa = (int) $satu['total'];
                continue;
            }

            $baris[] = [
                'kategori' => (string) $satu['kategori'],
                'total'    => (int) $satu['total'],
            ];
        }

        $total = (int) array_sum(array_column($baris, 'total'));
        $jalan = 0;
        $pareto80 = 0;

        foreach ($baris as $index => $satu) {
            $jalan += $satu['total'];
            $baris[$index]['persen']     = $total > 0 ? $satu['total'] / $total * 100 : 0.0;
            $baris[$index]['kumulatif']  = $total > 0 ? $jalan / $total * 100 : 0.0;

            if ($pareto80 === 0 && $baris[$index]['kumulatif'] >= 80.0) {
                $pareto80 = $index + 1;
            }
        }

        return [
            'baris'   => $baris,
            'total'   => $total,
            'tanpa'   => $tanpa,
            'jumlah'  => count($baris),
            'pareto80' => $pareto80,
        ];
    }

    /**
     * Kunjungan per kelas, dibandingkan dengan jumlah siswa aktif.
     *
     * @return array<string,mixed>
     */
    private static function kelas(string $awal, string $akhir, array $filters = []): array
    {
        $params = [$awal, $akhir];
        $where = self::filterSql($filters, $params);
        $stmt = Database::pdo()->prepare(
            'SELECT COALESCE(NULLIF(l.kelas_saat_itu, \'\'), s.kelas) AS kelas,
                    COUNT(*) AS kunjungan,
                    COUNT(DISTINCT l.siswa_id) AS siswa
               FROM layanan l
               JOIN siswa s ON s.id = l.siswa_id
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $where . '
              GROUP BY kelas
              ORDER BY kunjungan DESC, kelas ASC'
        );
        $stmt->execute($params);
        $data = $stmt->fetchAll();

        $aktif = [];
        foreach (Database::pdo()->query(
            'SELECT kelas, COUNT(*) AS jumlah FROM siswa WHERE status = \'aktif\' GROUP BY kelas'
        )->fetchAll() as $baris) {
            $aktif[(string) $baris['kelas']] = (int) $baris['jumlah'];
        }

        $total = (int) array_sum(array_column($data, 'kunjungan'));
        $baris = [];

        foreach ($data as $satu) {
            $kelas = (string) ($satu['kelas'] ?? 'Tanpa kelas');
            $kunjungan = (int) $satu['kunjungan'];
            $siswa = (int) $satu['siswa'];
            $siswaAktif = $aktif[$kelas] ?? 0;

            $baris[] = [
                'kelas'       => $kelas,
                'kunjungan'   => $kunjungan,
                'siswa'       => $siswa,
                'siswa_aktif' => $siswaAktif,
                'cakupan'     => $siswaAktif > 0 ? $siswa / $siswaAktif * 100 : null,
                'per_siswa'   => $siswa > 0 ? $kunjungan / $siswa : 0.0,
                'persen'      => $total > 0 ? $kunjungan / $total * 100 : 0.0,
            ];
        }

        return ['baris' => $baris, 'total' => $total];
    }

    /**
     * Distribusi frekuensi kunjungan per siswa.
     *
     * @return array<string,mixed>
     */
    private static function berulang(string $awal, string $akhir, array $filters = []): array
    {
        $params = [$awal, $akhir];
        $where = self::filterSql($filters, $params);
        $stmt = Database::pdo()->prepare(
            'SELECT l.siswa_id, s.nama, COALESCE(NULLIF(l.kelas_saat_itu, \'\'), s.kelas) AS kelas, COUNT(*) AS jumlah
               FROM layanan l
               JOIN siswa s ON s.id = l.siswa_id
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $where . '
              GROUP BY l.siswa_id, s.nama, kelas
              ORDER BY jumlah DESC, s.nama ASC'
        );
        $stmt->execute($params);
        $kelompokKelas = $stmt->fetchAll();
        $barisSiswa = [];

        foreach ($kelompokKelas as $baris) {
            $siswaId = (int) $baris['siswa_id'];
            if (!isset($barisSiswa[$siswaId])) {
                $barisSiswa[$siswaId] = [
                    'siswa_id' => $siswaId,
                    'nama' => (string) $baris['nama'],
                    'jumlah' => 0,
                    'kelas' => [],
                ];
            }

            $barisSiswa[$siswaId]['jumlah'] += (int) $baris['jumlah'];
            $kelas = trim((string) ($baris['kelas'] ?? ''));
            $barisSiswa[$siswaId]['kelas'][$kelas !== '' ? $kelas : 'Tanpa kelas'] = true;
        }

        $barisSiswa = array_values($barisSiswa);
        usort(
            $barisSiswa,
            static function (array $a, array $b): int {
                if ($a['jumlah'] !== $b['jumlah']) {
                    return $b['jumlah'] <=> $a['jumlah'];
                }

                return [$a['nama'], $a['siswa_id']] <=> [$b['nama'], $b['siswa_id']];
            }
        );

        $distribusi = [
            'sekali'   => 0,
            'dua'      => 0,
            'tiga'     => 0,
            'sering'   => 0,
        ];
        $unik = 0;
        $berulang = 0;
        $sering = 0;
        $kunjunganBerulang = 0;
        $maks = 0;
        $jumlahKunjungan = 0;
        $top = [];

        foreach ($barisSiswa as $baris) {
            $n = (int) $baris['jumlah'];
            if ($n > 1 && count($top) < 3) {
                $top[] = [
                    'nama' => (string) $baris['nama'],
                    'kelas' => implode(', ', array_keys($baris['kelas'])),
                    'jumlah' => $n,
                ];
            }
            $unik++;
            $jumlahKunjungan += $n;
            $maks = max($maks, $n);

            if ($n === 1) {
                $distribusi['sekali']++;
            } elseif ($n === 2) {
                $distribusi['dua']++;
                $berulang++;
                $kunjunganBerulang += $n;
            } elseif ($n <= 4) {
                $distribusi['tiga']++;
                $berulang++;
                $kunjunganBerulang += $n;
            } else {
                $distribusi['sering']++;
                $berulang++;
                $sering++;
                $kunjunganBerulang += $n;
            }
        }

        return [
            'unik'               => $unik,
            'berulang'           => $berulang,
            'sering'             => $sering,
            'kunjungan_berulang' => $kunjunganBerulang,
            'jumlah_kunjungan'   => $jumlahKunjungan,
            'persen_berulang'    => $unik > 0 ? $berulang / $unik * 100 : 0.0,
            'persen_kunjungan'   => $jumlahKunjungan > 0 ? $kunjunganBerulang / $jumlahKunjungan * 100 : 0.0,
            'rata_per_siswa'     => $unik > 0 ? $jumlahKunjungan / $unik : 0.0,
            'maks'               => $maks,
            'distribusi'         => [
                ['label' => '1 kali',    'jumlah' => $distribusi['sekali']],
                ['label' => '2 kali',    'jumlah' => $distribusi['dua']],
                ['label' => '3-4 kali',  'jumlah' => $distribusi['tiga']],
                ['label' => '5 kali +',  'jumlah' => $distribusi['sering']],
            ],
            'total_siswa'        => $unik,
            'top'                => $top,
        ];
    }

    /**
     * Sebaran kategori suhu memakai ambang yang sama dengan seluruh aplikasi.
     *
     * @return array<string,mixed>
     */
    private static function suhu(string $awal, string $akhir, array $filters = []): array
    {
        $params = [$awal, $akhir];
        $where = self::filterSql($filters, $params);
        $stmt = Database::pdo()->prepare(
            'SELECT COALESCE(SUM(l.suhu < 37.5), 0) AS normal,
                    COALESCE(SUM(l.suhu >= 37.5 AND l.suhu < 38.0), 0) AS sedang,
                    COALESCE(SUM(l.suhu >= 38.0), 0) AS tinggi,
                    COALESCE(SUM(l.suhu IS NULL), 0) AS kosong,
                    AVG(l.suhu) AS rata
               FROM layanan l
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $where
        );
        $stmt->execute($params);
        $baris = $stmt->fetch() ?: [];

        $normal = (int) ($baris['normal'] ?? 0);
        $sedang = (int) ($baris['sedang'] ?? 0);
        $tinggi = (int) ($baris['tinggi'] ?? 0);
        $kosong = (int) ($baris['kosong'] ?? 0);
        $terukur = $normal + $sedang + $tinggi;
        $total = $terukur + $kosong;

        $daftar = [
            ['kunci' => 'normal', 'label' => '< 37,5 °C', 'jumlah' => $normal, 'kelas' => 'bg-primary'],
            ['kunci' => 'sedang', 'label' => '37,5 - 37,9 °C', 'jumlah' => $sedang, 'kelas' => 'bg-kamar-fg'],
            ['kunci' => 'tinggi', 'label' => '≥ 38,0 °C', 'jumlah' => $tinggi, 'kelas' => 'bg-rujuk-fg'],
            ['kunci' => 'kosong', 'label' => 'Tidak diukur', 'jumlah' => $kosong, 'kelas' => 'bg-border'],
        ];

        foreach ($daftar as $index => $satu) {
            $daftar[$index]['persen'] = $total > 0 ? $satu['jumlah'] / $total * 100 : 0.0;
        }

        return [
            'baris'     => $daftar,
            'terukur'   => $terukur,
            'kosong'    => $kosong,
            'rata'      => $baris['rata'] !== null ? (float) $baris['rata'] : null,
            'persen_tinggi' => $total > 0 ? $tinggi / $total * 100 : 0.0,
        ];
    }

    /**
     * Pemakaian obat pada rentang tersebut.
     *
     * @return array<string,mixed>
     */
    private static function obat(string $awal, string $akhir, array $filters = []): array
    {
        $params = [$awal, $akhir];
        $where = self::filterSql($filters, $params);
        $stmt = Database::pdo()->prepare(
            'SELECT o.nama,
                    COUNT(*) AS jumlah,
                    COUNT(DISTINCT lo.layanan_id) AS kunjungan
               FROM layanan_obat lo
               JOIN obat o ON o.id = lo.obat_id
               JOIN layanan l ON l.id = lo.layanan_id
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $where . '
              GROUP BY o.id, o.nama
              ORDER BY jumlah DESC, o.nama ASC'
        );
        $stmt->execute($params);
        $data = $stmt->fetchAll();

        $totalParams = [$awal, $akhir];
        $totalWhere = self::filterSql($filters, $totalParams);
        $totalLayanan = self::hitung(
            'SELECT COUNT(*) FROM layanan l WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $totalWhere,
            $totalParams
        );
        $total = (int) array_sum(array_column($data, 'jumlah'));

        return self::lengkapiPemakaian($data, $total, $totalLayanan);
    }

    /**
     * Pemakaian tindakan pada rentang tersebut.
     *
     * @return array<string,mixed>
     */
    private static function tindakan(string $awal, string $akhir, array $filters = []): array
    {
        $params = [$awal, $akhir];
        $where = self::filterSql($filters, $params);
        $stmt = Database::pdo()->prepare(
            'SELECT t.nama,
                    COUNT(*) AS jumlah,
                    COUNT(DISTINCT lt.layanan_id) AS kunjungan
               FROM layanan_tindakan lt
               JOIN tindakan t ON t.id = lt.tindakan_id
               JOIN layanan l ON l.id = lt.layanan_id
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $where . '
              GROUP BY t.id, t.nama
              ORDER BY jumlah DESC, t.nama ASC'
        );
        $stmt->execute($params);
        $data = $stmt->fetchAll();

        $totalParams = [$awal, $akhir];
        $totalWhere = self::filterSql($filters, $totalParams);
        $totalLayanan = self::hitung(
            'SELECT COUNT(*) FROM layanan l WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?' . $totalWhere,
            $totalParams
        );
        $total = (int) array_sum(array_column($data, 'jumlah'));

        return self::lengkapiPemakaian($data, $total, $totalLayanan);
    }

    /**
     * @param list<array<string,mixed>> $data
     * @return array<string,mixed>
     */
    private static function lengkapiPemakaian(array $data, int $total, int $totalLayanan): array
    {
        $baris = [];

        foreach ($data as $satu) {
            $kunjungan = (int) $satu['kunjungan'];
            $baris[] = [
                'nama'      => (string) $satu['nama'],
                'jumlah'    => (int) $satu['jumlah'],
                'kunjungan' => $kunjungan,
                'persen'    => $totalLayanan > 0 ? $kunjungan / $totalLayanan * 100 : 0.0,
            ];
        }

        return [
            'baris' => array_slice($baris, 0, 6),
            'total' => $total,
            'jenis' => count($baris),
        ];
    }

    /**
     * Mutu pencatatan: hal yang membuat analisis tidak lengkap.
     *
     * @param array<string,mixed> $periode
     * @param array<string,mixed> $ringkas
     * @return array<string,mixed>
     */
    private static function mutu(array $periode, array $ringkas, array $filters = []): array
    {
        $awal  = (string) $periode['awal'];
        $akhir = (string) $periode['akhir'];
        $total = (int) $ringkas['total'];

        $voidParams = [$awal, $akhir];
        $voidWhere = self::filterSql($filters, $voidParams);
        $void = self::hitung(
            'SELECT COUNT(*) FROM layanan l WHERE l.void = 1 AND l.tanggal_layanan BETWEEN ? AND ?' . $voidWhere,
            $voidParams
        );

        $tanpaTindakanParams = [$awal, $akhir];
        $tanpaTindakanWhere = self::filterSql($filters, $tanpaTindakanParams);
        $tanpaTindakanObat = self::hitung(
            'SELECT COUNT(*)
               FROM layanan l
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?
                AND NOT EXISTS (SELECT 1 FROM layanan_obat lo WHERE lo.layanan_id = l.id)
                AND NOT EXISTS (SELECT 1 FROM layanan_tindakan lt WHERE lt.layanan_id = l.id)' . $tanpaTindakanWhere,
            $tanpaTindakanParams
        );

        $tanpaSiswaParams = [$awal, $akhir];
        $tanpaSiswaWhere = self::filterSql($filters, $tanpaSiswaParams);
        $tanpaSiswa = self::hitung(
            'SELECT COUNT(*)
               FROM layanan l
          LEFT JOIN siswa s ON s.id = l.siswa_id
              WHERE l.void = 0 AND l.tanggal_layanan BETWEEN ? AND ?
                AND (s.id IS NULL OR s.nama IS NULL OR s.nama = \'\')' . $tanpaSiswaWhere,
            $tanpaSiswaParams
        );

        $daftar = [
            [
                'kunci'  => 'tanpa_kategori',
                'label'  => 'Belum dikategorikan',
                'jumlah' => (int) $ringkas['tanpa_kategori'],
                'persen' => $total > 0 ? (int) $ringkas['tanpa_kategori'] / $total * 100 : 0.0,
                'nada'   => 'kamar',
                'saran'  => 'Lengkapi kategori saat mencatat agar tren keluhan bisa dipecah.',
            ],
            [
                'kunci'  => 'tanpa_suhu',
                'label'  => 'Suhu tidak diukur',
                'jumlah' => (int) $ringkas['tanpa_suhu'],
                'persen' => $total > 0 ? (int) $ringkas['tanpa_suhu'] / $total * 100 : 0.0,
                'nada'   => 'muted',
                'saran'  => 'Ukur suhu minimal pada keluhan demam atau lemas.',
            ],
            [
                'kunci'  => 'tanpa_tindakan_obat',
                'label'  => 'Tanpa tindakan & obat',
                'jumlah' => $tanpaTindakanObat,
                'persen' => $total > 0 ? $tanpaTindakanObat / $total * 100 : 0.0,
                'nada'   => 'muted',
                'saran'  => 'Pastikan kunjungan ringan memang cukup diobservasi.',
            ],
            [
                'kunci'  => 'void',
                'label'  => 'Dibatalkan (void)',
                'jumlah' => $void,
                'persen' => ($total + $void) > 0 ? $void / ($total + $void) * 100 : 0.0,
                'nada'   => 'rujuk',
                'saran'  => 'Tinjau alasan pembatalan bila angkanya terus naik.',
            ],
            [
                'kunci'  => 'tanpa_siswa',
                'label'  => 'Data siswa tidak lengkap',
                'jumlah' => $tanpaSiswa,
                'persen' => $total > 0 ? $tanpaSiswa / $total * 100 : 0.0,
                'nada'   => 'rujuk',
                'saran'  => 'Rekonsiliasi entri cepat di menu Verifikasi.',
            ],
        ];

        $perluPerhatian = array_values(array_filter(
            $daftar,
            static fn (array $satu): bool => $satu['jumlah'] > 0
        ));

        return [
            'baris'           => $daftar,
            'perlu_perhatian' => $perluPerhatian,
            'jumlah_masalah'  => count($perluPerhatian),
        ];
    }

    /**
     * Kesimpulan berbasis aturan: kesimpulan -> bukti -> implikasi.
     *
     * Tidak ada klaim arah/persentase bila periode masih berjalan, pembanding
     * belum tercakup penuh, atau salah satu periode terlalu kecil.
     *
     * @param array<string,mixed>      $periode
     * @param array<string,mixed>      $ringkas
     * @param array<string,mixed>|null $pembanding
     * @param array<string,mixed>      $kategori
     * @param array<string,mixed>      $profil
     * @param array<string,mixed>      $berulang
     * @return list<array<string,string>>
     */
    private static function insight(
        array $periode,
        array $ringkas,
        ?array $pembanding,
        array $kategori,
        array $profil,
        array $berulang
    ): array {
        $daftar   = [];
        $total    = (int) $ringkas['total'];
        $berjalan = (bool) ($periode['berjalan'] ?? false);
        $lengkap  = $pembanding !== null && ($pembanding['lengkap'] ?? false) === true;

        /*
         | Arah memakai rata-rata harian, bukan total, karena bulan dan semester
         | bisa berbeda panjang. Total tetap ditulis agar angkanya transparan.
         */
        $sebelumRata = $pembanding !== null ? (float) $pembanding['rata_harian'] : 0.0;

        // 1. Arah tren
        if (!$berjalan
            && $lengkap
            && $total >= self::AMBANG_SAMPEL
            && (int) $pembanding['total'] >= self::AMBANG_SAMPEL
            && $sebelumRata > 0) {
            $sekarangRata = (float) $ringkas['rata_harian'];
            $sebelum      = (int) $pembanding['total'];
            $selisih      = ($sekarangRata - $sebelumRata) / $sebelumRata * 100;
            $arah         = abs($selisih) < 5 ? 'stabil' : ($selisih > 0 ? 'naik' : 'turun');

            $judul = match ($arah) {
                'naik'  => 'Rata-rata kunjungan harian naik ' . number_format(abs($selisih), 0, ',', '') . '%',
                'turun' => 'Rata-rata kunjungan harian turun ' . number_format(abs($selisih), 0, ',', '') . '%',
                default => 'Rata-rata kunjungan harian relatif stabil',
            };

            $daftar[] = [
                'jenis'      => 'tren',
                'ikon'       => $arah === 'naik' ? 'arrow-up' : ($arah === 'turun' ? 'arrow-down' : 'minus'),
                'nada'       => $arah === 'naik' ? 'kamar' : ($arah === 'turun' ? 'uks' : 'muted'),
                'judul'      => $judul,
                'kesimpulan' => 'Periode ini ' . number_format($sekarangRata, 1, ',', '') . ' kunjungan/hari ('
                    . $total . ' total); pembanding ' . number_format($sebelumRata, 1, ',', '') . '/hari ('
                    . $sebelum . ' total).',
                'bukti'      => 'Selisih ' . ($selisih >= 0 ? '+' : '−') . number_format(abs($selisih), 1, ',', '') . '%. '
                    . 'Periode ini ' . (int) $ringkas['hari'] . ' hari, pembanding ' . (int) $pembanding['hari']
                    . ' hari; arah memakai rata-rata harian agar panjang periode tidak bias.',
                'implikasi'  => $arah === 'naik'
                    ? 'Periksa kategori penyumbang kenaikan sebelum menambah stok atau jadwal petugas.'
                    : ($arah === 'turun'
                        ? 'Pastikan penurunan berasal dari kondisi siswa, bukan pencatatan yang berkurang.'
                        : 'Tidak perlu perubahan besar; pertahankan kesiapan harian yang sekarang.'),
            ];
        } else {
            if ($berjalan) {
                $bukti = 'Periode ini masih berjalan sampai '
                    . format_tanggal_id((string) $periode['akhir'], 'short') . ' ('
                    . (int) $ringkas['hari'] . ' dari ' . self::selisihHari(
                        (string) $periode['awal'],
                        (string) $periode['akhir_alami']
                    ) . ' hari kalender). Arah dibandingkan setelah periode selesai.';
                $implikasi = 'Pilih periode yang sudah selesai untuk melihat arah, atau pakai angka berjalan sebagai pemantauan awal.';
            } elseif ($pembanding !== null && !$lengkap) {
                $bukti = 'Periode pembanding (' . (string) ($pembanding['label'] ?? 'sebelumnya')
                    . ') belum tercakup penuh oleh data (data dimulai '
                    . format_tanggal_id((string) ($pembanding['data_awal'] ?? ''), 'short') . ').';
                $implikasi = 'Pilih periode yang lebih dekat ke awal data, atau kumpulkan data lebih lama.';
            } elseif ($pembanding === null) {
                $bukti = 'Tidak ada periode pembanding untuk jenis periode ini.';
                $implikasi = 'Pilih jenis periode lain atau kumpulkan data lebih lama.';
            } else {
                $bukti = 'Sampel periode ini ' . $total . ' kunjungan; pembanding '
                    . (int) $pembanding['total'] . ' kunjungan. Arah ditahan bila salah satu periode di bawah '
                    . self::AMBANG_SAMPEL . ' kunjungan.';
                $implikasi = 'Gunakan periode yang lebih panjang atau kumpulkan data lebih lama sebelum mengambil keputusan.';
            }

            $daftar[] = [
                'jenis'      => 'tren',
                'ikon'       => 'minus',
                'nada'       => 'muted',
                'judul'      => 'Arah tren belum bisa disimpulkan',
                'kesimpulan' => 'Periode ini mencatat ' . $total . ' kunjungan'
                    . ($pembanding !== null ? '; pembanding ' . (int) $pembanding['total'] . ' kunjungan.' : '.'),
                'bukti'      => $bukti,
                'implikasi'  => $implikasi,
            ];
        }

        // 2. Kategori dominan / sebaran
        if ($kategori['baris'] !== [] && (int) $kategori['total'] >= self::AMBANG_SAMPEL) {
            $utama = $kategori['baris'][0];
            $persenUtama = (float) $utama['persen'];
            $menyebar = $persenUtama < 30.0;

            $daftar[] = [
                'jenis'      => 'kategori',
                'ikon'       => 'activity',
                'nada'       => $menyebar ? 'primary' : 'kamar',
                'judul'      => $menyebar
                    ? 'Keluhan tersebar di beberapa kategori'
                    : $utama['kategori'] . ' mendominasi kunjungan',
                'kesimpulan' => $utama['kategori'] . ' mencatat ' . (int) $utama['total']
                    . ' kunjungan (' . number_format($persenUtama, 1, ',', '') . '% dari yang terkategori).',
                'bukti'      => (int) $kategori['pareto80'] . ' kategori teratas mencakup '
                    . '80% kunjungan terkategori. ' . (int) $kategori['tanpa']
                    . ' kunjungan belum dikategorikan dan tidak ikut peringkat.',
                'implikasi'  => self::implikasiKategori((string) $utama['kategori']),
            ];
        }

        // 3. Pola hari
        if ($total >= self::AMBANG_SAMPEL && $profil['tertinggi'] !== null && $profil['rata'] > 0) {
            $tertinggi = $profil['tertinggi'];
            $selisih = ((float) $tertinggi['rata'] - (float) $profil['rata']) / (float) $profil['rata'] * 100;

            if ($selisih >= 8.0) {
                $daftar[] = [
                    'jenis'      => 'hari',
                    'ikon'       => 'calendar',
                    'nada'       => 'primary',
                    'judul'      => 'Kunjungan memuncak pada ' . $tertinggi['label'],
                    'kesimpulan' => $tertinggi['label'] . ' rata-rata ' . number_format((float) $tertinggi['rata'], 1, ',', '')
                        . ' kunjungan/hari, di atas rata-rata ' . number_format((float) $profil['rata'], 1, ',', '') . '/hari.',
                    'bukti'      => number_format($selisih, 0, ',', '') . '% lebih tinggi dari rata-rata seluruh hari. '
                        . 'Total ' . $total . ' kunjungan dalam ' . (int) $ringkas['hari'] . ' hari kalender.',
                    'implikasi'  => 'Atur kesiapan petugas dan stok pada ' . $tertinggi['label']
                        . '; hari lain tidak perlu perlakuan khusus.',
                ];
            } else {
                $daftar[] = [
                    'jenis'      => 'hari',
                    'ikon'       => 'calendar',
                    'nada'       => 'muted',
                    'judul'      => 'Pola kunjungan antarhari relatif merata',
                    'kesimpulan' => 'Selisih hari tersibuk dan rata-rata hanya '
                        . number_format(max(0, $selisih), 0, ',', '') . '%.',
                    'bukti'      => $tertinggi['label'] . ' ' . number_format((float) $tertinggi['rata'], 1, ',', '')
                        . '/hari vs rata-rata ' . number_format((float) $profil['rata'], 1, ',', '') . '/hari.',
                    'implikasi'  => 'Tidak perlu penambahan khusus per hari; jaga kesiapan harian yang merata.',
                ];
            }
        }

        // 4. Kunjungan berulang
        if ($total >= self::AMBANG_SAMPEL && (int) $berulang['unik'] >= 5) {
            $sering = (int) $berulang['sering'];
            $berulangJumlah = (int) $berulang['berulang'];

            $daftar[] = [
                'jenis'      => 'berulang',
                'ikon'       => 'users',
                'nada'       => $sering > 0 ? 'rujuk' : 'uks',
                'judul'      => $berulangJumlah . ' siswa datang lebih dari sekali',
                'kesimpulan' => $berulangJumlah . ' dari ' . (int) $berulang['unik'] . ' siswa ('
                    . number_format((float) $berulang['persen_berulang'], 0, ',', '') . '%) kembali ke UKS lebih dari sekali.',
                'bukti'      => ($sering > 0 ? $sering . ' di antaranya datang 5 kali atau lebih. ' : '')
                    . 'Kelompok berulang menyumbang ' . number_format((float) $berulang['persen_kunjungan'], 0, ',', '')
                    . '% kunjungan; rata-rata ' . number_format((float) $berulang['rata_per_siswa'], 1, ',', '')
                    . ' kunjungan/siswa, tertinggi ' . (int) $berulang['maks'] . ' kali.',
                'implikasi'  => 'Tindak lanjuti sebagai keluhan berulang, bukan hanya menambah stok; periksa apakah penyebabnya sama.',
            ];
        }

        return $daftar;
    }

    /**
     * Implikasi operasional menurut kategori teratas.
     */
    private static function implikasiKategori(string $kategori): string
    {
        return match ($kategori) {
            'Demam', 'Batuk / pilek' =>
                'Periksa stok Paracetamol, termometer, dan ruang istirahat; pantau apakah kenaikan berlanjut bulan depan.',
            'Nyeri perut / mual' =>
                'Periksa stok Antasida dan pola makan/minum siswa; catat bila kasus serupa berulang pada siswa yang sama.',
            'Luka / lecet / benturan' =>
                'Pastikan stok P3K, plester, dan antiseptik cukup; tinjau area kegiatan yang sering menimbulkan cedera.',
            'Terkilir / nyeri otot' =>
                'Siapkan kompres dingin dan area istirahat; tinjau pemanasan sebelum kegiatan fisik.',
            'Sesak napas', 'Lemas / pingsan' =>
                'Tinjau kesiapan jalur rujukan dan kontak orang tua; kelompok ini perlu perhatian lebih cepat.',
            default =>
                'Pantau apakah kategori ini konsisten muncul pada periode berikutnya sebelum menambah stok khusus.',
        };
    }

    /**
     * Apakah tabel pembukuan data demo masih berisi baris.
     *
     * Sengaja diperiksa tanpa mewajibkan kelas DemoSeed dimuat di bootstrap.
     */
    private static function adaDataDemo(): bool
    {
        $pdo = Database::pdo();
        $stmt = $pdo->query("SHOW TABLES LIKE '_seed_demo'");

        if ($stmt === false || $stmt->fetchColumn() === false) {
            return false;
        }

        return (int) $pdo->query('SELECT COUNT(*) FROM `_seed_demo`')->fetchColumn() > 0;
    }

    private static function selisihHari(string $awal, string $akhir): int
    {
        $selisih = (int) strtotime($akhir) - (int) strtotime($awal);

        return max(1, (int) floor($selisih / 86400) + 1);
    }

    /**
     * Satu nilai teks dari kueri.
     */
    private static function teks(string $sql): ?string
    {
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute();

        $nilai = $stmt->fetchColumn();

        return $nilai === false || $nilai === null ? null : (string) $nilai;
    }

    /**
     * Satu nilai bilangan bulat dari kueri.
     *
     * @param list<mixed> $params
     */
    private static function hitung(string $sql, array $params = []): int
    {
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }
}
