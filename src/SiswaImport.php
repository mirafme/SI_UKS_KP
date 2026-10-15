<?php
declare(strict_types=1);

/**
 * Mengubah baris mentah dari .xlsx menjadi data siswa, lalu menyimpannya.
 *
 * Dipakai oleh skrip CLI (tools/import-siswa.php) dan nanti oleh halaman
 * unggah khusus Kepala UKS. Karena itu logikanya dipisah dari CLI.
 */
final class SiswaImport
{
    /**
     * Nama kolom yang dikenali (huruf besar semua, dibandingkan setelah dirapikan).
     */
    private const KOLOM_NISN = ['NISN', 'NIS'];
    private const KOLOM_NAMA = ['NAMA SANTRI', 'NAMA SISWA', 'NAMA'];
    private const KOLOM_KELAS = ['KELAS', 'ROMBEL'];

    /**
     * Menyaring baris menjadi data siswa yang sah.
     *
     * @param array<string, list<array<string, string>>> $sheets
     * @return array{
     *     records: list<array{nisn:string,nama:string,kelas:string}>,
     *     dilewati: list<array{alasan:string,sheet:string,nisn:string,nama:string}>
     * }
     */
    public static function extract(array $sheets): array
    {
        $records  = [];
        $dilewati = [];
        $terlihat = [];

        foreach ($sheets as $sheetName => $rows) {
            $header = self::findHeader($rows);

            if ($header === null) {
                $dilewati[] = [
                    'alasan' => 'baris header (NISN) tidak ditemukan',
                    'sheet'  => $sheetName,
                    'nisn'   => '',
                    'nama'   => '',
                ];
                continue;
            }

            [$headerIndex, $columns] = $header;

            for ($i = $headerIndex + 1, $count = count($rows); $i < $count; $i++) {
                $row  = $rows[$i];
                $nisn = self::nisn($row[$columns['nisn']] ?? '');
                $nama = self::rapikan($row[$columns['nama']] ?? '');
                $kelas = self::kelas($row[$columns['kelas']] ?? '', (string) $sheetName);

                if ($nisn === '' && $nama === '') {
                    continue; // baris kosong
                }

                if ($nisn === '') {
                    $dilewati[] = ['alasan' => 'NISN kosong', 'sheet' => (string) $sheetName, 'nisn' => '', 'nama' => $nama];
                    continue;
                }

                if (strlen($nisn) < 4) {
                    $dilewati[] = ['alasan' => 'NISN tidak wajar', 'sheet' => (string) $sheetName, 'nisn' => $nisn, 'nama' => $nama];
                    continue;
                }

                if ($nama === '') {
                    $dilewati[] = ['alasan' => 'nama kosong', 'sheet' => (string) $sheetName, 'nisn' => $nisn, 'nama' => ''];
                    continue;
                }

                if (isset($terlihat[$nisn])) {
                    $dilewati[] = ['alasan' => 'NISN ganda di berkas', 'sheet' => (string) $sheetName, 'nisn' => $nisn, 'nama' => $nama];
                    continue;
                }

                $terlihat[$nisn] = true;
                $records[] = ['nisn' => $nisn, 'nama' => $nama, 'kelas' => $kelas];
            }
        }

        return ['records' => $records, 'dilewati' => $dilewati];
    }

    /**
     * Menyimpan data siswa. Idempoten: NISN yang sudah ada dilewati.
     *
     * @param list<array{nisn:string,nama:string,kelas:string}> $records
     * @return array{baru:int,dilewati:int}
     */
    public static function save(array $records, bool $dryRun = false): array
    {
        $pdo = Database::pdo();

        $find   = $pdo->prepare('SELECT id FROM siswa WHERE nisn = ? LIMIT 1');
        $insert = $pdo->prepare(
            "INSERT INTO siswa (nisn, nama, kelas, status, terverifikasi)
             VALUES (?, ?, ?, 'aktif', 1)"
        );

        $baru     = 0;
        $dilewati = 0;

        if (!$dryRun) {
            $pdo->beginTransaction();
        }

        try {
            foreach ($records as $record) {
                $find->execute([$record['nisn']]);

                if ($find->fetch() !== false) {
                    $dilewati++;
                    continue;
                }

                if (!$dryRun) {
                    $insert->execute([$record['nisn'], $record['nama'], $record['kelas']]);
                }

                $baru++;
            }

            if (!$dryRun) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if (!$dryRun && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return ['baru' => $baru, 'dilewati' => $dilewati];
    }

    /**
     * @param list<array<string, string>> $rows
     * @return array{0:int, 1:array{nisn:string,nama:string,kelas:string}}|null
     */
    private static function findHeader(array $rows): ?array
    {
        foreach ($rows as $index => $row) {
            $columns = [];

            foreach ($row as $letter => $value) {
                $key = strtoupper(self::rapikan($value));

                if (in_array($key, self::KOLOM_NISN, true) && !isset($columns['nisn'])) {
                    $columns['nisn'] = $letter;
                } elseif (in_array($key, self::KOLOM_NAMA, true) && !isset($columns['nama'])) {
                    $columns['nama'] = $letter;
                } elseif (in_array($key, self::KOLOM_KELAS, true) && !isset($columns['kelas'])) {
                    $columns['kelas'] = $letter;
                }
            }

            if (isset($columns['nisn'], $columns['nama'])) {
                $columns['kelas'] ??= '';

                return [$index, $columns];
            }
        }

        return null;
    }

    private static function nisn(string $value): string
    {
        return preg_replace('/\D/', '', $value) ?? '';
    }

    private static function kelas(string $value, string $sheetName): string
    {
        $kelas = strtoupper(self::rapikan($value));
        $kelas = str_replace(' ', '', $kelas);

        if ($kelas !== '') {
            return $kelas;
        }

        return strtoupper(str_replace(' ', '', self::rapikan($sheetName)));
    }

    private static function rapikan(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }
}
