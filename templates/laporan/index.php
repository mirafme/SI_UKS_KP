<?php
/** @var array<string,mixed> $periode */
/** @var array<string,int> $ringkas */
/** @var array<string,array{total:int,uks:int,kamar:int,rujuk:int}> $rekap */
/** @var list<array{kategori:string,total:int}> $kategori */
/** @var array<string,mixed>|null $rinci */
/** @var bool $boleh_unduh */
/** @var list<string> $tahun */
/** @var string|null $tanggal_laporan */
/** @var array<string,mixed>|null $laporan_harian */
$boleh_unduh = $boleh_unduh ?? Auth::isKepala();
$rekap       = $rekap ?? [];
$kategori    = $kategori ?? [];
$rinci       = $rinci ?? null;
$tahun       = $tahun ?? [];
$tanggal_laporan = $tanggal_laporan ?? null;
$laporan_harian  = $laporan_harian ?? null;

$mode  = (string) $periode['mode'];
$nilai = (string) $periode['nilai'];

$tautanExcel = base_url('laporan/excel?periode=' . urlencode($nilai));
$tautanCsv   = base_url('laporan/csv?periode=' . urlencode($nilai));
$tautanStar  = base_url('laporan/csv-star?periode=' . urlencode($nilai));

$labelMode = ['harian' => 'Harian', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'][$mode] ?? 'Tahunan';

// Tautan pemilih mode: kalau mode itu sedang aktif, nilai periode dipertahankan.
$tautanMode = [
    'harian'  => base_url('laporan?periode=' . urlencode($mode === 'harian' ? $nilai : date('Y-m-d'))),
    'bulanan' => base_url('laporan?periode=' . urlencode($mode === 'bulanan' ? $nilai : date('Y-m'))),
    'tahunan' => base_url('laporan?periode=' . urlencode($mode === 'tahunan' ? $nilai : date('Y'))),
];

$kartuRingkas = [
    ['label' => 'Kunjungan',  'nilai' => (int) $ringkas['total']],
    ['label' => 'Di UKS',     'nilai' => (int) $ringkas['uks']],
    ['label' => 'Di kamar',   'nilai' => (int) $ringkas['kamar']],
    ['label' => 'Dirujuk',    'nilai' => (int) $ringkas['rujuk']],
];

// --- Peringkat kategori keluhan ---
$maksKategori = 0;

foreach ($kategori as $k) {
    $maksKategori = max($maksKategori, (int) $k['total']);
}

// --- Data khusus tampilan tahunan: rekap 12 bulan dengan batang sederhana ---
$bulanTahun = [];
$maksBulan  = 0;

if ($mode === 'tahunan') {
    [$panjang] = nama_bulan();
    $tahunInt  = (int) $nilai;

    for ($b = 1; $b <= 12; $b++) {
        $kunci = sprintf('%04d-%02d', $tahunInt, $b);
        $baris = $rekap[$kunci] ?? ['total' => 0, 'uks' => 0, 'kamar' => 0, 'rujuk' => 0];
        $baris['bulan'] = $panjang[$b - 1];
        $bulanTahun[]   = $baris;
        $maksBulan      = max($maksBulan, (int) $baris['total']);
    }
}
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col justify-between gap-space-lg md:flex-row md:items-end">
        <div class="flex flex-col">
            <h1 class="text-headline-lg tracking-tight text-foreground">Laporan</h1>
            <p class="mt-space-2xs text-body-md text-muted-foreground">
                Rekap layanan UKS per hari, per bulan, atau per tahun.
            </p>
        </div>

        <?php if ($boleh_unduh): ?>
            <div class="flex flex-col gap-space-2xs">
                <span class="text-label-sm font-medium text-muted-foreground">Unduh berkas</span>
                <div class="flex flex-wrap items-center gap-space-sm">
                    <a
                        href="<?= e($tautanExcel) ?>"
                        class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover"
                    >
                        <?= icon('download', 'size-[18px]') ?>
                        Excel <?= e($labelMode) ?>
                    </a>
                    <a
                        href="<?= e($tautanCsv) ?>"
                        class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors duration-200 hover:bg-muted"
                    >
                        <?= icon('download', 'size-[18px]') ?>
                        CSV analitik
                    </a>
                    <a
                        href="<?= e($tautanStar) ?>"
                        class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors duration-200 hover:bg-muted"
                    >
                        <?= icon('download', 'size-[18px]') ?>
                        CSV Star Schema
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($laporan_harian !== null && $tanggal_laporan !== null): ?>
        <?php
        $sudahSubmit = (string) $laporan_harian['status'] === 'submitted';
        $jumlah      = (int) $laporan_harian['jumlah'];
        $labelSubmit = $tanggal_laporan === date('Y-m-d')
            ? 'Submit laporan hari ini'
            : 'Submit laporan ' . format_tanggal_id($tanggal_laporan, 'singkat');
        ?>
        <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card" aria-labelledby="judul-laporan-harian">
            <div class="flex flex-col gap-space-lg lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0">
                    <h2 id="judul-laporan-harian" class="text-headline-sm text-foreground">Laporan Kerja Harian</h2>
                    <p class="mt-space-2xs text-body-sm text-muted-foreground">
                        <?= e(format_tanggal_id($tanggal_laporan)) ?> &middot; ringkasan diambil otomatis dari layanan yang Anda catat.
                    </p>
                    <div class="mt-space-lg grid grid-cols-2 gap-space-md sm:grid-cols-3">
                        <div class="rounded-xl border border-border bg-muted/40 p-space-md">
                            <span class="block text-label-sm text-muted-foreground">Kunjungan</span>
                            <span class="mt-space-2xs block text-headline-md text-foreground"><?= $jumlah ?></span>
                        </div>
                        <div class="rounded-xl border border-border bg-muted/40 p-space-md">
                            <span class="block text-label-sm text-muted-foreground">Status</span>
                            <span class="mt-space-2xs block text-label-lg <?= $sudahSubmit ? 'text-primary' : 'text-belum-fg' ?>">
                                <?= $sudahSubmit ? 'Sudah disubmit' : 'Draf' ?>
                            </span>
                        </div>
                        <div class="rounded-xl border border-border bg-muted/40 p-space-md">
                            <span class="block text-label-sm text-muted-foreground">Presensi pulang</span>
                            <span class="mt-space-2xs block text-label-lg text-foreground">
                                <?= $sudahSubmit ? 'Terbuka' : 'Terkunci' ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="w-full shrink-0 lg:w-80">
                    <?php if ($sudahSubmit): ?>
                        <div class="rounded-xl border border-border bg-muted/40 p-space-md text-body-sm text-muted-foreground">
                            <?= icon('check-circle', 'size-5') ?>
                            <span class="mt-space-xs block">
                                Laporan dikonfirmasi <?= e(format_jam((string) $laporan_harian['submitted_at'])) ?>.
                                Presensi pulang sudah terbuka.
                            </span>
                        </div>
                    <?php else: ?>
                        <form method="post" action="<?= e(base_url('laporan/submit')) ?>" class="flex flex-col gap-space-md">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="tanggal" value="<?= e($tanggal_laporan) ?>">
                            <?php if ($jumlah === 0): ?>
                                <label class="flex items-start gap-space-sm text-body-md text-foreground">
                                    <input
                                        type="checkbox"
                                        name="nihil"
                                        value="1"
                                        required
                                        class="mt-0.5 size-4 rounded border-input text-primary focus:ring-primary"
                                    >
                                    <span>Tidak ada kunjungan UKS pada tanggal ini. Saya konfirmasi laporan nihil.</span>
                                </label>
                            <?php endif; ?>
                            <label class="flex flex-col gap-space-2xs">
                                <span class="text-label-sm font-medium text-muted-foreground">Catatan (opsional)</span>
                                <textarea
                                    name="catatan"
                                    rows="2"
                                    maxlength="1000"
                                    class="w-full rounded-[10px] border border-input bg-card p-space-md text-body-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                                    placeholder="Tambahkan catatan bila perlu"
                                ><?= e((string) ($laporan_harian['catatan'] ?? '')) ?></textarea>
                            </label>
                            <button
                                type="submit"
                                class="inline-flex h-[42px] items-center justify-center gap-space-sm rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
                            >
                                <?= icon('clipboard-check', 'size-[18px]') ?>
                                <span><?= e($labelSubmit) ?></span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($jumlah > 0): ?>
                <div class="mt-space-xl overflow-x-auto">
                    <table class="w-full min-w-[540px] border-collapse text-left text-body-md">
                        <thead>
                            <tr class="border-b border-border text-label-sm uppercase tracking-wide text-muted-foreground">
                                <th class="py-space-sm pr-space-md font-medium">Siswa</th>
                                <th class="py-space-sm pr-space-md font-medium">Kelas</th>
                                <th class="py-space-sm pr-space-md font-medium">Keluhan</th>
                                <th class="py-space-sm pr-space-md font-medium">Suhu</th>
                                <th class="py-space-sm font-medium">Tindak lanjut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($laporan_harian['baris'] as $baris): ?>
                                <tr class="border-b border-border/70 last:border-0">
                                    <td class="py-space-sm pr-space-md text-foreground"><?= e((string) $baris['siswa']) ?></td>
                                    <td class="py-space-sm pr-space-md text-muted-foreground"><?= e((string) $baris['kelas']) ?></td>
                                    <td class="py-space-sm pr-space-md text-muted-foreground"><?= e((string) ($baris['kategori'] ?? $baris['keluhan'] ?? '-')) ?></td>
                                    <td class="py-space-sm pr-space-md text-muted-foreground"><?= e(format_suhu($baris['suhu'], '-')) ?></td>
                                    <td class="py-space-sm text-muted-foreground"><?= e(status_label((string) $baris['status'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="mt-space-lg rounded-xl bg-muted/40 p-space-md text-body-md text-muted-foreground">
                    Belum ada kunjungan tercatat untuk tanggal ini.
                </p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- Pemilih periode -->
    <div class="flex flex-col gap-space-lg rounded-2xl border border-border bg-card p-space-lg shadow-card md:flex-row md:items-end md:justify-between">
        <div class="flex flex-col gap-space-2xs">
            <span class="text-label-sm font-medium text-muted-foreground">Jenis periode</span>
            <div class="inline-flex rounded-[10px] border border-border bg-muted p-0.5" role="group" aria-label="Jenis periode">
                <?php foreach (['harian' => 'Harian', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'] as $kunci => $label): ?>
                    <?php $aktif = $kunci === $mode; ?>
                    <a
                        href="<?= e($tautanMode[$kunci]) ?>"
                        class="inline-flex h-9 items-center rounded-[8px] px-space-lg text-label-lg font-semibold transition-colors duration-200 <?= $aktif ? 'bg-card text-primary shadow-card' : 'text-muted-foreground hover:text-foreground' ?>"
                        <?= $aktif ? 'aria-current="true"' : '' ?>
                    ><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <form method="get" action="<?= e(base_url('laporan')) ?>" class="flex flex-col gap-space-2xs">
            <?php if ($mode === 'harian'): ?>
                <label for="periode" class="text-label-sm font-medium text-muted-foreground">Tanggal layanan</label>
                <div class="flex items-center gap-space-sm">
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-space-md text-muted-foreground">
                            <?= icon('calendar', 'size-5') ?>
                        </span>
                        <input
                            id="periode"
                            name="periode"
                            type="date"
                            value="<?= e($nilai) ?>"
                            class="h-[42px] rounded-[10px] border border-input bg-card pl-10 pr-space-md text-body-md text-foreground outline-none transition-all focus:border-primary focus:ring-1 focus:ring-primary"
                        >
                    </div>
                    <button type="submit" class="inline-flex h-[42px] items-center rounded-[10px] border border-border bg-muted px-space-lg text-label-lg font-semibold text-primary transition-colors duration-200 hover:bg-accent">
                        Tampilkan
                    </button>
                </div>

            <?php elseif ($mode === 'bulanan'): ?>
                <label for="periode" class="text-label-sm font-medium text-muted-foreground">Bulan layanan</label>
                <div class="flex items-center gap-space-sm">
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-space-md text-muted-foreground">
                            <?= icon('calendar', 'size-5') ?>
                        </span>
                        <input
                            id="periode"
                            name="periode"
                            type="month"
                            value="<?= e($nilai) ?>"
                            class="h-[42px] rounded-[10px] border border-input bg-card pl-10 pr-space-md text-body-md text-foreground outline-none transition-all focus:border-primary focus:ring-1 focus:ring-primary"
                        >
                    </div>
                    <button type="submit" class="inline-flex h-[42px] items-center rounded-[10px] border border-border bg-muted px-space-lg text-label-lg font-semibold text-primary transition-colors hover:bg-accent">
                        Tampilkan
                    </button>
                </div>

            <?php else: ?>
                <?php
                // Tahun dari URL mungkin belum punya data, jadi belum ada di
                // daftar pilihan. Tetap masukkan supaya pilihannya cocok
                // dengan periode yang sedang ditampilkan.
                if (!in_array($nilai, $tahun, true)) {
                    $tahun[] = $nilai;
                    rsort($tahun);
                }
                ?>
                <label for="periode" class="text-label-sm font-medium text-muted-foreground">Tahun layanan</label>
                <div class="flex items-center gap-space-sm">
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-space-md text-muted-foreground">
                            <?= icon('calendar', 'size-5') ?>
                        </span>
                        <select
                            id="periode"
                            name="periode"
                            class="h-[42px] rounded-[10px] border border-input bg-card pl-10 pr-space-md text-body-md text-foreground outline-none transition-all focus:border-primary focus:ring-1 focus:ring-primary"
                        >
                            <?php foreach ($tahun as $t): ?>
                                <option value="<?= e($t) ?>" <?= $t === $nilai ? 'selected' : '' ?>><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="inline-flex h-[42px] items-center rounded-[10px] border border-border bg-muted px-space-lg text-label-lg font-semibold text-primary transition-colors duration-200 hover:bg-accent">
                        Tampilkan
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!$boleh_unduh): ?>
        <p class="flex items-start gap-space-sm rounded-[10px] border border-border bg-muted px-space-md py-space-sm text-body-md text-muted-foreground">
            <?= icon('alert', 'mt-0.5 size-4 shrink-0') ?>
            <span>Hanya Kepala UKS yang dapat mengunduh berkas laporan. Anda tetap dapat melihat pratinjaunya di bawah.</span>
        </p>
    <?php endif; ?>

    <!-- Ringkasan -->
    <div class="grid grid-cols-2 gap-space-md sm:grid-cols-4">
        <?php foreach ($kartuRingkas as $kartu): ?>
            <div class="rounded-2xl border border-border bg-card p-space-lg shadow-card transition-all duration-200 hover:-translate-y-0.5 hover:shadow-soft">
                <p class="text-label-sm uppercase tracking-wide text-muted-foreground"><?= e($kartu['label']) ?></p>
                <p class="mt-space-2xs text-headline-lg tracking-tight text-foreground"><?= (int) $kartu['nilai'] ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ((int) $ringkas['belum'] > 0): ?>
        <p class="flex items-start gap-space-sm rounded-[10px] border border-dashed border-belum-line bg-belum-bg px-space-md py-space-sm text-body-md text-belum-fg">
            <?= icon('clipboard-check', 'mt-0.5 size-4 shrink-0') ?>
            <span><?= (int) $ringkas['belum'] ?> baris berasal dari siswa yang datanya belum diverifikasi Kepala UKS.</span>
        </p>
    <?php endif; ?>

    <?php if ($kategori !== []): ?>
        <!-- Peringkat kategori keluhan: inti analisis trend -->
        <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
            <div class="flex flex-col gap-space-xs border-b border-border px-space-xl py-space-lg sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-headline-sm text-foreground">Kategori keluhan</h2>
                    <p class="text-label-sm text-muted-foreground"><?= e(periode_rentang_teks($periode)) ?></p>
                </div>
                <p class="text-label-sm text-muted-foreground">Satu kunjungan dihitung satu kali.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Kategori</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Sebaran</th>
                            <th scope="col" class="px-space-xl py-space-md text-right font-semibold">Kunjungan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border text-body-md">
                        <?php foreach ($kategori as $k): ?>
                            <?php
                            $total = (int) $k['total'];
                            $lebar = $maksKategori > 0 ? (int) round($total / $maksKategori * 100) : 0;
                            $tanpaKategori = $k['kategori'] === Laporan::TANPA_KATEGORI;
                            ?>
                            <tr class="transition-colors duration-200 hover:bg-muted/50">
                                <td class="whitespace-nowrap px-space-xl py-space-md font-medium <?= $tanpaKategori ? 'text-muted-foreground italic' : 'text-foreground' ?>">
                                    <?= e($k['kategori']) ?>
                                </td>
                                <td class="px-space-md py-space-md">
                                    <div class="h-2 w-full min-w-[80px] overflow-hidden rounded-full bg-muted">
                                        <div class="h-full rounded-full <?= $tanpaKategori ? 'bg-sage' : 'bg-primary' ?>" style="width: <?= $lebar ?>%"></div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-space-xl py-space-md text-right font-mono text-code-sm text-foreground"><?= $total ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($mode === 'tahunan'): ?>
        <!-- Rekap per bulan -->
        <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
            <div class="flex flex-col gap-space-xs border-b border-border px-space-xl py-space-lg sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-headline-sm text-foreground">Rekap per bulan</h2>
                    <p class="text-label-sm text-muted-foreground"><?= e(periode_rentang_teks($periode)) ?></p>
                </div>
                <p class="text-label-sm text-muted-foreground">
                    <?php if ((int) $ringkas['total'] === 0): ?>
                        Belum ada layanan pada periode ini.
                    <?php else: ?>
                        Daftar rinci tersedia di berkas unduhan.
                    <?php endif; ?>
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Bulan</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Sebaran</th>
                            <th scope="col" class="px-space-md py-space-md text-right font-semibold">Kunjungan</th>
                            <th scope="col" class="px-space-md py-space-md text-right font-semibold">Di UKS</th>
                            <th scope="col" class="px-space-md py-space-md text-right font-semibold">Di kamar</th>
                            <th scope="col" class="px-space-xl py-space-md text-right font-semibold">Dirujuk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border text-body-md">
                        <?php foreach ($bulanTahun as $b): ?>
                            <?php
                            $total = (int) $b['total'];
                            $lebar = $maksBulan > 0 ? (int) round($total / $maksBulan * 100) : 0;
                            ?>
                            <tr class="transition-colors duration-200 hover:bg-muted/50">
                                <td class="whitespace-nowrap px-space-xl py-space-md font-medium text-foreground"><?= e((string) $b['bulan']) ?></td>
                                <td class="px-space-md py-space-md">
                                    <div class="h-2 w-full min-w-[80px] overflow-hidden rounded-full bg-muted">
                                        <div class="h-full rounded-full bg-primary" style="width: <?= $lebar ?>%"></div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-sm text-foreground"><?= $total ?></td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-sm text-muted-foreground"><?= (int) $b['uks'] ?></td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-sm text-muted-foreground"><?= (int) $b['kamar'] ?></td>
                                <td class="whitespace-nowrap px-space-xl py-space-md text-right font-mono text-code-sm text-muted-foreground"><?= (int) $b['rujuk'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-border bg-muted/60 text-label-lg font-semibold text-foreground">
                            <td class="px-space-xl py-space-md">Jumlah</td>
                            <td class="px-space-md py-space-md"></td>
                            <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-sm"><?= (int) $ringkas['total'] ?></td>
                            <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-sm"><?= (int) $ringkas['uks'] ?></td>
                            <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-sm"><?= (int) $ringkas['kamar'] ?></td>
                            <td class="whitespace-nowrap px-space-xl py-space-md text-right font-mono text-code-sm"><?= (int) $ringkas['rujuk'] ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    <?php else: ?>
        <?php
        $kolomObat     = (int) $rinci['kolom_obat'];
        $kolomTindakan = (int) $rinci['kolom_tindakan'];
        $totalKolom    = 8 + $kolomObat + $kolomTindakan;
        $jumlah        = count($rinci['layanan']);
        ?>
        <!-- Daftar rinci -->
        <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
            <div class="flex flex-col gap-space-sm border-b border-border px-space-xl py-space-lg sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-headline-sm text-foreground"><?= e(periode_rentang_teks($periode)) ?></h2>
                    <p class="text-label-sm text-muted-foreground"><?= $jumlah ?> kunjungan</p>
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
                            <th scope="col" class="px-space-md py-space-md font-semibold">Nama</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Kelas</th>
                            <th scope="col" class="px-space-md py-space-md text-right font-semibold">Suhu</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Keluhan</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Kategori</th>
                            <?php for ($i = 1; $i <= $kolomObat; $i++): ?>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Obat <?= $i ?></th>
                            <?php endfor; ?>
                            <?php for ($i = 1; $i <= $kolomTindakan; $i++): ?>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Tindakan <?= $i ?></th>
                            <?php endfor; ?>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Status</th>
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border text-body-md">
                        <?php if ($rinci['layanan'] === []): ?>
                            <tr>
                                <td colspan="<?= $totalKolom ?>" class="px-space-xl py-10 text-center text-body-md text-muted-foreground">
                                    Tidak ada layanan yang tercatat pada periode ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rinci['layanan'] as $baris): ?>
                                <tr class="transition-colors hover:bg-muted/50">
                                    <td class="whitespace-nowrap px-space-xl py-space-md text-body-sm text-muted-foreground">
                                        <?= e(format_tanggal_id((string) $baris['tanggal_layanan'], 'short')) ?>
                                    </td>
                                    <td class="whitespace-nowrap px-space-md py-space-md font-medium text-foreground">
                                        <?= e((string) $baris['nama']) ?>
                                        <?php if ((int) $baris['terverifikasi'] !== 1): ?>
                                            <?= verify_chip() ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="whitespace-nowrap px-space-md py-space-md text-label-md text-muted-foreground"><?= e((string) $baris['kelas']) ?></td>
                                    <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-md <?= suhu_kelas($baris['suhu']) ?>"><?= e(format_suhu($baris['suhu'])) ?></td>
                                    <td class="max-w-xs truncate px-space-md py-space-md text-muted-foreground">
                                        <?= e(trim((string) ($baris['keluhan'] ?? '')) !== '' ? (string) $baris['keluhan'] : '-') ?>
                                    </td>
                                    <td class="whitespace-nowrap px-space-md py-space-md">
                                        <?php if (trim((string) ($baris['kategori'] ?? '')) !== ''): ?>
                                            <span class="inline-flex items-center rounded-full border border-border bg-accent px-space-sm py-0.5 text-label-sm font-medium text-primary">
                                                <?= e((string) $baris['kategori']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted-foreground">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php for ($i = 0; $i < $kolomObat; $i++): ?>
                                        <td class="whitespace-nowrap px-space-md py-space-md text-muted-foreground"><?= e($baris['obat'][$i] ?? '-') ?></td>
                                    <?php endfor; ?>
                                    <?php for ($i = 0; $i < $kolomTindakan; $i++): ?>
                                        <td class="whitespace-nowrap px-space-md py-space-md text-muted-foreground"><?= e($baris['tindakan'][$i] ?? '-') ?></td>
                                    <?php endfor; ?>
                                    <td class="whitespace-nowrap px-space-md py-space-md"><?= status_chip((string) $baris['status']) ?></td>
                                    <td class="max-w-xs truncate px-space-xl py-space-md text-muted-foreground">
                                        <?= e(trim((string) ($baris['keterangan_tindak_lanjut'] ?? '')) !== '' ? (string) $baris['keterangan_tindak_lanjut'] : '-') ?>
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
