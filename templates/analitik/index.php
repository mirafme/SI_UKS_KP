<?php
/** @var array<string,mixed> $data */
/** @var array{id:int,nama:string,username:string,role:string}|null $user */

$user = $user ?? Auth::user();

$periode    = $data['periode'];
$ringkas    = $data['ringkas'];
$pembanding = $data['pembanding'];
$tren       = $data['tren'];
$profil     = $data['profil'];
$kategori   = $data['kategori'];
$kelas      = $data['kelas'];
$berulang   = $data['berulang'];
$suhu       = $data['suhu'];
$obat       = $data['obat'];
$tindakan   = $data['tindakan'];
$mutu       = $data['mutu'];
$insight    = $data['insight'] ?? [];
$filters    = $data['filters'] ?? ['kategori' => '', 'kelas' => '', 'status' => ''];
$filterOptions = $data['filter_options'] ?? ['kategori' => [], 'kelas' => [], 'status' => []];

$fmt = static fn (int|float $nilai, int $desimal = 0): string => number_format((float) $nilai, $desimal, ',', '.');
$pct = static fn (int|float $nilai, int $desimal = 1): string => number_format((float) $nilai, $desimal, ',', '.') . '%';

$total = (int) $ringkas['total'];
$adaData = $total > 0;

$labelMode = $tren['mode'] === 'harian' ? 'Harian' : 'Bulanan';
$labelSatuan = $tren['mode'] === 'harian' ? 'hari' : 'bulan';

$nada = [
    'primary' => [
        'ikon'  => 'bg-primary text-primary-foreground',
        'kartu' => 'border-border',
    ],
    'kamar' => [
        'ikon'  => 'bg-kamar-bg text-kamar-fg',
        'kartu' => 'border-kamar-fg/25',
    ],
    'rujuk' => [
        'ikon'  => 'bg-rujuk-bg text-rujuk-fg',
        'kartu' => 'border-rujuk-fg/25',
    ],
    'uks' => [
        'ikon'  => 'bg-uks-bg text-uks-fg',
        'kartu' => 'border-uks-fg/20',
    ],
    'muted' => [
        'ikon'  => 'bg-muted text-muted-foreground',
        'kartu' => 'border-border',
    ],
];

$periodeOpsi = $data['periode_opsi'] ?? ['jenis' => [], 'nilai' => []];

$delta = null;
if (!$periode['berjalan']
    && $pembanding !== null
    && ($pembanding['lengkap'] ?? false) === true
    && $total >= 20
    && (int) $pembanding['total'] >= 20
    && (float) $pembanding['rata_harian'] > 0) {
    $delta = ((float) $ringkas['rata_harian'] - (float) $pembanding['rata_harian'])
        / (float) $pembanding['rata_harian'] * 100;
}

$filterAktif = [];

if ($filters['kategori'] === 'tanpa') {
    $filterAktif[] = 'Kategori: Tanpa kategori';
} elseif ($filters['kategori'] !== '') {
    foreach ($filterOptions['kategori'] as $option) {
        if ((string) $option['id'] === $filters['kategori']) {
            $filterAktif[] = 'Kategori: ' . $option['nama'];
            break;
        }
    }
}

if ($filters['kelas'] !== '') {
    $filterAktif[] = 'Kelas: ' . $filters['kelas'];
}

if ($filters['status'] !== '') {
    foreach ($filterOptions['status'] as $option) {
        if ($option['id'] === $filters['status']) {
            $filterAktif[] = 'Status: ' . $option['nama'];
            break;
        }
    }
}

