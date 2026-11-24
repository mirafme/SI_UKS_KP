<?php
declare(strict_types=1);

/**
 * Pembuatan berkas unduhan untuk modul Laporan.
 *
 * Ada dua bentuk keluaran dengan aturan yang sengaja berbeda:
 *
 *   * Excel (HTML -> .xls) - satu baris per kunjungan, obat dan tindakan
 *     dipecah ke beberapa kolom. Berkasnya dibuat sebagai TABEL MURNI: baris
 *     kepala lalu baris isi, tanpa judul atau baris gabungan di atasnya.
 *     Dengan begitu berkasnya bisa langsung dijadikan Pivot Table / Filter
 *     di Excel, seperti lembar kerja analisis biasa.
 *   * CSV analitik - empat berkas data terpisah plus satu kamus data
 *     (`kamus-data.txt`), satu tabel per berkas. Diolah mesin, jadi tidak ada
 *     baris terduplikasi, tidak ada sel berisi lebih dari satu nilai, dan
 *     nilai kosong dibiarkan kosong. Berkas rekap tidak ikut dimasukkan
 *     karena bisa dihitung ulang dari berkas rinci - dan berkas analitik
 *     sebaiknya tidak menyimpan data yang sama dua kali.
 *
 * CSV memakai format RFC 4180 dengan UTF-8 tanpa BOM supaya mudah diolah
 * sebagai data analitik.
 */
final class Ekspor
{
    private const TIPE_EXCEL = 'application/vnd.ms-excel';
    private const TIPE_ZIP   = 'application/zip';

