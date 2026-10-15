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
 * CSV memakai pemisah titik koma, desimal koma, dan BOM UTF-8 supaya
 * langsung rapi saat dibuka dengan Excel berpengaturan wilayah Indonesia.
 */
final class Ekspor
{
    private const PEMISAH    = ';';
    private const BARIS_BARU = "\r\n";
    private const BOM        = "\xEF\xBB\xBF";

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
                $p['id'],
                $p['tanggal_layanan'],
                (int) $p['siswa_id'],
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
            '   id_layanan, obat, dosis.',
            '',
            '3) layanan-tindakan-<periode>.csv - satu baris per tindakan.',
            '   id_layanan, tindakan.',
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
            '   * Pemisah kolom titik koma (;). Desimal memakai koma, mis. 39,0.',
            '   * Tanggal memakai format ISO YYYY-MM-DD.',
            '   * Satu kunjungan bisa punya banyak baris obat/tindakan -',
            '     gabungkan kembali lewat id_layanan.',
            '   * Kolom kelas memuat tingkat + rombel sekaligus, mis. "7A".',
            '   * Kolom kelas adalah kelas SISWA SAAT LAYANAN TERJADI, bukan kelas',
            '     terkini. Jadi rekap "kunjungan per kelas" untuk tahun-tahun lalu',
            '     tetap benar walau siswa sudah naik kelas.',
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
                $l['id'],
                (int) $l['siswa_id'],
                $l['tanggal_layanan'],
                (string) ($l['nisn'] ?? ''),
                (string) $l['nama'],
                (string) $l['kelas'],
                format_suhu($l['suhu'], ''),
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
        $kolom = ['id_layanan', 'obat', 'dosis'];
        $baris = [];

        foreach ($data['obat'] as $o) {
            $baris[] = [
                $o['layanan_id'],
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
        $kolom = ['id_layanan', 'tindakan'];
        $baris = [];

        foreach ($data['tindakan'] as $t) {
            $baris[] = [
                $t['layanan_id'],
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
     * Menyusun satu berkas CSV lengkap (BOM + kepala + isi).
     *
     * @param list<string>       $kolom
     * @param list<list<mixed>>  $baris
     */
    private static function csv(array $kolom, array $baris): string
    {
        $teks = self::BOM . self::csvBaris($kolom);

        foreach ($baris as $isiBaris) {
            $teks .= self::csvBaris($isiBaris);
        }

        return $teks;
    }

    /**
     * @param list<mixed> $kolom
     */
    private static function csvBaris(array $kolom): string
    {
        $sel = [];

        foreach ($kolom as $nilai) {
            $teks = (string) $nilai;

            // Bungkus dengan tanda kutip hanya kalau perlu, supaya berkasnya
            // tetap enak dibaca.
            if (preg_match('/[";\r\n]/', $teks) === 1) {
                $teks = '"' . str_replace('"', '""', $teks) . '"';
            }

            $sel[] = $teks;
        }

        return implode(self::PEMISAH, $sel) . self::BARIS_BARU;
    }

    /** Teks kosong ditulis '-' khusus untuk lembar Excel. */
    private static function isi(string $teks): string
    {
        return trim($teks) === '' ? '-' : $teks;
    }
}
