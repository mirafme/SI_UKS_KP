<?php
declare(strict_types=1);

/**
 * Menyusun teks laporan harian untuk dibagikan lewat WhatsApp.
 */
final class LaporanWhatsApp
{
    /**
     * @param list<array<string,mixed>> $layanan
     * @param list<array<string,mixed>> $obat
     * @param list<array<string,mixed>> $tindakan
     */
    public static function susun(string $tanggal, array $layanan, array $obat, array $tindakan): string
    {
        $tanggal = tanggal_valid($tanggal)
            ?? throw new InvalidArgumentException('Tanggal laporan WhatsApp tidak valid.');

        $kunjungan = array_values(array_filter(
            $layanan,
            static fn (array $baris): bool =>
                (string) ($baris['tanggal_layanan'] ?? '') === $tanggal
                && (int) ($baris['void'] ?? 0) === 0
        ));

        if ($kunjungan === []) {
            return 'Tidak ada kunjungan UKS pada ' . format_tanggal_id($tanggal) . '.';
        }

        $punyaWaktu = true;
        foreach ($kunjungan as $baris) {
            if (!is_string($baris['created_at'] ?? null) || strtotime($baris['created_at']) === false) {
                $punyaWaktu = false;
                break;
            }
        }

        usort($kunjungan, static function (array $a, array $b) use ($punyaWaktu): int {
            if ($punyaWaktu) {
                $waktu = strtotime((string) $a['created_at']) <=> strtotime((string) $b['created_at']);
                if ($waktu !== 0) {
                    return $waktu;
                }
            }

            return (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0);
        });

        $obatPerLayanan = self::kelompokkan($obat, true);
        $tindakanPerLayanan = self::kelompokkan($tindakan, false);

        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][(int) date('w', strtotime($tanggal))];
        $baris = [
            '*LAPORAN HARIAN UKS*',
            '*' . $hari . ', ' . format_tanggal_id($tanggal) . '*',
            'Total kunjungan: ' . count($kunjungan),
        ];

        foreach ($kunjungan as $index => $layananHariIni) {
            $id = (int) ($layananHariIni['id'] ?? 0);
            $nama = trim((string) ($layananHariIni['nama'] ?? ''));
            $kelas = trim((string) ($layananHariIni['kelas'] ?? ''));
            $keluhan = trim((string) ($layananHariIni['keluhan'] ?? ''));
            $suhu = $layananHariIni['suhu'] ?? null;
            $obatHariIni = $obatPerLayanan[$id] ?? [];
            $tindakanHariIni = $tindakanPerLayanan[$id] ?? [];

            $baris[] = '';
            $baris[] = '*' . ($index + 1) . '. ' . ($nama !== '' ? $nama : '-') . '*';
            $baris[] = 'Kelas: ' . ($kelas !== '' ? $kelas : '-');
            $baris[] = 'Suhu: ' . format_suhu($suhu, 'tidak diukur');
            if ($suhu !== null && $suhu !== '' && is_numeric($suhu)) {
                $baris[count($baris) - 1] .= ' °C';
            }
            $baris[] = 'Keluhan: ' . ($keluhan !== '' ? $keluhan : '-');
            $baris[] = 'Obat: ' . ($obatHariIni !== [] ? implode(', ', $obatHariIni) : '-');
            $baris[] = 'Tindakan: ' . ($tindakanHariIni !== [] ? implode(', ', $tindakanHariIni) : '-');
        }

        return implode("\n", $baris);
    }

    /**
     * @param list<array<string,mixed>> $relasi
     * @return array<int,list<string>>
     */
    private static function kelompokkan(array $relasi, bool $sertakanDosis): array
    {
        $hasil = [];

        foreach ($relasi as $baris) {
            $id = (int) ($baris['layanan_id'] ?? 0);
            $nama = trim((string) ($baris['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }

            if ($sertakanDosis) {
                $dosis = trim((string) ($baris['dosis'] ?? ''));
                if ($dosis !== '') {
                    $nama .= ' (' . $dosis . ')';
                }
            }

            $hasil[$id][] = $nama;
        }

        return $hasil;
    }
}
