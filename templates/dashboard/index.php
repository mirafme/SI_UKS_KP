<?php
/** @var array<string,mixed> $ringkasan */
/** @var array{id:int,nama:string,username:string,role:string}|null $user */
/** @var array<string,mixed>|null $hari_ini */
$user = $user ?? Auth::user();
$hari_ini = $hari_ini ?? null;

$kpi          = $ringkasan['kpi'];
$series       = $ringkasan['series'];
$seriesTotal  = (int) $ringkasan['seriesTotal'];
$peak         = $ringkasan['peak'];
$keluhan      = $ringkasan['keluhan'];
$recent       = $ringkasan['recent'];
$totalLayanan = (int) $ringkasan['totalLayanan'];

$kasusTerbuka          = $ringkasan['kasusTerbuka'] ?? [];
$kasusLamaTanpaPenutupan = (int) ($ringkasan['kasusLamaTanpaPenutupan'] ?? 0);

$kunjungan = (int) $kpi['kunjungan'];
$kamar     = (int) $kpi['kamar'];
$rujuk     = (int) $kpi['rujuk'];
$belum     = (int) $kpi['belum'];
$rataRata  = (float) $kpi['rata_rata'];

$windowDays = (int) $ringkasan['windowDays'];

$periode = format_tanggal_id((string) $ringkasan['windowStart'], 'short')
    . ' - ' . format_tanggal_id((string) $ringkasan['today'], 'short');

/*
 | Pembanding kartu kunjungan.
 |
 | Ditulis ABSOLUT - "rata-rata 14 hari: 1,2/hari" - bukan panah naik/turun
 | dan bukan persentase. Dua alasan:
 |   1. pondok pesantren beroperasi 24 jam, jadi tidak ada ritme "hari
 |      sekolah" yang membuat naik-turun harian layak disimpulkan;
 |   2. angkanya memakai jendela yang sama dengan grafik di bawah, sehingga
 |      bisa langsung dicocokkan dengan diagram tanpa menafsirkan warna.
 */
$teksPembanding = 'rata-rata ' . $windowDays . ' hari: '
    . number_format($rataRata, 1, ',', '') . '/hari';