$adaFilter = $filterAktif !== [];
$resetUrl  = base_url('dashboard/analitik?' . http_build_query([
    'jenis' => (string) $periode['jenis'],
    'nilai' => (string) $periode['nilai'],
]));
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col justify-between gap-space-lg xl:flex-row xl:items-start">
        <div class="flex flex-col">
            <div class="flex flex-wrap items-center gap-space-sm">
                <h1 class="text-headline-lg tracking-tight text-foreground">Analitik</h1>
                <?php if ($data['demo']): ?>
                    <span class="inline-flex items-center gap-space-2xs rounded-full border border-belum-line bg-belum-bg px-space-sm py-0.5 text-label-sm font-semibold text-belum-fg">
                        <?= icon('activity', 'size-3.5') ?>
                        Data demo
                    </span>
                <?php endif; ?>
            </div>
            <p class="mt-space-2xs max-w-2xl text-body-md text-muted-foreground">
                Kesimpulan, bukti, dan tindak lanjut dari data layanan UKS pada periode
                dan filter yang dipilih.
            </p>
            <p class="mt-space-sm flex flex-wrap items-center gap-space-xs text-label-sm text-muted-foreground">
                <?= icon('calendar', 'size-3.5') ?>
                <span class="font-semibold text-foreground"><?= e((string) $periode['label']) ?></span>
                <span aria-hidden="true">&middot;</span>
                <span><?= e(format_tanggal_id((string) $periode['awal'], 'short')) ?> - <?= e(format_tanggal_id((string) $periode['akhir'], 'short')) ?></span>
                <span aria-hidden="true">&middot;</span>
                <span><?= (int) $periode['hari'] ?> hari kalender</span>
                <?php if ($periode['berjalan']): ?>
                    <span class="inline-flex items-center gap-1 rounded-full border border-belum-line bg-belum-bg px-space-sm py-0.5 text-label-sm font-semibold text-belum-fg">
                        <?= icon('clock', 'size-3') ?>
                        Berjalan
                    </span>
                <?php endif; ?>
            </p>
        </div>

        <div class="flex flex-col items-stretch gap-space-sm sm:flex-row sm:items-center">
            <a href="<?= e(base_url('dashboard')) ?>"
               class="inline-flex h-[42px] items-center justify-center gap-space-xs rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-foreground transition-colors hover:bg-muted">
                <?= icon('dashboard', 'size-[18px]') ?>
                Dashboard operasional
            </a>
            <a href="<?= e(base_url('laporan')) ?>"
               class="inline-flex h-[42px] items-center justify-center gap-space-xs rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
                <?= icon('report', 'size-[18px]') ?>
                Buka Laporan
            </a>
        </div>
    </div>

    <!-- Filter dan model analitik -->
    <form method="get" action="<?= e(base_url('dashboard/analitik')) ?>"
          class="rounded-2xl border border-border bg-card p-space-md">
        <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 xl:flex xl:items-end">
            <div class="flex flex-col gap-1 xl:w-36">
                <label for="filter-jenis" class="text-label-sm font-semibold text-muted-foreground">Kelompokkan berdasarkan</label>
                <select id="filter-jenis" name="jenis"
                        class="h-9 w-full rounded-lg border border-border bg-background px-space-md text-label-md text-foreground outline-none focus-visible:ring-1 focus-visible:ring-ring">
                    <?php foreach ($periodeOpsi['jenis'] as $option): ?>
                        <option value="<?= e((string) $option['nilai']) ?>" <?= $periode['jenis'] === (string) $option['nilai'] ? 'selected' : '' ?>><?= e((string) $option['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex flex-col gap-1 xl:w-56">
                <label for="filter-nilai" class="text-label-sm font-semibold text-muted-foreground">Periode</label>
                <select id="filter-nilai" name="nilai"
                        class="h-9 w-full rounded-lg border border-border bg-background px-space-md text-label-md text-foreground outline-none focus-visible:ring-1 focus-visible:ring-ring">
                    <?php foreach ($periodeOpsi['nilai'] as $option): ?>
                        <option value="<?= e((string) $option['nilai']) ?>" <?= $periode['nilai'] === (string) $option['nilai'] ? 'selected' : '' ?>><?= e((string) $option['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex flex-col gap-1 xl:w-64">
                <label for="filter-kategori" class="text-label-sm font-semibold text-muted-foreground">Kategori</label>
                <select id="filter-kategori" name="kategori"
                        class="h-9 w-full rounded-lg border border-border bg-background px-space-md text-label-md text-foreground outline-none focus-visible:ring-1 focus-visible:ring-ring">
                    <option value="" <?= $filters['kategori'] === '' ? 'selected' : '' ?>>Semua kategori</option>
                    <option value="tanpa" <?= $filters['kategori'] === 'tanpa' ? 'selected' : '' ?>>Tanpa kategori</option>
                    <?php foreach ($filterOptions['kategori'] as $option): ?>
                        <option value="<?= e((string) $option['id']) ?>" <?= $filters['kategori'] === (string) $option['id'] ? 'selected' : '' ?>><?= e((string) $option['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex flex-col gap-1 xl:w-40">
                <label for="filter-kelas" class="text-label-sm font-semibold text-muted-foreground">Kelas</label>
                <select id="filter-kelas" name="kelas"
                        class="h-9 w-full rounded-lg border border-border bg-background px-space-md text-label-md text-foreground outline-none focus-visible:ring-1 focus-visible:ring-ring">
                    <option value="" <?= $filters['kelas'] === '' ? 'selected' : '' ?>>Semua kelas</option>
                    <?php foreach ($filterOptions['kelas'] as $option): ?>
                        <option value="<?= e($option) ?>" <?= $filters['kelas'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex flex-col gap-1 xl:w-44">
                <label for="filter-status" class="text-label-sm font-semibold text-muted-foreground">Status</label>
                <select id="filter-status" name="status"
                        class="h-9 w-full rounded-lg border border-border bg-background px-space-md text-label-md text-foreground outline-none focus-visible:ring-1 focus-visible:ring-ring">
                    <option value="" <?= $filters['status'] === '' ? 'selected' : '' ?>>Semua status</option>
                    <?php foreach ($filterOptions['status'] as $option): ?>
                        <option value="<?= e($option['id']) ?>" <?= $filters['status'] === $option['id'] ? 'selected' : '' ?>><?= e($option['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-center gap-space-sm sm:col-span-2 xl:col-span-1">
                <button type="submit"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
                    Terapkan
                </button>
                <?php if ($adaFilter): ?>
                    <a href="<?= e($resetUrl) ?>"
                       class="inline-flex h-9 items-center justify-center rounded-lg border border-border px-space-md text-label-lg font-semibold text-foreground transition-colors hover:bg-muted">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <p class="mt-space-sm text-label-sm text-muted-foreground">
            Ubah jenis periode lebih dulu, tekan <strong class="text-foreground">Terapkan</strong>,
            lalu pilih periode yang diinginkan. Semester Ganjil Juli-Desember, Genap Januari-Juni.
            <?php if ($pembanding !== null): ?>
                Pembanding: <span class="text-foreground"><?= e((string) ($pembanding['label'] ?? '')) ?></span>
                (<?= e(format_tanggal_id((string) $pembanding['awal'], 'short')) ?> -
                <?= e(format_tanggal_id((string) $pembanding['akhir'], 'short')) ?>)<?php if (($pembanding['lengkap'] ?? false) !== true): ?>
                    <span class="text-kamar-fg">&middot; belum lengkap</span><?php endif; ?>.
            <?php else: ?>
                Tanpa periode pembanding.
            <?php endif; ?>
            <?php if ($periode['berjalan']): ?>
                <span class="text-kamar-fg">Periode ini masih berjalan; arah tren ditahan.</span>
            <?php endif; ?>
        </p>
    </form>

    <?php if ($adaData): ?>
        <!-- Navigasi bagian: halaman ini panjang, jadi beri jalan pintas. -->
        <nav class="sticky top-16 z-20 flex gap-space-xs overflow-x-auto border-y border-border bg-background py-space-sm" aria-label="Bagian analitik">
            <?php foreach ([
                ['kesimpulan-utama', 'Kesimpulan'],
                ['angka-kunci', 'Angka kunci'],
                ['dimensi-waktu', 'Waktu'],
                ['dimensi-kategori', 'Kategori'],
                ['dimensi-kelas', 'Kelas'],
                ['dimensi-status', 'Status'],
                ['mutu', 'Mutu data'],
            ] as [$anchor, $label]): ?>
                <a href="#<?= e($anchor) ?>"
                   class="inline-flex h-8 shrink-0 items-center rounded-[8px] px-space-md text-label-md font-semibold text-muted-foreground transition-colors hover:bg-muted hover:text-foreground">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if (!$adaData): ?>
        <div class="flex flex-col items-center justify-center rounded-2xl border border-border bg-card p-space-3xl py-20 text-center">
            <div class="mb-space-lg flex size-16 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <?= icon('activity', 'size-8') ?>
            </div>
            <h2 class="text-headline-sm text-foreground">
                <?= $adaFilter ? 'Tidak ada layanan yang cocok dengan filter' : 'Belum ada layanan pada periode ini' ?>
            </h2>
            <p class="mt-space-xs max-w-lg text-body-md text-muted-foreground">
                <?php if ($adaFilter): ?>
                    Coba longgarkan salah satu filter, atau hapus filter tanpa mengubah periode.
                <?php else: ?>
                    Analitik akan terisi setelah ada layanan tercatat. Coba pilih
                    <a class="font-semibold text-primary hover:text-primary-hover" href="<?= e(base_url('dashboard/analitik')) ?>">periode terbaru</a>
                    atau catat layanan baru lebih dulu.
                <?php endif; ?>
            </p>
            <div class="mt-space-lg flex flex-col items-center gap-space-sm sm:flex-row">
                <?php if ($adaFilter): ?>
                    <a href="<?= e($resetUrl) ?>"
                       class="inline-flex h-[42px] items-center gap-space-xs rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
                        <?= icon('x', 'size-[18px]') ?>
                        Hapus filter
                    </a>
                <?php else: ?>
                    <a href="<?= e(base_url('dashboard/analitik')) ?>"
                       class="inline-flex h-[42px] items-center gap-space-xs rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
                        <?= icon('activity', 'size-[18px]') ?>
                        Kembali ke periode terbaru
                    </a>
                <?php endif; ?>
                <a href="<?= e(base_url('layanan/baru')) ?>"
                   class="inline-flex h-[42px] items-center gap-space-xs rounded-[10px] border border-border bg-card px-space-xl text-label-lg font-semibold text-foreground transition-colors hover:bg-muted">
                    <?= icon('plus', 'size-[18px]') ?>
                    Catat Layanan
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Kesimpulan utama -->
        <section id="kesimpulan-utama" aria-labelledby="judul-kesimpulan" class="flex flex-col gap-space-md">
            <div class="flex flex-col gap-space-xs">
                <div class="flex flex-wrap items-center gap-space-sm">
                    <h2 id="judul-kesimpulan" class="text-headline-sm text-foreground">Kesimpulan utama</h2>
                    <?php if ($total < 20): ?>
                        <span class="inline-flex items-center gap-space-2xs rounded-full border border-border bg-muted px-space-sm py-0.5 text-label-sm font-semibold text-muted-foreground">
                            <?= icon('minus', 'size-3.5') ?>
                            Data belum cukup
                        </span>
                    <?php endif; ?>
                </div>
                <p class="max-w-3xl text-label-sm text-muted-foreground">
                    Kesimpulan, bukti, dan tindak lanjut dari data yang sedang tampil.
                    <?php if ($adaFilter): ?>
                        <span class="mt-1 block text-foreground">Filter aktif: <?= e(implode(' · ', $filterAktif)) ?>.</span>
                    <?php endif; ?>
                </p>
            </div>

            <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-2">
                <?php foreach ($insight as $satu): ?>
                    <?php $gaya = $nada[$satu['nada']] ?? $nada['muted']; ?>
                    <article class="flex flex-col rounded-2xl border <?= e($gaya['kartu']) ?> bg-card p-space-xl">
                        <div class="flex items-start gap-space-md">
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-full <?= e($gaya['ikon']) ?>">
                                <?= icon($satu['ikon'], 'size-5') ?>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-headline-sm leading-tight text-foreground"><?= e($satu['judul']) ?></h3>
                                <p class="mt-space-2xs text-body-md text-muted-foreground"><?= e($satu['kesimpulan']) ?></p>
                            </div>
                        </div>

                        <dl class="mt-space-lg grid grid-cols-1 gap-space-sm border-t border-border pt-space-md sm:grid-cols-2">
                            <div>
                                <dt class="text-label-sm uppercase tracking-wide text-muted-foreground">Bukti</dt>
                                <dd class="mt-0.5 text-body-sm text-foreground"><?= e($satu['bukti']) ?></dd>
                            </div>
                            <div>
                                <dt class="text-label-sm uppercase tracking-wide text-muted-foreground">Implikasi</dt>
                                <dd class="mt-0.5 text-body-sm text-foreground"><?= e($satu['implikasi']) ?></dd>
                            </div>
                        </dl>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- KPI dengan pembanding -->
        <section id="angka-kunci" aria-labelledby="judul-kpi" class="flex flex-col gap-space-md">
            <h2 id="judul-kpi" class="sr-only">Angka kunci</h2>

            <div class="grid grid-cols-1 gap-px overflow-hidden rounded-2xl border border-border bg-border sm:grid-cols-2 xl:grid-cols-4">
                <?php
                $kartuKpi = [
                    [
                        'label' => 'Total kunjungan',
                        'nilai' => $total,
                        'sub'   => 'Rata-rata ' . $fmt((float) $ringkas['rata_harian'], 1) . ' kunjungan/hari'
                            . ($periode['berjalan']
                                ? ' · periode berjalan s.d. ' . format_tanggal_id((string) $periode['akhir'], 'short')
                                : ($pembanding !== null && ($pembanding['lengkap'] ?? false) === true
                                    ? ' · pembanding ' . $fmt((float) $pembanding['rata_harian'], 1) . '/hari'
                                    : '')),
                        'delta' => $delta,
                    ],
                    [
                        'label' => 'Siswa dilayani',
                        'nilai' => (int) $ringkas['siswa'],
                        'sub'   => $berulang['rata_per_siswa'] > 0
                            ? 'Rata-rata ' . $fmt((float) $berulang['rata_per_siswa'], 1) . ' kunjungan per siswa'
                            : 'Belum ada siswa pada periode ini',
                        'delta' => null,
                    ],
                    [
                        'label' => 'Dirujuk',
                        'nilai' => (int) $ringkas['rujuk'],
                        'sub'   => $pct((float) $ringkas['persen_rujuk']) . ' dari seluruh kunjungan',
                        'delta' => null,
                    ],
                    [
                        'label' => 'Siswa berulang',
                        'nilai' => (int) $berulang['berulang'],
                        'sub'   => $pct((float) $berulang['persen_berulang'], 0)
                            . ' dari ' . $fmt((int) $berulang['unik']) . ' siswa datang lebih dari sekali',
                        'delta' => null,
                    ],
                ];
                ?>

                <?php foreach ($kartuKpi as $kartu): ?>
                    <div class="flex flex-col justify-between bg-card p-space-xl">
                        <p class="text-label-sm text-muted-foreground"><?= e($kartu['label']) ?></p>
                        <div class="my-space-sm flex flex-wrap items-baseline gap-space-sm">
                            <span class="font-mono text-headline-xl tracking-tight text-foreground"><?= e($fmt((int) $kartu['nilai'])) ?></span>
                            <?php if ($kartu['delta'] !== null): ?>
                                <?php
                                $naik = (float) $kartu['delta'] > 0;
                                $stabil = abs((float) $kartu['delta']) < 5;
                                ?>
                                <span class="inline-flex items-center gap-1 rounded-full px-space-sm py-0.5 text-label-sm font-semibold <?= $stabil
                                    ? 'bg-muted text-muted-foreground'
                                    : ($naik ? 'bg-kamar-bg text-kamar-fg' : 'bg-uks-bg text-uks-fg') ?>">
                                    <?= icon($stabil ? 'minus' : ($naik ? 'arrow-up' : 'arrow-down'), 'size-3') ?>
                                    <?= $pct(abs((float) $kartu['delta']), 0) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-body-sm text-muted-foreground"><?= e($kartu['sub']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($delta === null && ($pembanding !== null || $periode['berjalan'])): ?>
                <p class="text-label-sm text-muted-foreground">
                    <?php if ($periode['berjalan']): ?>
                        Perbandingan arah ditahan karena periode ini masih berjalan
                        (data sampai <?= e(format_tanggal_id((string) $periode['akhir'], 'short')) ?>).
                    <?php elseif (($pembanding['lengkap'] ?? false) !== true): ?>
                        Perbandingan arah ditahan karena periode pembanding
                        (<?= e((string) ($pembanding['label'] ?? '')) ?>) belum tercakup penuh oleh data
                        (data dimulai <?= e(format_tanggal_id((string) ($pembanding['data_awal'] ?? ''), 'short')) ?>).
                    <?php else: ?>
                        Perbandingan arah ditahan karena salah satu periode belum mencapai 20 kunjungan.
                    <?php endif; ?>
                    Angka tetap ditampilkan apa adanya.
                </p>
            <?php endif; ?>
        </section>

        <!-- Tren dan profil hari -->
        <div class="grid grid-cols-1 items-start gap-space-xl xl:grid-cols-3">
            <section id="dimensi-waktu" class="flex flex-col rounded-2xl border border-border bg-card p-space-xl xl:col-span-2" aria-labelledby="judul-tren">
                <div class="flex flex-col gap-space-sm border-b border-border pb-space-lg sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 id="judul-tren" class="text-headline-sm text-foreground">Arah kunjungan</h2>
                        <p class="mt-0.5 text-label-sm text-muted-foreground">
                            <?= e($labelMode) ?> &middot; <?= e($fmt((int) $tren['total'])) ?> kunjungan
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-space-md">
                        <p class="inline-flex items-center gap-space-xs text-label-sm text-muted-foreground">
                            <span class="w-4 border-t border-dashed border-muted-foreground"></span>
                            Rata-rata <?= e($fmt((float) $tren['rata'], 1)) ?> per <?= e($labelSatuan) ?>
                        </p>
                        <?php if ((int) ($tren['sebagian'] ?? 0) > 0): ?>
                            <p class="inline-flex items-center gap-space-xs text-label-sm text-muted-foreground">
                                <span class="size-2.5 rounded-sm bg-primary/40"></span>
                                Butir belum penuh
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-space-lg w-full">
                    <?= Chart::columns($tren['series'], (float) $tren['rata'], 4, 'Grafik kunjungan ' . $periode['label']) ?>
                </div>

                <div class="mt-space-md flex flex-col gap-space-2xs border-t border-border pt-space-sm text-body-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        <?php if ($tren['puncak'] !== null): ?>
                            Puncak: <?= e($fmt((int) $tren['puncak']['value'])) ?> kunjungan pada <?= e((string) $tren['puncak']['label']) ?>
                        <?php else: ?>
                            Belum ada kunjungan pada periode ini
                        <?php endif; ?>
                        <?php if ((int) ($tren['sebagian'] ?? 0) > 0): ?>
                            <span class="block sm:inline">
                                &middot; <?= (int) $tren['sebagian'] ?> butir belum penuh tidak ikut rata-rata.
                            </span>
                        <?php endif; ?>
                    </span>
                    <span>Angka per <?= e(format_tanggal_id((string) $periode['akhir'], 'short')) ?></span>
                </div>
            </section>

            <section class="flex flex-col rounded-2xl border border-border bg-card p-space-xl" aria-labelledby="judul-hari">
                <div class="border-b border-border pb-space-md">
                    <h2 id="judul-hari" class="text-headline-sm text-foreground">Pola hari</h2>
                    <p class="mt-0.5 text-label-sm text-muted-foreground">
                        Rata-rata kunjungan per hari dalam seminggu
                    </p>
                </div>

                <div class="mt-space-lg flex flex-col gap-space-md">
                    <?php
                    $maksHari = 0.0;
                    foreach ($profil['baris'] as $hari) {
                        $maksHari = max($maksHari, (float) $hari['rata']);
                    }
                    ?>
                    <?php foreach ($profil['baris'] as $hari): ?>
                        <?php
                        $lebar = $maksHari > 0 ? (float) $hari['rata'] / $maksHari * 100 : 0;
                        $puncakHari = $profil['tertinggi'] !== null && $profil['tertinggi']['label'] === $hari['label'];
                        ?>
                        <div class="flex flex-col gap-space-2xs">
                            <div class="flex items-baseline justify-between gap-space-sm">
                                <span class="text-label-lg <?= $puncakHari ? 'font-semibold text-foreground' : 'text-muted-foreground' ?>">
                                    <?= e((string) $hari['label']) ?>
                                </span>
                                <span class="shrink-0 text-label-sm text-muted-foreground">
                                    <span class="font-mono text-code-sm text-foreground"><?= e($fmt((float) $hari['rata'], 1)) ?></span>/hari
                                    <span aria-hidden="true">&middot;</span>
                                    total <?= e($fmt((int) $hari['total'])) ?>
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full rounded-full <?= $puncakHari ? 'bg-primary' : 'bg-sage' ?>" style="width: <?= $pct($lebar, 0) ?>"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="mt-space-lg border-t border-border pt-space-md text-label-sm text-muted-foreground">
                    Rata-rata seluruh hari: <?= e($fmt((float) $profil['rata'], 1)) ?> kunjungan/hari.
                    Hari tanpa kunjungan tetap masuk penyebut.
                </p>
            </section>
        </div>

        <!-- Pareto kategori -->
            <section id="dimensi-kategori" class="rounded-2xl border border-border bg-card p-space-xl" aria-labelledby="judul-kategori">
            <div class="flex flex-col gap-space-sm border-b border-border pb-space-lg sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="judul-kategori" class="text-headline-sm text-foreground">Kategori keluhan</h2>
                    <p class="mt-0.5 text-label-sm text-muted-foreground">
                        Satu kunjungan dihitung satu kali.
                        <?php if ($adaFilter): ?>
                            Peringkat mengikuti filter aktif, jadi bisa berbeda dari rekap Laporan.
                        <?php else: ?>
                            Angka ini sama dengan rekap di halaman Laporan.
                        <?php endif; ?>
                    </p>
                </div>
                <p class="text-label-sm text-muted-foreground">
                    <?php if ($kategori['pareto80'] > 0): ?>
                        <span class="font-semibold text-foreground"><?= (int) $kategori['pareto80'] ?></span>
                        kategori teratas mencakup 80% kunjungan terkategori
                    <?php else: ?>
                        Belum cukup data untuk analisis Pareto
                    <?php endif; ?>
                </p>
            </div>

            <?php if ($kategori['baris'] === []): ?>
                <p class="py-space-lg text-center text-body-md text-muted-foreground">
                    Belum ada kunjungan yang dikategorikan pada periode ini.
                </p>
            <?php else: ?>
                <?php
                $maksKategori = (int) $kategori['baris'][0]['total'];
                // Urutan dibaca menurun per kolom (1 di kiri atas, lanjut ke bawah),
                // bukan menyamping, supaya peringkat Pareto terbaca alami.
                $separuhKategori = (int) ceil(count($kategori['baris']) / 2);
                $kolomKategori = [
                    array_slice($kategori['baris'], 0, $separuhKategori),
                    array_slice($kategori['baris'], $separuhKategori),
                ];
                ?>
                <div class="mt-space-lg grid grid-cols-1 gap-x-space-2xl gap-y-space-md lg:grid-cols-2">
                    <?php foreach ($kolomKategori as $kolom => $daftarKategori): ?>
                        <div class="flex flex-col gap-space-md">
                            <?php foreach ($daftarKategori as $offset => $satu): ?>
                                <?php
                                $index = ($kolom * $separuhKategori) + $offset;
                                $lebar = $maksKategori > 0 ? (int) $satu['total'] / $maksKategori * 100 : 0;
                                ?>
                                <div class="flex flex-col gap-space-2xs">
                                    <div class="flex items-baseline justify-between gap-space-sm">
                                        <span class="flex min-w-0 items-baseline gap-space-sm">
                                            <span class="w-5 shrink-0 font-mono text-code-sm text-muted-foreground"><?= $index + 1 ?>.</span>
                                            <span class="truncate text-label-lg text-foreground"><?= e((string) $satu['kategori']) ?></span>
                                        </span>
                                        <span class="shrink-0 text-label-sm text-muted-foreground">
                                            <span class="font-mono text-code-sm text-foreground"><?= e($fmt((int) $satu['total'])) ?></span>
                                            <span aria-hidden="true">&middot;</span>
                                            <?= e($pct((float) $satu['persen'], 0)) ?>
                                            <span aria-hidden="true">&middot;</span>
                                            kum. <?= e($pct((float) $satu['kumulatif'], 0)) ?>
                                        </span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                        <div class="h-full rounded-full <?= $index === 0 ? 'bg-primary' : 'bg-sage' ?>" style="width: <?= $lebar ?>%"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="mt-space-lg border-t border-border pt-space-md text-label-sm text-muted-foreground">
                    Persentase dibulatkan; jumlah semua baris bisa sedikit melebihi 100%.
                    Angka kumulatif adalah acuan Pareto.
                    <?php if ((int) $kategori['tanpa'] > 0): ?>
                        <span class="mt-0.5 block">
                            <?= e($fmt((int) $kategori['tanpa'])) ?> kunjungan belum dikategorikan, tidak ikut peringkat.
                            Lengkapi kategori agar tren berikutnya lebih utuh.
                        </span>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </section>

        <!-- Kelas dan kunjungan berulang -->
        <div class="grid grid-cols-1 items-start gap-space-xl lg:grid-cols-2">
            <section id="dimensi-kelas" class="rounded-2xl border border-border bg-card p-space-xl" aria-labelledby="judul-kelas">
                <div class="border-b border-border pb-space-md">
                    <h2 id="judul-kelas" class="text-headline-sm text-foreground">Kelas</h2>
                    <p class="mt-0.5 text-label-sm text-muted-foreground">
                        Kelas saat layanan terjadi, bukan kelas terkini.
                    </p>
                </div>

                <?php if ($kelas['baris'] === []): ?>
                    <p class="py-space-lg text-center text-body-md text-muted-foreground">Belum ada data kelas.</p>
                <?php else: ?>
                    <?php $maksKelas = max(1, (int) max(array_column($kelas['baris'], 'kunjungan'))); ?>
                    <!-- Kartu ringkas di ponsel: tabel tiga kolom tetap sempit. -->
                    <div class="mt-space-lg flex flex-col gap-space-md sm:hidden">
                        <?php foreach ($kelas['baris'] as $satu): ?>
                            <?php $lebar = (int) $satu['kunjungan'] / $maksKelas * 100; ?>
                            <div class="rounded-xl border border-border p-space-md">
                                <div class="flex items-baseline justify-between gap-space-sm">
                                    <p class="text-label-lg font-semibold text-foreground"><?= e((string) $satu['kelas']) ?></p>
                                    <span class="text-label-sm text-muted-foreground">
                                        <?= e($pct((float) $satu['persen'], 0)) ?> dari kunjungan
                                    </span>
                                </div>
                                <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                    <div class="h-full rounded-full bg-primary" style="width: <?= $lebar ?>%"></div>
                                </div>
                                <dl class="mt-space-sm grid grid-cols-3 gap-space-sm text-center">
                                    <div>
                                        <dt class="text-label-sm text-muted-foreground">Kunjungan</dt>
                                        <dd class="font-mono text-code-md text-foreground"><?= e($fmt((int) $satu['kunjungan'])) ?></dd>
                                    </div>
                                    <div>
                                        <dt class="text-label-sm text-muted-foreground">Siswa</dt>
                                        <dd class="font-mono text-code-md text-foreground"><?= e($fmt((int) $satu['siswa'])) ?></dd>
                                    </div>
                                    <div>
                                        <dt class="text-label-sm text-muted-foreground">Per siswa</dt>
                                        <dd class="font-mono text-code-md text-foreground"><?= e($fmt((float) $satu['per_siswa'], 1)) ?></dd>
                                    </div>
                                </dl>
                                <p class="mt-space-xs text-label-sm text-muted-foreground">
                                    <?php if ($satu['cakupan'] !== null): ?>
                                        Cakupan <?= e($pct((float) $satu['cakupan'], 0)) ?>
                                        (<?= e($fmt((int) $satu['siswa'])) ?>/<?= e($fmt((int) $satu['siswa_aktif'])) ?> siswa aktif)
                                    <?php else: ?>
                                        Jumlah siswa aktif tidak tercatat
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-space-lg hidden sm:block">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-border text-label-sm uppercase tracking-wider text-muted-foreground">
                                    <th scope="col" class="py-space-sm pr-space-sm font-semibold">Kelas</th>
                                    <th scope="col" class="px-space-sm py-space-sm text-right font-semibold">Kunjungan</th>
                                    <th scope="col" class="py-space-sm pl-space-sm text-right font-semibold">Siswa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border text-body-md">
                                <?php foreach ($kelas['baris'] as $satu): ?>
                                    <?php $lebar = (int) $satu['kunjungan'] / $maksKelas * 100; ?>
                                    <tr>
                                        <td class="py-space-md pr-space-sm">
                                            <p class="text-label-lg font-semibold text-foreground"><?= e((string) $satu['kelas']) ?></p>
                                            <div class="mt-1 flex items-center gap-space-sm">
                                                <div class="h-1.5 w-20 shrink-0 overflow-hidden rounded-full bg-muted">
                                                    <div class="h-full rounded-full bg-primary" style="width: <?= $lebar ?>%"></div>
                                                </div>
                                                <span class="text-label-sm text-muted-foreground">
                                                    <?= e($pct((float) $satu['persen'], 0)) ?> dari kunjungan
                                                </span>
                                            </div>
                                            <p class="mt-0.5 text-label-sm text-muted-foreground">
                                                <?php if ($satu['cakupan'] !== null): ?>
                                                    Cakupan <?= e($pct((float) $satu['cakupan'], 0)) ?>
                                                    (<?= e($fmt((int) $satu['siswa'])) ?>/<?= e($fmt((int) $satu['siswa_aktif'])) ?> siswa aktif)
                                                <?php else: ?>
                                                    Jumlah siswa aktif tidak tercatat
                                                <?php endif; ?>
                                            </p>
                                        </td>
                                        <td class="whitespace-nowrap px-space-sm py-space-md text-right font-mono text-code-md text-foreground"><?= e($fmt((int) $satu['kunjungan'])) ?></td>
                                        <td class="whitespace-nowrap py-space-md pl-space-sm text-right">
                                            <span class="block font-mono text-code-md text-foreground"><?= e($fmt((int) $satu['siswa'])) ?></span>
                                            <span class="block text-label-sm text-muted-foreground">
                                                <?= e($fmt((float) $satu['per_siswa'], 1)) ?> kunjungan/siswa
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-space-md text-label-sm text-muted-foreground">
                        Hanya kelas yang punya kunjungan pada periode ini. Cakupan = siswa unik
                        yang dilayani dibagi siswa aktif di kelas tersebut.
                    </p>
                <?php endif; ?>
            </section>

            <section class="rounded-2xl border border-border bg-card p-space-xl" aria-labelledby="judul-berulang">
                <div class="border-b border-border pb-space-md">
                    <h2 id="judul-berulang" class="text-headline-sm text-foreground">Kunjungan berulang</h2>
                    <p class="mt-0.5 text-label-sm text-muted-foreground">
                        Seberapa sering siswa yang sama kembali ke UKS.
                    </p>
                </div>

                <div class="mt-space-lg flex flex-col gap-space-md">
                    <?php $maksDistribusi = max(1, (int) max(array_column($berulang['distribusi'], 'jumlah'))); ?>
                    <?php foreach ($berulang['distribusi'] as $satu): ?>
                        <?php $lebar = (int) $satu['jumlah'] / $maksDistribusi * 100; ?>
                        <div class="flex flex-col gap-space-2xs">
                            <div class="flex items-baseline justify-between gap-space-sm">
                                <span class="text-label-lg text-foreground"><?= e((string) $satu['label']) ?></span>
                                <span class="text-label-sm text-muted-foreground">
                                    <span class="font-mono text-code-sm text-foreground"><?= e($fmt((int) $satu['jumlah'])) ?></span> siswa
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full rounded-full bg-sage" style="width: <?= $lebar ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-space-xl border-t border-border pt-space-lg">
                    <div class="mb-space-sm flex items-center justify-between gap-space-sm">
                        <h3 class="text-label-lg font-semibold text-foreground">Top 3 siswa</h3>
                        <span class="text-label-sm text-muted-foreground">kunjungan terbanyak</span>
                    </div>
                    <?php if ($berulang['top'] === []): ?>
                        <p class="text-label-sm text-muted-foreground">Belum ada kunjungan siswa.</p>
                    <?php else: ?>
                        <ol class="divide-y divide-border">
                            <?php foreach ($berulang['top'] as $index => $siswa): ?>
                                <li class="flex items-center gap-space-sm py-space-sm first:pt-0 last:pb-0">
                                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-muted font-mono text-code-sm font-semibold text-muted-foreground"><?= $index + 1 ?></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-label-md font-semibold text-foreground"><?= e((string) $siswa['nama']) ?></p>
                                        <p class="text-label-sm text-muted-foreground">Kelas <?= e((string) $siswa['kelas']) ?></p>
                                    </div>
                                    <span class="shrink-0 font-mono text-code-md font-semibold text-foreground"><?= e($fmt((int) $siswa['jumlah'])) ?>x</span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </div>

                <dl class="mt-space-lg grid grid-cols-2 gap-space-md border-t border-border pt-space-md">
                    <div>
                        <dt class="text-label-sm text-muted-foreground">Total siswa</dt>
                        <dd class="text-headline-sm text-foreground"><?= e($fmt((int) $berulang['unik'])) ?></dd>
                    </div>
                    <div>
                        <dt class="text-label-sm text-muted-foreground">Kunjungan terbanyak</dt>
                        <dd class="text-headline-sm text-foreground"><?= e($fmt((int) $berulang['maks'])) ?> kali</dd>
                    </div>
                </dl>
            </section>
        </div>

        <!-- Status, suhu, obat, tindakan -->
        <div class="grid grid-cols-1 items-start gap-space-xl lg:grid-cols-2">
            <section id="dimensi-status" class="rounded-2xl border border-border bg-card p-space-xl" aria-labelledby="judul-status">
                <div class="border-b border-border pb-space-md">
                    <h2 id="judul-status" class="text-headline-sm text-foreground">Status dan keparahan</h2>
                    <p class="mt-0.5 text-label-sm text-muted-foreground">
                        Status akhir pencatatan dan sebaran suhu tubuh.
                    </p>
                </div>

                <div class="mt-space-lg flex flex-col gap-space-md">
                    <?php
                    $statusBaris = [
                        ['label' => 'Di UKS', 'jumlah' => (int) $ringkas['uks'], 'kelas' => 'bg-uks-fg', 'persen' => (float) $ringkas['total'] > 0 ? (int) $ringkas['uks'] / $total * 100 : 0],
                        ['label' => 'Di kamar', 'jumlah' => (int) $ringkas['kamar'], 'kelas' => 'bg-kamar-fg', 'persen' => (float) $ringkas['persen_kamar']],
                        ['label' => 'Dirujuk', 'jumlah' => (int) $ringkas['rujuk'], 'kelas' => 'bg-rujuk-fg', 'persen' => (float) $ringkas['persen_rujuk']],
                    ];
                    ?>
                    <?php foreach ($statusBaris as $satu): ?>
                        <div class="flex flex-col gap-space-2xs">
                            <div class="flex items-baseline justify-between gap-space-sm">
                                <span class="text-label-lg text-foreground"><?= e($satu['label']) ?></span>
                                <span class="text-label-sm text-muted-foreground">
                                    <span class="font-mono text-code-sm text-foreground"><?= e($fmt((int) $satu['jumlah'])) ?></span>
                                    <span aria-hidden="true">&middot;</span>
                                    <?= e($pct((float) $satu['persen'], 0)) ?>
                                </span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full rounded-full <?= e($satu['kelas']) ?>" style="width: <?= e($pct((float) $satu['persen'], 0)) ?>"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <p class="text-label-sm text-muted-foreground">
                        Persentase dibulatkan ke bilangan bulat, jadi totalnya bisa 99–101%.
                    </p>
                </div>

                <div class="mt-space-xl border-t border-border pt-space-md">
                    <div class="flex flex-wrap items-baseline justify-between gap-space-sm">
                        <h3 class="text-label-lg font-semibold text-foreground">Suhu tubuh</h3>
                        <p class="text-label-sm text-muted-foreground">
                            <?php if ($suhu['rata'] !== null): ?>
                                Rata-rata <?= e(format_suhu($suhu['rata'])) ?> °C dari <?= e($fmt((int) $suhu['terukur'])) ?> pengukuran
                            <?php else: ?>
                                Belum ada suhu terukur
                            <?php endif; ?>
                        </p>
                    </div>

                    <?php
                    $totalSuhu = (int) array_sum(array_map(
                        static fn (array $satu): int => (int) $satu['jumlah'],
                        $suhu['baris']
                    ));
                    ?>
                    <?php if ($totalSuhu > 0): ?>
                        <div class="mt-space-md" role="img" aria-label="Komposisi suhu tubuh dari <?= e($fmt($totalSuhu)) ?> kunjungan">
                            <div class="flex h-3 w-full overflow-hidden rounded-full bg-muted">
                                <?php foreach ($suhu['baris'] as $satu): ?>
                                    <?php if ((int) $satu['jumlah'] <= 0) { continue; } ?>
                                    <div class="<?= e((string) $satu['kelas']) ?> h-full"
                                         style="width: <?= (int) $satu['jumlah'] / $totalSuhu * 100 ?>%"
                                         title="<?= e((string) $satu['label'] . ': ' . $fmt((int) $satu['jumlah']) . ' kunjungan') ?>"></div>
                                <?php endforeach; ?>
                            </div>

                            <dl class="mt-space-md grid grid-cols-2 gap-x-space-lg gap-y-space-sm sm:grid-cols-4">
                                <?php foreach ($suhu['baris'] as $satu): ?>
                                    <div class="flex min-w-0 flex-col gap-0.5">
                                        <dt class="flex items-center gap-space-xs text-label-sm text-muted-foreground">
                                            <span class="size-2 shrink-0 rounded-full <?= e((string) $satu['kelas']) ?>"></span>
                                            <span class="truncate"><?= e((string) $satu['label']) ?></span>
                                        </dt>
                                        <dd class="font-mono text-code-md text-foreground">
                                            <?= e($fmt((int) $satu['jumlah'])) ?>
                                            <span class="font-sans text-label-sm text-muted-foreground">
                                                (<?= e($pct($totalSuhu > 0 ? (int) $satu['jumlah'] / $totalSuhu * 100 : 0, 0)) ?>)
                                            </span>
                                        </dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                            <p class="mt-space-xs text-label-sm text-muted-foreground">
                                Porsi dihitung dari seluruh kunjungan, termasuk yang suhunya tidak diukur.
                            </p>
                        </div>
                    <?php else: ?>
                        <p class="mt-space-md text-body-sm text-muted-foreground">Belum ada data suhu.</p>
                    <?php endif; ?>

                    <p class="mt-space-sm text-label-sm text-muted-foreground">
                        Ambang: &lt; 37,5 normal; 37,5-37,9 perlu perhatian; &ge; 38,0 demam.
                        Rata-rata hanya dihitung dari kunjungan yang suhunya terisi.
                    </p>
                </div>
            </section>

            <section class="rounded-2xl border border-border bg-card p-space-xl" aria-labelledby="judul-pemakaian">
                <div class="border-b border-border pb-space-md">
                    <h2 id="judul-pemakaian" class="text-headline-sm text-foreground">Obat dan tindakan</h2>
                    <p class="mt-0.5 text-label-sm text-muted-foreground">
                        Persentase dihitung dari seluruh kunjungan sah, bukan dari jumlah pemberian.
                    </p>
                </div>

                <div class="mt-space-lg grid grid-cols-1 gap-space-xl sm:grid-cols-2">
                    <?php foreach ([
                        ['judul' => 'Obat', 'data' => $obat, 'ikon' => 'pill'],
                        ['judul' => 'Tindakan', 'data' => $tindakan, 'ikon' => 'medical'],
                    ] as $blok): ?>
                        <div class="flex flex-col gap-space-sm">
                            <h3 class="flex items-center gap-space-xs text-label-lg font-semibold text-foreground">
                                <?= icon($blok['ikon'], 'size-4') ?>
                                <?= e($blok['judul']) ?>
                            </h3>

                            <?php if ($blok['data']['baris'] === []): ?>
                                <p class="text-body-sm text-muted-foreground">Belum ada pemakaian tercatat.</p>
                            <?php else: ?>
                                <?php $maksPemakaian = max(1, (int) max(array_column($blok['data']['baris'], 'jumlah'))); ?>
                                <div class="flex flex-col gap-space-sm">
                                    <?php foreach ($blok['data']['baris'] as $satu): ?>
                                        <?php $lebar = (int) $satu['jumlah'] / $maksPemakaian * 100; ?>
                                        <div class="flex flex-col gap-space-2xs">
                                            <div class="flex items-baseline justify-between gap-space-xs">
                                                <span class="truncate text-label-md text-foreground"><?= e((string) $satu['nama']) ?></span>
                                                <span class="shrink-0 text-label-sm text-muted-foreground">
                                                    <span class="font-mono text-code-sm text-foreground"><?= e($fmt((int) $satu['jumlah'])) ?></span>
                                                    <span aria-hidden="true">&middot;</span>
                                                    <?= e($pct((float) $satu['persen'], 0)) ?>
                                                </span>
                                            </div>
                                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                                <div class="h-full rounded-full bg-primary" style="width: <?= $lebar ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="mt-space-lg border-t border-border pt-space-md text-label-sm text-muted-foreground">
                    Total pemberian: <?= e($fmt((int) $obat['total'])) ?> obat dan <?= e($fmt((int) $tindakan['total'])) ?> tindakan.
                    Satu kunjungan bisa memakai lebih dari satu obat/tindakan.
                </p>
            </section>
        </div>

        <!-- Mutu data -->
        <section id="mutu" class="overflow-hidden rounded-2xl border border-border bg-card" aria-labelledby="judul-mutu">
            <div class="flex flex-col gap-space-sm border-b border-border px-space-xl py-space-lg sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="judul-mutu" class="text-headline-sm text-foreground">Mutu data</h2>
                    <p class="mt-0.5 text-label-sm text-muted-foreground">
                        Celah pencatatan yang membatasi ketajaman analisis.
                    </p>
                </div>
                <p class="text-label-sm text-muted-foreground">
                    <?php if ((int) $mutu['jumlah_masalah'] === 0): ?>
                        Tidak ada masalah tercatat pada periode ini
                    <?php else: ?>
                        <span class="font-semibold text-foreground"><?= (int) $mutu['jumlah_masalah'] ?></span> hal perlu perhatian
                    <?php endif; ?>
                </p>
            </div>

            <!-- Daftar untuk layar kecil: tabel empat kolom tidak terbaca di ponsel. -->
            <ul class="divide-y divide-border md:hidden">
                <?php foreach ($mutu['baris'] as $satu): ?>
                    <?php
                    $kosong = (int) $satu['jumlah'] === 0;
                    $warna = match ($satu['nada']) {
                        'rujuk' => 'bg-rujuk-fg',
                        'kamar' => 'bg-kamar-fg',
                        default => 'bg-muted-foreground',
                    };
                    ?>
                    <li class="flex flex-col gap-space-2xs px-space-lg py-space-md <?= $kosong ? 'opacity-60' : '' ?>">
                        <div class="flex items-start justify-between gap-space-sm">
                            <span class="inline-flex items-center gap-space-xs text-label-lg font-medium <?= $kosong ? 'text-muted-foreground' : 'text-foreground' ?>">
                                <span class="size-1.5 shrink-0 rounded-full <?= e($warna) ?>"></span>
                                <?= e((string) $satu['label']) ?>
                            </span>
                            <span class="shrink-0 text-right">
                                <span class="block font-mono text-code-md <?= $kosong ? 'text-muted-foreground' : 'text-foreground' ?>"><?= e($fmt((int) $satu['jumlah'])) ?></span>
                                <span class="block text-label-sm text-muted-foreground"><?= e($pct((float) $satu['persen'], 1)) ?> porsi</span>
                            </span>
                        </div>
                        <p class="text-body-sm text-muted-foreground"><?= e((string) $satu['saran']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="hidden overflow-x-auto md:block">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Temuan</th>
                            <th scope="col" class="px-space-md py-space-md text-right font-semibold">Jumlah</th>
                            <th scope="col" class="px-space-md py-space-md text-right font-semibold">Porsi</th>
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Saran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border text-body-md">
                        <?php foreach ($mutu['baris'] as $satu): ?>
                            <?php
                            $kosong = (int) $satu['jumlah'] === 0;
                            $warna = match ($satu['nada']) {
                                'rujuk' => 'bg-rujuk-fg',
                                'kamar' => 'bg-kamar-fg',
                                default => 'bg-muted-foreground',
                            };
                            ?>
                            <tr class="transition-colors hover:bg-muted/50 <?= $kosong ? 'opacity-60' : '' ?>">
                                <td class="whitespace-nowrap px-space-xl py-space-md">
                                    <span class="inline-flex items-center gap-space-xs font-medium <?= $kosong ? 'text-muted-foreground' : 'text-foreground' ?>">
                                        <span class="size-1.5 shrink-0 rounded-full <?= e($warna) ?>"></span>
                                        <?= e((string) $satu['label']) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-md <?= $kosong ? 'text-muted-foreground' : 'text-foreground' ?>"><?= e($fmt((int) $satu['jumlah'])) ?></td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-right text-label-md text-muted-foreground"><?= e($pct((float) $satu['persen'], 1)) ?></td>
                                <td class="px-space-xl py-space-md text-body-sm text-muted-foreground"><?= e((string) $satu['saran']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="border-t border-border px-space-xl py-space-md text-label-sm text-muted-foreground">
                Porsi = jumlah temuan dibagi kunjungan sah pada periode ini.
                Baris <em>Dibatalkan (void)</em> memakai penyebut kunjungan sah + void.
                Angka 0 berarti tidak ada temuan, bukan data hilang.
            </p>
        </section>

        <!-- Metodologi -->
        <section class="rounded-2xl border border-border bg-muted/30 p-space-xl" aria-labelledby="judul-metodologi">
            <div class="flex flex-col gap-space-xs">
                <h2 id="judul-metodologi" class="text-headline-sm text-foreground">Cara membaca angka ini</h2>
                <p class="max-w-3xl text-label-sm text-muted-foreground">
                    Definisi singkat agar kesimpulan tidak ditafsirkan melebihi datanya.
                </p>
            </div>

            <dl class="mt-space-lg grid grid-cols-1 gap-space-lg md:grid-cols-2 xl:grid-cols-3">
                <div>
                    <dt class="text-label-lg font-semibold text-foreground">Layanan sah</dt>
                    <dd class="mt-1 text-body-sm text-muted-foreground">
                        Hanya kunjungan yang tidak dibatalkan (<em>void = 0</em>) yang dihitung.
                        Pembatalan hanya muncul di Mutu data.
                    </dd>
                </div>
                <div>
                    <dt class="text-label-lg font-semibold text-foreground">Tanggal layanan</dt>
                    <dd class="mt-1 text-body-sm text-muted-foreground">
                        Semua tren memakai tanggal layanan, bukan waktu input. Kunjungan
                        susulan yang diinput belakangan tetap masuk ke tanggal kejadiannya.
                    </dd>
                </div>
                <div>
                    <dt class="text-label-lg font-semibold text-foreground">Pembanding</dt>
                    <dd class="mt-1 text-body-sm text-muted-foreground">
                        Pembanding adalah periode sejenis tepat sebelumnya: bulan sebelumnya,
                        semester sebelumnya, atau tahun sebelumnya. Bila periode ini masih
                        berjalan atau rentang pembanding belum tercakup penuh oleh data,
                        arah tren ditahan.
                    </dd>
                </div>
                <div>
                    <dt class="text-label-lg font-semibold text-foreground">Batas semester</dt>
                    <dd class="mt-1 text-body-sm text-muted-foreground">
                        Semester Ganjil Juli-Desember, Genap Januari-Juni. Tahun ajaran
                        ditulis <span class="whitespace-nowrap">2026/2027</span>. Periode
                        berjalan dipotong sampai hari ini dan ditandai <em>berjalan</em>.
                    </dd>
                </div>
                <div>
                    <dt class="text-label-lg font-semibold text-foreground">Ambang sampel</dt>
                    <dd class="mt-1 text-body-sm text-muted-foreground">
                        Di bawah 20 kunjungan, arah dan persentase tidak disimpulkan.
                        Halaman menampilkan &ldquo;data belum cukup&rdquo; agar angka kecil
                        tidak terbaca sebagai pola.
                    </dd>
                </div>
                <div>
                    <dt class="text-label-lg font-semibold text-foreground">Dimensi yang ada</dt>
                    <dd class="mt-1 text-body-sm text-muted-foreground">
                        Hanya kategori, kelas saat layanan, status, suhu, obat, dan tindakan.
                        Jenis kelamin, usia, dan jam kunjungan tidak dicatat, jadi tidak
                        ditampilkan.
                    </dd>
                </div>
                <div>
                    <dt class="text-label-lg font-semibold text-foreground">Konsistensi Laporan</dt>
                    <dd class="mt-1 text-body-sm text-muted-foreground">
                        Tanpa filter, angka kategori sama dengan rekap di halaman Laporan.
                        Dengan filter, angkanya adalah subset dan bisa berbeda.
                    </dd>
                </div>
            </dl>

            <?php if ($data['demo']): ?>
                <p class="mt-space-lg border-t border-border pt-space-md text-label-sm text-muted-foreground">
                    Badge <strong class="text-foreground">Data demo</strong> menandai data contoh
                    untuk mencoba halaman ini. Tanggal layanan demo bisa mendahului mulai
                    pencatatan digital, jadi riwayat awal bukan rekaman asli.
                </p>
            <?php endif; ?>
        </section>

    <?php endif; ?>
</div>
