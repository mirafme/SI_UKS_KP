<?php
declare(strict_types=1);

/**
 * Grafik SVG yang dirender di server.
 *
 * Alasan memakai SVG hasil server, bukan pustaka grafik JavaScript:
 *   * tanpa dependensi tambahan (aplikasi berjalan lokal, tanpa hosting);
 *   * tetap tampil walau JavaScript dimatikan;
 *   * rapi saat dicetak dan saat disalin ke laporan.
 *
 * Warna memakai kelas Tailwind (fill-*, stroke-*) supaya tetap mengikuti
 * token desain di satu tempat.
 */
final class Chart
{
    /**
     * Grafik batang vertikal untuk deret harian.
     *
     * @param list<array{label:string,value:int,today:bool,judul?:string}> $series
     * @param float $average Rata-rata untuk garis putus-putus
     * @param int   $steps   Jumlah selang garis bantu pada sumbu Y
     */
    public static function bars(array $series, float $average = 0.0, int $steps = 4): string
    {
        $count = count($series);

        if ($count === 0) {
            return '';
        }

        $maxValue = 0;
        foreach ($series as $point) {
            $maxValue = max($maxValue, (int) $point['value']);
        }
        $top = self::niceCeil(max(1, $maxValue, (int) ceil($average)));

        $width     = 660;
        $height    = 250;
        $padLeft   = 38;
        $padRight  = 8;
        $padTop    = 18;
        $padBottom = 28;

        $plotW = $width - $padLeft - $padRight;
        $plotH = $height - $padTop - $padBottom;

        $slot    = $plotW / $count;
        $barW    = min(26.0, $slot * 0.62);
        $baseline = $padTop + $plotH;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height . '"'
            . ' role="img" aria-label="Grafik kunjungan harian" class="h-auto w-full">';

        // Garis bantu dan label sumbu Y
        for ($i = 0; $i <= $steps; $i++) {
            $y     = $padTop + ($plotH * $i / $steps);
            $label = (int) round($top * ($steps - $i) / $steps);

            $svg .= sprintf(
                '<line x1="%s" y1="%s" x2="%s" y2="%s" class="stroke-border" stroke-width="1"'
                . ' stroke-dasharray="%s"/>',
                self::n($padLeft),
                self::n($y),
                self::n($padLeft + $plotW),
                self::n($y),
                $i === $steps ? '0' : '3 4'
            );

            $svg .= sprintf(
                '<text x="%s" y="%s" text-anchor="end" dominant-baseline="middle"'
                . ' class="fill-muted-foreground" font-size="10">%d</text>',
                self::n($padLeft - 8),
                self::n($y),
                $label
            );
        }

        // Garis rata-rata
        if ($average > 0) {
            $avgY = $baseline - ($average / $top * $plotH);
            $svg .= sprintf(
                '<line x1="%s" y1="%s" x2="%s" y2="%s" class="stroke-muted-foreground"'
                . ' stroke-width="1.5" stroke-dasharray="6 5"/>',
                self::n($padLeft),
                self::n($avgY),
                self::n($padLeft + $plotW),
                self::n($avgY)
            );
        }

        // Batang
        foreach ($series as $index => $point) {
            $value = (int) $point['value'];
            $barH  = $value > 0 ? max(3.0, $value / $top * $plotH) : 2.0;
            $x     = $padLeft + ($slot * $index) + (($slot - $barW) / 2);
            $y     = $baseline - $barH;

            $kelas = $point['today'] ? 'fill-sage' : 'fill-primary';
            $judul = e($point['judul'] ?? ($point['label'] . ': ' . $value));

            $svg .= sprintf(
                '<g><title>%s</title><rect x="%s" y="%s" width="%s" height="%s" rx="3" class="%s"/></g>',
                $judul,
                self::n($x),
                self::n($y),
                self::n($barW),
                self::n($barH),
                $kelas
            );

            // Nilai di atas batang hari ini
            if ($point['today'] && $value > 0) {
                $svg .= sprintf(
                    '<text x="%s" y="%s" text-anchor="middle" class="fill-primary"'
                    . ' font-size="11" font-weight="700">%d</text>',
                    self::n($x + ($barW / 2)),
                    self::n($y - 6),
                    $value
                );
            }

            // Label sumbu X
            $svg .= sprintf(
                '<text x="%s" y="%s" text-anchor="middle" class="%s" font-size="10"%s>%s</text>',
                self::n($x + ($barW / 2)),
                self::n($baseline + 16),
                $point['today'] ? 'fill-primary' : 'fill-muted-foreground',
                $point['today'] ? ' font-weight="700"' : '',
                e((string) $point['label'])
            );
        }

        // Garis dasar
        $svg .= sprintf(
            '<line x1="%s" y1="%s" x2="%s" y2="%s" class="stroke-border" stroke-width="1.5"/>',
            self::n($padLeft),
            self::n($baseline),
            self::n($padLeft + $plotW),
            self::n($baseline)
        );

        return $svg . '</svg>';
    }