$kartu = [
    [
        'label'      => 'Kunjungan Hari Ini',
        'nilai'      => $kunjungan,
        'ikon'       => 'activity',
        'ikon_kelas' => 'bg-primary text-primary-foreground',
        'sub'        => e($teksPembanding),
    ],
    [
        'label'      => 'Di kamar - hari ini',
        'nilai'      => $kamar,
        'ikon'       => 'bed',
        'ikon_kelas' => 'bg-kamar-bg text-kamar-fg',
        'sub'        => e($kamar > 0 ? $kamar . ' siswa istirahat di kamar' : 'Belum ada siswa di kamar'),
    ],
    [
        'label'      => 'Dirujuk - hari ini',
        'nilai'      => $rujuk,
        'ikon'       => 'alert',
        'ikon_kelas' => 'bg-rujuk-bg text-rujuk-fg',
        'sub'        => e($rujuk > 0 ? $rujuk . ' siswa dirujuk keluar UKS' : 'Belum ada rujukan hari ini'),
    ],
    [
        'label'      => 'Perlu Verifikasi',
        'nilai'      => $belum,
        'ikon'       => 'clipboard-check',
        'ikon_kelas' => 'bg-muted text-muted-foreground',
        'sub'        => e($belum > 0 ? 'Menunggu verifikasi Kepala UKS' : 'Semua siswa sudah terverifikasi'),
    ],
];
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col justify-between gap-space-lg md:flex-row md:items-center">
        <div class="flex flex-col">
            <h1 class="text-headline-lg tracking-tight text-foreground">Dashboard</h1>
            <p class="mt-space-2xs text-body-md text-muted-foreground">
                Selamat datang, <?= e($user['nama'] ?? 'Pengguna') ?> - <?= e(Auth::roleLabel()) ?> <?= e((string) config('school_name')) ?>
            </p>
        </div>
        <div class="flex flex-col gap-space-sm sm:flex-row sm:items-center">
            <a href="<?= e(base_url('dashboard/analitik')) ?>"
                class="inline-flex h-[42px] shrink-0 items-center justify-center gap-space-xs rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-foreground transition-colors duration-200 hover:bg-muted"
            >
                <?= icon('activity', 'size-[19px]') ?>
                <span>Lihat Analitik</span>
            </a>
            <a href="<?= e(base_url('layanan/baru')) ?>"
                class="inline-flex h-[42px] shrink-0 items-center justify-center gap-space-xs rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover"
            >
                <?= icon('plus', 'size-[19px]') ?>
                <span>Catat Layanan Baru</span>
            </a>
        </div>
    </div>

    <?php if ($hari_ini !== null): ?>
        <?php
        $statusHari = (string) $hari_ini['aksi'];
        $labelAksi = [
            'datang'         => 'Catat Presensi Datang',
            'submit'         => 'Lengkapi Laporan Harian',
            'pulang'         => 'Buka Presensi Pulang',
            'selesai'        => 'Lihat Presensi',
            'tidak_bertugas' => 'Lihat Presensi',
        ][$statusHari] ?? 'Lihat Presensi';
        $tautanAksi = $statusHari === 'submit'
            ? base_url('laporan?periode=' . urlencode((string) $hari_ini['tanggal']))
            : base_url('presensi');
        ?>
        <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card" aria-labelledby="judul-hari-ini">
            <div class="flex flex-col gap-space-lg md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 id="judul-hari-ini" class="text-headline-sm text-foreground">Hari Ini &mdash; <?= e(format_tanggal_id((string) $hari_ini['tanggal'])) ?></h2>
                    <p class="mt-space-2xs text-body-sm text-muted-foreground">
                        Presensi Kerja UKS &middot; Kepala UKS dikecualikan dari presensi.
                    </p>
                    <div class="mt-space-md flex flex-wrap gap-space-sm">
                        <span class="rounded-full bg-muted px-space-md py-space-2xs text-label-sm text-foreground">
                            Datang: <?= $hari_ini['datang'] !== null ? e(format_jam((string) $hari_ini['datang'])) : 'Belum' ?>
                        </span>
                        <span class="rounded-full bg-muted px-space-md py-space-2xs text-label-sm text-foreground">
                            Laporan: <?= $hari_ini['laporan_submitted'] ? 'Sudah disubmit' : 'Draf' ?>
                        </span>
                        <span class="rounded-full bg-muted px-space-md py-space-2xs text-label-sm text-foreground">
                            Pulang: <?= $hari_ini['pulang'] !== null ? e(format_jam((string) $hari_ini['pulang'])) : ($hari_ini['terkunci'] ? 'Terkunci' : 'Terbuka') ?>
                        </span>
                        <?php if (!$hari_ini['shift_diatur']): ?>
                            <span class="rounded-full bg-belum-bg px-space-md py-space-2xs text-label-sm text-belum-fg">Shift belum diatur</span>
                        <?php endif; ?>
                    </div>
                </div>
                <a
                    href="<?= e($tautanAksi) ?>"
                    class="inline-flex h-[42px] shrink-0 items-center justify-center gap-space-xs rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover"
                >
                    <?= icon('clipboard-check', 'size-[19px]') ?>
                    <span><?= e($labelAksi) ?></span>
                </a>
            </div>
        </section>
    <?php elseif (Auth::isKepala()): ?>
        <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card" aria-labelledby="judul-hari-ini-kepala">
            <div class="flex flex-col gap-space-lg md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 id="judul-hari-ini-kepala" class="text-headline-sm text-foreground">Kepatuhan Presensi</h2>
                    <p class="mt-space-2xs text-body-sm text-muted-foreground">
                        Pantau presensi, laporan harian, shift, dan pembukaan kunci pegawai UKS.
                    </p>
                </div>
                <a
                    href="<?= e(base_url('kepatuhan')) ?>"
                    class="inline-flex h-[42px] shrink-0 items-center justify-center gap-space-xs rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover"
                >
                    <?= icon('clipboard', 'size-[19px]') ?>
                    <span>Lihat Kepatuhan</span>
                </a>
            </div>
        </section>
    <?php endif; ?>

    <!-- Kartu KPI -->
    <div class="grid grid-cols-1 gap-space-lg sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($kartu as $item): ?>
            <?php
            $isDanger = $item['label'] === 'Perlu Verifikasi' && (int) $item['nilai'] > 0;
            $cardClasses = 'flex flex-col justify-between rounded-2xl border bg-card p-space-xl shadow-card transition-all duration-200 hover:-translate-y-0.5 hover:shadow-soft';
            if ($isDanger) {
                $cardClasses .= ' border-belum-dot/40 ring-1 ring-belum-dot/30';
            } else {
                $cardClasses .= ' border-border';
            }
            ?>
            <div class="<?= $cardClasses ?>">
                <div class="flex items-start justify-between gap-space-sm">
                    <span class="text-label-lg font-medium <?= $isDanger ? 'text-foreground' : 'text-muted-foreground' ?>"><?= e($item['label']) ?></span>
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-full <?= e($item['ikon_kelas']) ?>">
                        <?= icon($item['ikon'], 'size-5') ?>
                    </div>
                </div>
                <div class="my-space-md">
                    <span class="text-headline-xl tracking-tight <?= $isDanger ? 'text-belum-fg' : 'text-foreground' ?>"><?= e((string) $item['nilai']) ?></span>
                </div>
                <div class="text-body-sm <?= $isDanger ? 'text-foreground/80' : 'text-muted-foreground' ?>"><?= $item['sub'] ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Antrean kasus belum ditutup: pintasan menutup tanpa membuka riwayat dulu -->
    <section class="overflow-hidden rounded-2xl border border-border bg-card shadow-card" aria-labelledby="judul-kasus-terbuka">
        <div class="flex flex-col gap-space-sm border-b border-border px-space-xl py-space-lg sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="judul-kasus-terbuka" class="text-headline-sm text-foreground">Kasus belum ditutup</h2>
                <p class="mt-0.5 text-label-sm text-muted-foreground">
                    <?= count($kasusTerbuka) ?> kasus pada <?= (int) $windowDays ?> hari terakhir
                    <span aria-hidden="true">&middot;</span>
                    diurutkan dari yang terlama
                </p>
            </div>
            <span class="text-label-sm text-muted-foreground">Periode <?= e($periode) ?></span>
        </div>

        <?php if ($kasusTerbuka === []): ?>
            <p class="px-space-xl py-space-lg text-body-md text-muted-foreground">
                Tidak ada kasus terbuka pada <?= (int) $windowDays ?> hari terakhir.
            </p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Tanggal</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Siswa</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Keluhan</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Tindak lanjut</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Keadaan</th>
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border text-body-md">
                        <?php foreach ($kasusTerbuka as $k): ?>
                            <?php $idKasus = (int) $k['id']; ?>
                            <tr class="transition-colors hover:bg-muted/50">
                                <td class="whitespace-nowrap px-space-xl py-space-md text-body-sm text-muted-foreground">
                                    <?= e(format_tanggal_id((string) $k['tanggal_layanan'], 'short')) ?>
                                </td>
                                <td class="px-space-md py-space-md">
                                    <a href="<?= e(base_url('siswa/' . (int) $k['siswa_id'])) ?>"
                                       class="font-medium text-foreground transition-colors hover:text-primary hover:underline">
                                        <?= e((string) $k['siswa_nama']) ?>
                                    </a>
                                    <div class="text-label-sm text-muted-foreground">Kelas <?= e((string) $k['siswa_kelas']) ?></div>
                                </td>
                                <td class="max-w-xs truncate px-space-md py-space-md text-muted-foreground">
                                    <?= e(trim((string) ($k['keluhan'] ?? '')) !== '' ? (string) $k['keluhan'] : '-') ?>
                                </td>
                                <td class="whitespace-nowrap px-space-md py-space-md"><?= status_chip((string) $k['status']) ?></td>
                                <td class="whitespace-nowrap px-space-md py-space-md">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-muted px-space-sm py-0.5 text-label-sm font-medium text-muted-foreground">
                                        <span class="size-1.5 shrink-0 rounded-full bg-muted-foreground"></span>Terbuka
                                    </span>
                                </td>
                                <td class="px-space-xl py-space-md">
                                    <form method="post" action="<?= e(base_url('layanan/' . $idKasus . '/selesai')) ?>"
                                          class="flex flex-wrap items-center gap-space-xs">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="kembali" value="dashboard">
                                        <select name="hasil_akhir" aria-label="Hasil akhir untuk <?= e((string) $k['siswa_nama']) ?>"
                                            class="h-[38px] rounded-[10px] border border-input bg-card px-space-sm text-label-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                                            <?php foreach (Layanan::HASIL_AKHIR as $h): ?>
                                                <option value="<?= e($h) ?>" <?= $h === (string) $k['hasil_usulan'] ? 'selected' : '' ?>>
                                                    <?= e(hasil_label($h)) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit"
                                            class="inline-flex h-[38px] items-center rounded-[10px] bg-primary px-space-md text-label-md font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
                                            Tutup
                                        </button>
                                        <a href="<?= e(base_url('siswa/' . (int) $k['siswa_id'])) ?>"
                                           class="inline-flex h-[38px] items-center text-label-md font-semibold text-primary transition-colors hover:text-primary-hover">
                                            Riwayat
                                        </a>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($kasusLamaTanpaPenutupan > 0): ?>
            <div class="border-t border-border px-space-xl py-space-md text-label-sm text-muted-foreground">
                Ada <?= e((string) $kasusLamaTanpaPenutupan) ?> catatan lama tanpa penutupan sebelum
                <?= e(format_tanggal_id((string) $ringkasan['windowStart'], 'short')) ?>.
                Tidak dimasukkan antrean dan tidak berarti masih sakit.
            </div>
        <?php endif; ?>
    </section>

    <?php if ($totalLayanan === 0): ?>
        <!-- Keadaan kosong: belum ada satu pun layanan tercatat -->
        <div class="flex flex-col items-center justify-center rounded-2xl border border-border bg-card p-space-3xl py-20 text-center shadow-card">
            <div class="mb-space-lg flex size-16 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <?= icon('clipboard', 'size-8') ?>
            </div>
            <h2 class="text-headline-sm text-foreground">Belum ada layanan tercatat</h2>
            <p class="mt-space-xs max-w-md text-body-md text-muted-foreground">
                Grafik dan daftar aktivitas akan terisi otomatis setelah layanan pertama dicatat.
                Data digital dimulai sejak
                <?= e(format_tanggal_id((string) config('digital_start_date'))) ?>.
            </p>
        </div>
    <?php else: ?>
        <!-- Grafik tren dan layanan terakhir -->
        <div class="grid grid-cols-1 items-start gap-space-xl lg:grid-cols-3">
            <div class="flex flex-col rounded-2xl border border-border bg-card p-space-xl shadow-card lg:col-span-2">
                <div class="flex flex-col gap-space-sm border-b border-border pb-space-lg sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-headline-sm text-foreground">Kunjungan <?= (int) $ringkasan['windowDays'] ?> Hari Terakhir</h2>
                        <p class="mt-0.5 text-label-sm text-muted-foreground">
                            <?= e((string) $seriesTotal) ?> kunjungan | Periode <?= e($periode) ?>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-space-md text-label-sm text-muted-foreground">
                        <span class="inline-flex items-center gap-space-xs">
                            <span class="size-3 rounded-sm bg-primary"></span> Hari sebelumnya
                        </span>
                        <span class="inline-flex items-center gap-space-xs">
                            <span class="size-3 rounded-sm bg-sage"></span> Hari ini
                        </span>
                        <span class="inline-flex items-center gap-space-xs">
                            <span class="w-4 border-t border-dashed border-muted-foreground"></span>
                            Rata-rata <?= $windowDays ?> hari: <?= e(number_format($rataRata, 1, ',', '.')) ?>/hari
                        </span>
                    </div>
                </div>

                <div class="mt-space-lg w-full">
                    <?php if ($seriesTotal === 0): ?>
                        <div class="flex h-64 flex-col items-center justify-center gap-space-sm rounded-xl bg-muted/50 text-center">
                            <p class="text-body-md text-muted-foreground">Belum ada kunjungan dalam <?= (int) $ringkasan['windowDays'] ?> hari terakhir.</p>
                        </div>
                    <?php else: ?>
                        <?= Chart::bars($series, $rataRata) ?>
                    <?php endif; ?>
                </div>

                <div class="mt-space-md flex items-center justify-between gap-space-sm border-t border-border pt-space-sm text-body-sm text-muted-foreground">
                    <span>
                        <?php if ($peak !== null): ?>
                            Kunjungan tertinggi: <?= e((string) $peak['value']) ?> siswa (<?= e(format_tanggal_id((string) $peak['tanggal'], 'hari_bulan')) ?>)
                        <?php else: ?>
                            Belum ada kunjungan pada periode ini
                        <?php endif; ?>
                    </span>
                    <span>Data per <?= e(format_tanggal_id((string) $ringkasan['today'], 'short')) ?></span>
                </div>
            </div>

            <div class="flex flex-col rounded-2xl border border-border bg-card p-space-xl shadow-card">
                <div class="border-b border-border pb-space-md">
                    <h2 class="text-headline-sm text-foreground">Keluhan Terbanyak</h2>
                    <p class="mt-0.5 text-label-sm text-muted-foreground">
                        <?= e($keluhan['label']) ?>
                        <span aria-hidden="true">&middot;</span>
                        dari <?= (int) $keluhan['total'] ?> kunjungan terkategori
                    </p>
                </div>

                <?php if ($keluhan['baris'] === []): ?>
                    <p class="py-space-lg text-center text-body-md text-muted-foreground">
                        Belum ada kunjungan terkategori bulan ini.
                    </p>
                <?php else: ?>
                    <div class="mt-space-lg flex flex-col gap-space-md">
                        <?php foreach ($keluhan['baris'] as $k): ?>
                            <?php
                            $persen = (int) $keluhan['total'] > 0
                                ? (int) round((int) $k['total'] / (int) $keluhan['total'] * 100)
                                : 0;
                            ?>
                            <div class="flex flex-col gap-space-2xs">
                                <div class="flex items-baseline justify-between gap-space-sm">
                                    <span class="truncate text-label-lg text-foreground"><?= e((string) $k['kategori']) ?></span>
                                    <span class="shrink-0 text-label-md text-muted-foreground">
                                        <span class="font-mono text-code-sm text-foreground"><?= (int) $k['total'] ?></span>
                                        <span aria-hidden="true">&middot;</span>
                                        <?= $persen ?>%
                                    </span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                    <div class="h-full rounded-full bg-primary" style="width: <?= $persen ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="mt-space-lg flex flex-col gap-space-2xs border-t border-border pt-space-md text-label-sm text-muted-foreground">
                    <?php if ((int) $keluhan['belum'] > 0): ?>
                        <span>
                            <?= (int) $keluhan['belum'] ?> kunjungan belum dikategorikan, tidak ikut diperingkat.
                        </span>
                    <?php endif; ?>
                    <a href="<?= e(base_url('laporan')) ?>"
                       class="inline-flex items-center gap-1 font-semibold text-primary transition-colors hover:text-primary-hover">
                        Lihat semua periode
                        <?= icon('chevron-right', 'size-3.5') ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Tabel riwayat layanan terbaru -->
        <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
            <div class="flex flex-col gap-space-sm border-b border-border px-space-xl py-space-lg sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-headline-sm text-foreground">Layanan Terbaru</h2>
                    <p class="text-label-sm text-muted-foreground">Riwayat layanan siswa terbaru</p>
                </div>
                <p class="text-label-sm text-muted-foreground">
                    Suhu:
                    <span class="font-semibold text-foreground">&lt; 37,5</span>
                    <span aria-hidden="true">&middot;</span>
                    <span class="font-semibold text-kamar-fg">37,5 - 37,9</span>
                    <span aria-hidden="true">&middot;</span>
                    <span class="font-semibold text-rujuk-fg">&ge; 38,0</span>
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Tanggal</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Nama Siswa</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Kelas</th>
                            <th scope="col" class="px-space-md py-space-md text-right font-semibold">Suhu</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Keluhan</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Obat</th>
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border text-body-md">
                        <?php if ($recent === []): ?>
                            <tr>
                                <td colspan="7" class="px-space-xl py-10 text-center text-body-md text-muted-foreground">
                                    Belum ada layanan yang tercatat.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent as $item): ?>
                                <tr class="transition-colors hover:bg-muted/50">
                                    <td class="whitespace-nowrap px-space-xl py-space-md text-body-sm text-muted-foreground">
                                        <?= e(format_tanggal_id((string) $item['tanggal_layanan'], 'short')) ?>
                                    </td>
                                    <td class="whitespace-nowrap px-space-md py-space-md font-medium text-foreground"><?= e((string) $item['nama']) ?></td>
                                    <td class="whitespace-nowrap px-space-md py-space-md text-label-md text-muted-foreground"><?= e((string) $item['kelas']) ?></td>
                                    <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-md <?= suhu_kelas($item['suhu']) ?>"><?= e(format_suhu($item['suhu'])) ?></td>
                                    <td class="max-w-xs truncate px-space-md py-space-md text-muted-foreground">
                                        <?= e(($item['keluhan'] ?? '') !== '' ? (string) $item['keluhan'] : '-') ?>
                                    </td>
                                    <td class="max-w-xs truncate px-space-md py-space-md text-muted-foreground">
                                        <?= e(($item['obat'] ?? '') !== '' ? (string) $item['obat'] : '-') ?>
                                    </td>
                                    <td class="whitespace-nowrap px-space-xl py-space-md">
                                        <?= status_marker((int) $item['terverifikasi'], (string) $item['status']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