    /**
     * Excel satu periode: tabel murni, satu baris per kunjungan.
     *
     * Kolom Tanggal ditulis sebagai tanggal (bukan teks) dengan format
     * "Short Date" - sama seperti kolom tanggal pada lembar kerja Excel pada
     * umumnya, sehingga bisa diurutkan, disaring, dan dipakai di Pivot Table.
     * Nilainya ditulis dalam bentuk dd/mm/yyyy supaya dikenali oleh Excel
     * berpengaturan wilayah Indonesia; kalau pun tidak dikenali, tampilannya
     * tetap sama ketika dibaca manusia.
     */
    public static function excelPeriode(array $data, array $periode): string
    {
        $kolomObat     = (int) $data['kolom_obat'];
        $kolomTindakan = (int) $data['kolom_tindakan'];

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" '
            . 'xmlns:x="urn:schemas-microsoft-com:office:excel" '
            . 'xmlns="http://www.w3.org/TR/REC-html40"><head>'
            . '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            . '<title>' . e(self::judul($periode)) . '</title>'
            . '<style>'
            . 'table{border-collapse:collapse;}'
            . 'td,th{border:1px solid #C7CFC6;padding:4px 6px;'
            . 'font-family:Arial,Helvetica,sans-serif;font-size:11pt;vertical-align:top;}'
            . 'th{background:#EDF2EA;font-weight:bold;text-align:left;}'
            . '.angka{text-align:right;font-family:Consolas,monospace;}'
            . '</style></head><body>';

        $html .= '<table>';

        // Baris kepala - langsung baris pertama, tanpa apa pun di atasnya.
        $html .= '<tr>';
        $html .= '<th>Tanggal</th>';
        $html .= '<th>Nama</th>';
        $html .= '<th>Kelas</th>';
        $html .= '<th class="angka">Suhu</th>';
        $html .= '<th>Keluhan</th>';
        $html .= '<th>Kategori</th>';

        for ($i = 1; $i <= $kolomObat; $i++) {
            $html .= '<th>Obat ' . $i . '</th>';
        }

        for ($i = 1; $i <= $kolomTindakan; $i++) {
            $html .= '<th>Tindakan ' . $i . '</th>';
        }

        $html .= '<th>Status</th>';
        $html .= '<th>Keterangan</th>';
        $html .= '</tr>';

        // Isi.
        foreach ($data['layanan'] as $baris) {
            $html .= '<tr>';
            $html .= '<td style="mso-number-format:&quot;Short Date&quot;">'
                . e(self::tanggalExcel((string) $baris['tanggal_layanan']))
                . '</td>';
            $html .= '<td>' . e((string) $baris['nama']) . '</td>';
            $html .= '<td>' . e((string) $baris['kelas']) . '</td>';
            $html .= '<td class="angka" style="' . e(suhu_gaya_excel($baris['suhu'])) . '">'
                . e(format_suhu($baris['suhu'], '')) . '</td>';
            $html .= '<td>' . e(self::isi((string) ($baris['keluhan'] ?? ''))) . '</td>';
            $html .= '<td>' . e((string) ($baris['kategori'] ?? '') !== '' ? (string) $baris['kategori'] : '-') . '</td>';

            for ($i = 0; $i < $kolomObat; $i++) {
                $html .= '<td>' . e($baris['obat'][$i] ?? '-') . '</td>';
            }

            for ($i = 0; $i < $kolomTindakan; $i++) {
                $html .= '<td>' . e($baris['tindakan'][$i] ?? '-') . '</td>';
            }

            $html .= '<td>' . e(status_label((string) $baris['status'])) . '</td>';
            $html .= '<td>' . e(self::isi((string) ($baris['keterangan_tindak_lanjut'] ?? ''))) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</table></body></html>';

        return $html;
    }

    /**
     * Tiga berkas CSV analitik satu periode, dikemas jadi satu .zip.
     */
    public static function zipAnalitik(array $data, array $periode): string
    {
        $akhir = (string) $periode['label_berkas'];

        $isi = [
            'layanan-' . $akhir . '.csv'           => self::csvLayanan($data),
            'layanan-obat-' . $akhir . '.csv'      => self::csvObat($data),
            'layanan-tindakan-' . $akhir . '.csv'  => self::csvTindakan($data),
            'pembatalan-' . $akhir . '.csv'        => self::csvPembatalan($data),
            'kamus-data.txt'                       => self::kamus($periode),
        ];

        $sementara = tempnam(sys_get_temp_dir(), 'uks-csv-');

        if ($sementara === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk .zip.');
        }

        $zip = new ZipArchive();
        $buka = $zip->open($sementara, ZipArchive::OVERWRITE);

        if ($buka !== true) {
            @unlink($sementara);
            throw new RuntimeException('Gagal membuka arsip .zip.');
        }

        foreach ($isi as $nama => $teks) {
            $zip->addFromString($nama, $teks);
        }

        $zip->close();

        $biner = (string) file_get_contents($sementara);
        @unlink($sementara);

        return $biner;
    }

    /**
     * Ekspor dimensional untuk Excel Data Model, BigQuery, Pandas, dan BI.
     *
     * Fact kunjungan memuat layanan sah maupun void. Fact obat/tindakan hanya
     * memuat relasi dari layanan sah, mengikuti definisi metrik dashboard.
     */
    public static function zipStarSchema(array $data, array $periode): string
    {
        $layanan = $data['layanan'];
        $pembatalan = $data['pembatalan'];
        $siswa = [];
        $kategori = [0 => 'Belum dikategorikan'];

        foreach (array_merge($layanan, $pembatalan) as $baris) {
            $siswaId = (int) $baris['siswa_id'];
            $siswa[$siswaId] = [
                'siswa_id' => $siswaId,
                'nama' => (string) $baris['nama'],
                'terverifikasi' => (int) $baris['terverifikasi'],
            ];

            $kategoriId = $baris['kategori_keluhan_id'] !== null
                ? (int) $baris['kategori_keluhan_id']
                : 0;
            $namaKategori = trim((string) ($baris['kategori'] ?? ''));
            if ($kategoriId !== 0 && $namaKategori !== '') {
                $kategori[$kategoriId] = $namaKategori;
            }

        }

        $status = [
            'di_uks' => 'Di UKS',
            'di_kamar' => 'Di kamar',
            'dirujuk' => 'Dirujuk',
        ];
        $barisKunjungan = [];

        foreach ($layanan as $baris) {
            $barisKunjungan[] = self::barisFactKunjungan($baris, false);
        }
        foreach ($pembatalan as $baris) {
            $barisKunjungan[] = self::barisFactKunjungan($baris, true);
        }

        usort(
            $barisKunjungan,
            static fn (array $a, array $b): int => [$a[1], $a[0]] <=> [$b[1], $b[0]]
        );

        $obat = [];
        $barisObat = [];
        foreach ($data['obat'] as $baris) {
            $obatId = (int) $baris['obat_id'];
            $obat[$obatId] = (string) $baris['nama'];
            $barisObat[] = [
                (int) $baris['layanan_id'],
                (string) $baris['tanggal_layanan'],
                (int) $baris['siswa_id'],
                $obatId,
                1,
            ];
        }

        $tindakan = [];
        $barisTindakan = [];
        foreach ($data['tindakan'] as $baris) {
            $tindakanId = (int) $baris['tindakan_id'];
            $tindakan[$tindakanId] = (string) $baris['nama'];
            $barisTindakan[] = [
                (int) $baris['layanan_id'],
                (string) $baris['tanggal_layanan'],
                (int) $baris['siswa_id'],
                $tindakanId,
                1,
            ];
        }

        ksort($siswa);
        ksort($kategori);
        ksort($obat);
        ksort($tindakan);

        $akhir = (string) $periode['label_berkas'];
        $isi = [
            "FACT_KUNJUNGAN-{$akhir}.csv" => self::csv(
                ['id_layanan', 'tanggal_layanan', 'siswa_id', 'kategori_keluhan_id', 'status_code', 'kelas_saat_itu', 'kelas_analisis', 'kelas_sumber', 'suhu_c', 'is_void', 'jumlah_layanan', 'jumlah_kunjungan_sah', 'void_pada'],
                $barisKunjungan,
            ),
            "FACT_PEMBERIAN_OBAT-{$akhir}.csv" => self::csv(
                ['id_layanan', 'tanggal_layanan', 'siswa_id', 'obat_id', 'jumlah_relasi'],
                $barisObat,
            ),
            "FACT_TINDAKAN-{$akhir}.csv" => self::csv(
                ['id_layanan', 'tanggal_layanan', 'siswa_id', 'tindakan_id', 'jumlah_relasi'],
                $barisTindakan,
            ),
            "DIM_WAKTU-{$akhir}.csv" => self::csv(
                ['tanggal', 'tahun', 'kuartal', 'bulan', 'nama_bulan', 'tanggal_ke', 'hari_dalam_minggu', 'nama_hari', 'minggu_iso', 'is_akhir_pekan', 'semester', 'tahun_ajaran'],
                self::barisDimWaktu((string) $periode['awal'], (string) $periode['akhir']),
            ),
            "DIM_SISWA-{$akhir}.csv" => self::csv(
                ['siswa_id', 'nama', 'terverifikasi'],
                array_map(
                    static fn (array $row): array => [$row['siswa_id'], $row['nama'], $row['terverifikasi']],
                    array_values($siswa),
                ),
            ),
            "DIM_KATEGORI_KELUHAN-{$akhir}.csv" => self::csv(
                ['kategori_keluhan_id', 'nama_kategori'],
                array_map(
                    static fn (int|string $id, string $nama): array => [$id, $nama],
                    array_keys($kategori),
                    array_values($kategori),
                ),
            ),
            "DIM_STATUS-{$akhir}.csv" => self::csv(
                ['status_code', 'nama_status'],
                array_map(
                    static fn (string $code, string $name): array => [$code, $name],
                    array_keys($status),
                    array_values($status),
                ),
            ),
            "DIM_OBAT-{$akhir}.csv" => self::csv(
                ['obat_id', 'nama_obat'],
                array_map(
                    static fn (int|string $id, string $nama): array => [$id, $nama],
                    array_keys($obat),
                    array_values($obat),
                ),
            ),
            "DIM_TINDAKAN-{$akhir}.csv" => self::csv(
                ['tindakan_id', 'nama_tindakan'],
                array_map(
                    static fn (int|string $id, string $nama): array => [$id, $nama],
                    array_keys($tindakan),
                    array_values($tindakan),
                ),
            ),
            'KAMUS_DATA.txt' => self::kamusStarSchema((string) $periode['label']),
        ];

        return self::buatZip($isi);
    }

    /**
     * @param array<string,mixed> $baris
     * @return list<mixed>
     */
    private static function barisFactKunjungan(array $baris, bool $void): array
    {
        $status = trim((string) ($baris['status'] ?? ''));
        if ($status === '') {
            $status = 'di_uks';
        }
        $kelasSaatItu = trim((string) ($baris['kelas_saat_itu'] ?? ''));
        $kelasAnalisis = trim((string) ($baris['kelas'] ?? ''));
        $kelasSumber = $kelasSaatItu !== ''
            ? 'historis'
            : ($kelasAnalisis !== '' ? 'fallback_kelas_terkini' : 'tidak_tersedia');

        return [
            (int) $baris['id'],
            (string) $baris['tanggal_layanan'],
            (int) $baris['siswa_id'],
            $baris['kategori_keluhan_id'] !== null ? (int) $baris['kategori_keluhan_id'] : 0,
            $status,
            $kelasSaatItu,
            $kelasAnalisis,
            $kelasSumber,
            $baris['suhu'] !== null ? (string) $baris['suhu'] : '',
            $void ? 1 : 0,
            1,
            $void ? 0 : 1,
            $void ? (string) ($baris['void_pada'] ?? '') : '',
        ];
    }

    /**
     * @return list<list<int|string>>
     */
    private static function barisDimWaktu(string $awal, string $akhir): array
    {
        $namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $namaHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $mulai = new DateTimeImmutable($awal);
        $batas = new DateTimeImmutable($akhir);
        $rows = [];

        for ($tanggal = $mulai; $tanggal <= $batas; $tanggal = $tanggal->modify('+1 day')) {
            $bulan = (int) $tanggal->format('n');
            $tahun = (int) $tanggal->format('Y');
            $semester = $bulan >= 7 ? 'ganjil' : 'genap';
            $tahunAjaran = $bulan >= 7
                ? $tahun . '/' . ($tahun + 1)
                : ($tahun - 1) . '/' . $tahun;

            $rows[] = [
                $tanggal->format('Y-m-d'),
                $tahun,
                (int) ceil($bulan / 3),
                $bulan,
                $namaBulan[$bulan - 1],
                (int) $tanggal->format('j'),
                (int) $tanggal->format('N'),
                $namaHari[(int) $tanggal->format('N') - 1],
                (int) $tanggal->format('W'),
                (int) $tanggal->format('N') >= 6 ? 1 : 0,
                $semester,
                $tahunAjaran,
            ];
        }

        return $rows;
    }

    private static function kamusStarSchema(string $periode): string
    {
        return implode("\n", [
            'STAR SCHEMA EXPORT - ' . $periode,
            '',
            'Semua CSV memakai UTF-8 tanpa BOM, koma sebagai pemisah, titik desimal,',
            'newline LF, tanggal ISO YYYY-MM-DD, dan nilai NULL sebagai sel kosong.',
            'File ini adalah snapshot periode; ID sumber dipakai sebagai key alami.',
            '',
            'FACT_KUNJUNGAN: satu baris per layanan, termasuk yang dibatalkan.',
            '  PK: id_layanan. FK: tanggal_layanan, siswa_id, kategori_keluhan_id, status_code.',
            '  kategori_keluhan_id=0 berarti Belum dikategorikan.',
            '  jumlah_layanan selalu 1; jumlah_kunjungan_sah=1 hanya jika is_void=0.',
            '  kelas_saat_itu adalah snapshot sumber; kelas_analisis memakai fallback kelas siswa',
            '  saat snapshot historis tidak tersedia, agar mengikuti dashboard saat ini.',
            '  kelas_sumber menandai apakah nilai berasal dari historis, fallback, atau kosong.',
            '  nama siswa ada di DIM_SISWA untuk mendukung metrik siswa berulang; NISN dan',
            '  teks keluhan bebas tidak diekspor.',
            '',
            'FACT_PEMBERIAN_OBAT: satu baris per pasangan layanan_id + obat_id.',
            'FACT_TINDAKAN: satu baris per pasangan layanan_id + tindakan_id.',
            '  id_layanan hanya untuk penelusuran; jangan join antar-fact untuk menghitung',
            '  kunjungan. Agregasikan tiap fact pada grain sendiri. jumlah_relasi=1.',
            '  Dosis tidak diekspor karena dashboard hanya menganalisis frekuensi relasi.',
            '',
            'DIM_WAKTU: satu baris per tanggal; minggu_iso mengikuti ISO-8601.',
            '  is_akhir_pekan hanya menandai Sabtu/Minggu kalender, bukan hari libur operasional.',
            'DIM_SISWA: satu baris per siswa yang muncul pada fact periode ini.',
            'DIM_KATEGORI_KELUHAN: kategori yang muncul ditambah anggota 0 (belum dikategorikan).',
            'DIM_STATUS: kode status aktual; nilai status kosong dinormalisasi ke di_uks.',
            'DIM_OBAT dan DIM_TINDAKAN: master yang muncul pada fact periode ini.',
            'Tidak ada DIM_KELAS: kelas historis disimpan pada fact dan belum ada master kelas.',
            '',
            'Kunjungan sah = SUM(FACT_KUNJUNGAN.jumlah_kunjungan_sah).',
            'Obat/tindakan = SUM(FACT_PEMBERIAN_OBAT/FACT_TINDAKAN.jumlah_relasi).',
            '  Jumlah ini menghitung relasi yang dicatat, bukan dosis atau pemberian fisik.',
            'Baris obat/tindakan untuk layanan void tidak disertakan.',
            '',
            'CSV lama tetap tersedia pada unduhan "CSV analitik" dan tetap memuat',
            'detail pembatalan. Berkas dimensional ini tidak memuat alasan void atau NISN.',
            '',
            'Snapshot ini belum memuat data Fase 2: hasil_akhir/selesai_pada/ditutup_oleh,',
            'gejala (layanan_gejala), dan peristiwa kasus (layanan_peristiwa). Data itu',
            'ada di basis data operasional; penambahannya ke ekspor masuk fase berikutnya.',
        ]);
    }

    /**
     * @param array<string,string> $files
     */
    private static function buatZip(array $files): string
    {
        $sementara = tempnam(sys_get_temp_dir(), 'uks-star-');
        if ($sementara === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk .zip.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($sementara, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuka arsip .zip.');
            }

            foreach ($files as $nama => $isi) {
                if (!$zip->addFromString($nama, $isi)) {
                    $zip->close();
                    throw new RuntimeException("Gagal menambahkan {$nama} ke arsip .zip.");
                }
            }

            if (!$zip->close()) {
                throw new RuntimeException('Gagal menyelesaikan arsip .zip.');
            }

            $biner = file_get_contents($sementara);
            if ($biner === false) {
                throw new RuntimeException('Gagal membaca arsip .zip sementara.');
            }

            return $biner;
        } finally {
            if (is_file($sementara)) {
                unlink($sementara);
            }
        }
    }

    /**
     * CSV pembatalan: satu baris per layanan yang dibatalkan (void).
     *
     * Sengaja berkas terpisah, bukan kolom tambahan di berkas layanan, supaya
     * berkas utama tetap bersih dan tidak ada satu pun baris ganda.
     */
    public static function csvPembatalan(array $data): string
    {
        $kolom = ['id_layanan', 'tanggal_layanan', 'siswa_id', 'nama', 'kelas', 'alasan_void', 'void_pada', 'void_oleh'];
        $baris = [];

        foreach ($data['pembatalan'] as $p) {
            $baris[] = [
                self::formatIdLayanan($p['id']),
                $p['tanggal_layanan'],
                self::formatSiswaId($p['siswa_id']),
                (string) $p['nama'],
                (string) $p['kelas'],
                (string) ($p['alasan_void'] ?? ''),
                (string) ($p['void_pada'] ?? ''),
                (string) ($p['void_oleh'] ?? ''),
            ];
        }

        return self::csv($kolom, $baris);
    }

    /**
     * Kamus data: penjelasan isi setiap berkas dan arti setiap kode.
     *
     * Ikut dimasukkan ke dalam .zip supaya penerima berkas tidak perlu
     * menebak arti kolom, kode status, atau satuan suhu. Berkas analitik yang
     * baik selalu menyertakan keterangannya sendiri.
     */
    public static function kamus(array $periode): string
    {
        return implode("\n", [
            'KAMUS DATA - ' . (string) $periode['label'],
            'Sistem Informasi UKS - ' . (string) config('school_name'),
            '',
            'Semua angka berasal dari satu sumber yang sama: kunjungan yang',
            'dibatalkan (void) tidak ikut disertakan, jadi jumlah barisnya',
            'sama dengan yang tampil di aplikasi.',
            '',
            '1) layanan-<periode>.csv - satu baris per kunjungan.',
            '   id_layanan       : nomor unik kunjungan.',
            '   siswa_id         : nomor unik siswa (kunci untuk menggabungkan',
            '                      dengan data siswa lain).',
            '   tanggal_layanan  : tanggal layanan terjadi (YYYY-MM-DD).',
            '   nisn             : kosong bila siswa belum terverifikasi.',
            '   nama, kelas      : identitas siswa saat layanan dicatat.',
            '   suhu             : suhu tubuh dalam Celsius, kosong bila tidak diukur.',
            '   keluhan          : keluhan apa adanya (teks bebas).',
            '   kategori_keluhan : kelompok keluhan utama, kosong bila tidak diisi.',
            '   status           : KODE status (lihat daftar kode di bawah).',
            '',
            '2) layanan-obat-<periode>.csv - satu baris per pemberian obat.',
            '   id_layanan, tanggal_layanan, obat, dosis.',
            '',
            '3) layanan-tindakan-<periode>.csv - satu baris per tindakan.',
            '   id_layanan, tanggal_layanan, tindakan.',
            '',
            '4) pembatalan-<periode>.csv - satu baris per layanan yang DIBATALKAN.',
            '   Berkas lain hanya memuat layanan yang sah, jadi berkas inilah',
            '   satu-satunya jejak catatan yang dibatalkan.',
            '   id_layanan, tanggal_layanan, siswa_id, nama, kelas,',
            '   alasan_void, void_pada (waktu dibatalkan), void_oleh.',
            '',
            '5) kamus-data.txt - berkas ini.',
            '',
            'DAFTAR KODE status:',
            '   di_uks   = Di UKS',
            '   di_kamar = Di kamar',
            '   dirujuk  = Dirujuk',
            '',
            'CATATAN PENGOLAHAN:',
            '   * CSV memakai koma sebagai pemisah kolom dan titik sebagai pemisah desimal, mis. 39.0.',
            '   * CSV memakai UTF-8 tanpa BOM dan newline LF.',
            '   * Tanggal memakai format ISO YYYY-MM-DD.',
            '   * Satu kunjungan bisa punya banyak baris obat/tindakan -',
            '     gabungkan kembali lewat id_layanan.',
            '   * Kolom kelas memuat tingkat + rombel sekaligus, mis. "7A".',
            '   * Kolom kelas adalah kelas SISWA SAAT LAYANAN TERJADI, bukan kelas',
            '     terkini. Jadi rekap "kunjungan per kelas" untuk tahun-tahun lalu',
            '     tetap benar walau siswa sudah naik kelas.',
            '   * Arsip ini belum memuat gejala maupun hasil penutupan kasus; keduanya',
            '     ada di basis data operasional dan akan masuk ekspor pada fase berikutnya.',
        ]);
    }

    /**
     * CSV layanan: satu baris per kunjungan. Tanpa kolom obat/tindakan -
     * hubungan itu ada di berkasnya sendiri.
     *
     * `siswa_id` disertakan supaya kunjungan seorang siswa tetap bisa
     * ditautkan walau NISN-nya masih kosong (siswa belum terverifikasi).
     * `status` ditulis sebagai KODE mesin (di_uks/di_kamar/dirujuk), bukan
     * label tampilan, agar aman dijadikan kunci pengelompokan: label manusia
     * bisa berubah, kode tidak.
     */
    public static function csvLayanan(array $data): string
    {
        $kolom = ['id_layanan', 'siswa_id', 'tanggal_layanan', 'nisn', 'nama', 'kelas', 'suhu', 'keluhan', 'kategori_keluhan', 'status'];
        $baris = [];

        foreach ($data['layanan'] as $l) {
            $baris[] = [
                self::formatIdLayanan($l['id']),
                self::formatSiswaId($l['siswa_id']),
                $l['tanggal_layanan'],
                (string) ($l['nisn'] ?? ''),
                (string) $l['nama'],
                (string) $l['kelas'],
                str_replace(',', '.', format_suhu($l['suhu'], '')),
                (string) ($l['keluhan'] ?? ''),
                (string) ($l['kategori'] ?? ''),
                (string) $l['status'],
            ];
        }

        return self::csv($kolom, $baris);
    }

    /**
     * CSV obat: satu baris per pemberian obat.
     */
    public static function csvObat(array $data): string
    {
        $kolom = ['id_layanan', 'tanggal_layanan', 'obat', 'dosis'];
        $baris = [];

        foreach ($data['obat'] as $o) {
            $baris[] = [
                self::formatIdLayanan($o['layanan_id']),
                self::tanggalLayanan($o['tanggal_layanan'] ?? null, $o['layanan_id']),
                (string) $o['nama'],
                (string) ($o['dosis'] ?? ''),
            ];
        }

        return self::csv($kolom, $baris);
    }

    /**
     * CSV tindakan: satu baris per tindakan.
     */
    public static function csvTindakan(array $data): string
    {
        $kolom = ['id_layanan', 'tanggal_layanan', 'tindakan'];
        $baris = [];

        foreach ($data['tindakan'] as $t) {
            $baris[] = [
                self::formatIdLayanan($t['layanan_id']),
                self::tanggalLayanan($t['tanggal_layanan'] ?? null, $t['layanan_id']),
                (string) $t['nama'],
            ];
        }

        return self::csv($kolom, $baris);
    }

    /**
     * Mengirim berkas ke peramban sebagai unduhan.
     */
    public static function kirim(string $namaBerkas, string $isi, string $tipe): never
    {
        header('Content-Type: ' . $tipe);
        header('Content-Disposition: attachment; filename="' . $namaBerkas . '"');
        header('Content-Length: ' . strlen($isi));
        header('Cache-Control: no-store');

        echo $isi;
        exit;
    }

    public static function tipeExcel(): string
    {
        return self::TIPE_EXCEL;
    }

    public static function tipeZip(): string
    {
        return self::TIPE_ZIP;
    }

    /** Judul lengkap laporan, dipakai di judul dokumen Excel. */
    public static function judul(array $periode): string
    {
        return 'Laporan Layanan UKS - ' . (string) config('school_name') . ' - ' . (string) $periode['label'];
    }

    /**
     * Tanggal (Y-m-d) menjadi bentuk dd/mm/yyyy untuk sel Excel.
     *
     * Bentuk inilah yang dikenali Excel berpengaturan wilayah Indonesia
     * sebagai tanggal, bukan sebagai teks.
     */
    private static function tanggalExcel(string $tanggal): string
    {
        $waktu = strtotime($tanggal);

        return $waktu === false ? $tanggal : date('d/m/Y', $waktu);
    }

    /**
     * Menyusun satu berkas CSV UTF-8 tanpa BOM dengan newline LF.
     *
     * @param list<string>       $kolom
     * @param list<list<mixed>>  $baris
     */
    private static function csv(array $kolom, array $baris): string
    {
        $aliran = fopen('php://temp', 'r+');

        if ($aliran === false) {
            throw new RuntimeException('Gagal membuat aliran sementara untuk CSV.');
        }

        try {
            if (fputcsv($aliran, $kolom, ',', '"', '', "\n") === false) {
                throw new RuntimeException('Gagal menulis kepala CSV.');
            }

            foreach ($baris as $isiBaris) {
                if (fputcsv($aliran, $isiBaris, ',', '"', '', "\n") === false) {
                    throw new RuntimeException('Gagal menulis baris CSV.');
                }
            }

            rewind($aliran);
            $teks = stream_get_contents($aliran);

            if ($teks === false) {
                throw new RuntimeException('Gagal membaca hasil CSV sementara.');
            }

            return $teks;
        } finally {
            fclose($aliran);
        }
    }

    private static function formatIdLayanan(mixed $id): string
    {
        return 'L' . str_pad((string) (int) $id, 4, '0', STR_PAD_LEFT);
    }

    private static function formatSiswaId(mixed $id): string
    {
        return 'S' . str_pad((string) (int) $id, 3, '0', STR_PAD_LEFT);
    }

    private static function tanggalLayanan(mixed $tanggal, mixed $idLayanan): string
    {
        if (!is_string($tanggal)
            || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $tanggal) !== 1
            || !checkdate((int) substr($tanggal, 5, 2), (int) substr($tanggal, 8, 2), (int) substr($tanggal, 0, 4))) {
            throw new RuntimeException(
                'Tanggal layanan kosong atau tidak valid pada relasi layanan ID ' . (string) $idLayanan . '.'
            );
        }

        return $tanggal;
    }

    /** Teks kosong ditulis '-' khusus untuk lembar Excel. */
    private static function isi(string $teks): string
    {
        return trim($teks) === '' ? '-' : $teks;
    }
}