    /**
     * Grafik kolom adaptif untuk butir waktu yang jumlahnya berubah-ubah.
     *
     * Dipakai halaman Analitik: butir harian untuk periode bulan dan butir
     * bulanan untuk semester/tahun. Label sumbu X dilewati otomatis supaya
     * tidak bertumpuk, dan nilai di atas batang hanya ditampilkan bila
     * butirnya cukup sedikit.
     *
     * Butir bertanda `sebagian` (hari ini atau bulan berjalan) digambar lebih
     * pudar dan tidak ikut dihitung ke garis rata-rata oleh pemanggil.
     *
     * @param list<array{label:string,value:int,judul?:string,sebagian?:bool}> $series
     */
    public static function columns(
        array $series,
        float $average = 0.0,
        int $steps = 4,
        string $judul = 'Grafik kunjungan'
    ): string {
        $count = count($series);

        if ($count === 0) {
            return '';
        }

        $maxValue = 0;
        foreach ($series as $point) {
            $maxValue = max($maxValue, (int) $point['value']);
        }
        $top = self::niceCeil(max(1, $maxValue, (int) ceil($average)));

        $width     = 820;
        $height    = 280;
        $padLeft   = 40;
        $padRight  = 12;
        $padTop    = 24;
        $padBottom = 44;

        $plotW = $width - $padLeft - $padRight;
        $plotH = $height - $padTop - $padBottom;

        $slot     = $plotW / $count;
        $barW     = min(34.0, max(6.0, $slot * 0.62));
        $baseline = $padTop + $plotH;
        $lewati   = max(1, (int) ceil($count / 12));
        $tampilNilai = $count <= 18;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height . '"'
            . ' role="img" aria-label="' . e($judul) . '" class="h-auto w-full">';

        for ($i = 0; $i <= $steps; $i++) {
            $y     = $padTop + ($plotH * $i / $steps);
            $label = (int) round($top * ($steps - $i) / $steps);

            $svg .= sprintf(
                '<line x1="%s" y1="%s" x2="%s" y2="%s" class="stroke-border" stroke-width="1"'
                . ' stroke-dasharray="%s"/>',
                self::n($padLeft),
                self::n($y),
                self::n($padLeft + $plotW),
                self::n($y),
                $i === $steps ? '0' : '3 4'
            );

            $svg .= sprintf(
                '<text x="%s" y="%s" text-anchor="end" dominant-baseline="middle"'
                . ' class="fill-muted-foreground" font-size="10">%d</text>',
                self::n($padLeft - 8),
                self::n($y),
                $label
            );
        }

        if ($average > 0) {
            $avgY = $baseline - ($average / $top * $plotH);
            $svg .= sprintf(
                '<line x1="%s" y1="%s" x2="%s" y2="%s" class="stroke-muted-foreground"'
                . ' stroke-width="1.5" stroke-dasharray="6 5"/>',
                self::n($padLeft),
                self::n($avgY),
                self::n($padLeft + $plotW),
                self::n($avgY)
            );
        }

        foreach ($series as $index => $point) {
            $value = (int) $point['value'];
            $x     = $padLeft + ($slot * $index) + (($slot - $barW) / 2);

            /*
             | Nilai nol tidak digambar sebagai batang mini. Batang 2px dulu
             | mudah disalahbaca sebagai kunjungan kecil, padahal artinya
             | tidak ada kunjungan sama sekali.
             */
            if ($value > 0) {
                $barH = max(3.0, $value / $top * $plotH);
                $y    = $baseline - $barH;
                $judulTitik = e($point['judul'] ?? ($point['label'] . ': ' . $value));
                $kelasBar   = !empty($point['sebagian']) ? 'fill-primary/40' : 'fill-primary';

                $svg .= sprintf(
                    '<g><title>%s</title><rect x="%s" y="%s" width="%s" height="%s" rx="3" class="%s"/></g>',
                    $judulTitik,
                    self::n($x),
                    self::n($y),
                    self::n($barW),
                    self::n($barH),
                    $kelasBar
                );

                if ($tampilNilai) {
                    $svg .= sprintf(
                        '<text x="%s" y="%s" text-anchor="middle" class="fill-muted-foreground"'
                        . ' font-size="10" font-weight="600">%d</text>',
                        self::n($x + ($barW / 2)),
                        self::n($y - 6),
                        $value
                    );
                }
            }

            if ($index % $lewati === 0 || $index === $count - 1) {
                $svg .= sprintf(
                    '<text x="%s" y="%s" text-anchor="middle" class="fill-muted-foreground" font-size="9">%s</text>',
                    self::n($x + ($barW / 2)),
                    self::n($baseline + 18),
                    e((string) $point['label'])
                );
            }
        }

        $svg .= sprintf(
            '<line x1="%s" y1="%s" x2="%s" y2="%s" class="stroke-border" stroke-width="1.5"/>',
            self::n($padLeft),
            self::n($baseline),
            self::n($padLeft + $plotW),
            self::n($baseline)
        );

        return $svg . '</svg>';
    }

    /**
     * Membulatkan nilai puncak ke angka yang rapi dan habis dibagi `steps`.
     */
    private static function niceCeil(int $value): int
    {
        $steps = [4, 8, 12, 16, 20, 24, 28, 32, 36, 40, 48, 56, 64, 80, 100, 120, 160, 200, 240, 300, 400, 500];

        foreach ($steps as $step) {
            if ($value <= $step) {
                return $step;
            }
        }

        return (int) (ceil($value / 100) * 100);
    }

    private static function n(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
