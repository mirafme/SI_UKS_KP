<?php
/** @var string $tanggal */
/** @var array<string,mixed> $status */
/** @var array<string,mixed> $ringkasan */
/** @var array{mulai:?string,selesai:?string} $shift */
?>

<div class="flex flex-col gap-space-xl">
    <div class="flex flex-col justify-between gap-space-lg md:flex-row md:items-center">
        <div>
            <h1 class="text-headline-lg tracking-tight text-foreground">Presensi Kerja UKS</h1>
            <p class="mt-space-2xs text-body-md text-muted-foreground">
                <?= e(format_tanggal_id($tanggal)) ?> &middot; mekanisme kontrol pelaporan harian.
            </p>
        </div>
        <a
            href="<?= e(base_url('laporan?periode=' . urlencode($tanggal))) ?>"
            class="inline-flex h-[42px] shrink-0 items-center justify-center gap-space-xs rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors duration-200 hover:bg-muted"
        >
            <?= icon('report', 'size-[19px]') ?>
            <span>Lihat Laporan Harian</span>
        </a>
    </div>

    <?php if (!$status['shift_diatur'] && $status['status_hari'] === 'bertugas'): ?>
        <div class="flex flex-col gap-space-sm rounded-2xl border border-belum-dot/40 bg-belum-bg/50 p-space-lg text-body-md text-belum-fg sm:flex-row sm:items-center">
            <?= icon('alert', 'size-5 shrink-0') ?>
            <span>Shift belum diatur. Penanda terlambat dan pulang lebih awal belum dihitung. Hubungi Kepala UKS untuk mengatur shift.</span>
        </div>
    <?php endif; ?>

    <?php if ($status['status_hari'] === 'tidak_bertugas'): ?>
        <div class="rounded-2xl border border-border bg-muted/50 p-space-xl text-body-md text-muted-foreground">
            Tanggal ini ditandai tidak bertugas oleh Kepala UKS, sehingga tidak wajib presensi dan laporan harian.
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 gap-px overflow-hidden rounded-2xl border border-border bg-border lg:grid-cols-3">
        <!-- 1. Datang -->
        <section class="flex flex-col bg-card p-space-xl">
            <div class="flex items-start justify-between gap-space-sm">
                <div>
                    <h2 class="text-label-lg font-semibold text-foreground">
                        <span class="mr-space-xs font-mono text-label-sm font-normal text-muted-foreground">01</span>
                        Presensi Datang
                    </h2>
                    <p class="mt-space-2xs text-body-sm text-muted-foreground">Bebas jam, sekali untuk tanggal ini.</p>
                </div>
                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-space-sm py-0.5 text-label-sm font-medium <?= $status['datang'] !== null ? 'bg-accent text-primary' : 'bg-muted text-muted-foreground' ?>">
                    <?= $status['datang'] !== null ? icon('check', 'size-3.5') : '' ?>
                    <?= $status['datang'] !== null ? 'Tercatat' : 'Belum' ?>
                </span>
            </div>

            <div class="my-space-lg">
                <span class="block text-label-sm text-muted-foreground">Waktu datang</span>
                <span class="mt-space-2xs block text-headline-md text-foreground">
                    <?= $status['datang'] !== null ? e(format_jam((string) $status['datang'])) : 'Belum tercatat' ?>
                </span>
                <?php if ($status['terlambat']): ?>
                    <span class="mt-space-sm inline-flex rounded-full bg-belum-bg px-space-md py-space-2xs text-label-sm text-belum-fg">Terlambat</span>
                <?php endif; ?>
            </div>

            <?php if ($status['datang'] === null && $status['status_hari'] === 'bertugas'): ?>
                <form method="post" action="<?= e(base_url('presensi/datang')) ?>" class="mt-auto">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button
                        type="submit"
                        class="inline-flex h-[42px] w-full items-center justify-center gap-space-sm rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
                    >
                        <?= icon('check-circle', 'size-[18px]') ?>
                        <span>Catat Presensi Datang</span>
                    </button>
                </form>
            <?php else: ?>
                <p class="mt-auto text-body-sm text-muted-foreground">
                    <?= $status['datang'] !== null ? 'Presensi datang sudah tercatat.' : 'Tidak diperlukan pada tanggal ini.' ?>
                </p>
            <?php endif; ?>
        </section>

        <!-- 2. Laporan harian -->
        <section class="flex flex-col bg-card p-space-xl">
            <div class="flex items-start justify-between gap-space-sm">
                <div>
                    <h2 class="text-label-lg font-semibold text-foreground">
                        <span class="mr-space-xs font-mono text-label-sm font-normal text-muted-foreground">02</span>
                        Laporan Harian
                    </h2>
                    <p class="mt-space-2xs text-body-sm text-muted-foreground">Ringkasan otomatis dari layanan yang Anda catat.</p>
                </div>
                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-space-sm py-0.5 text-label-sm font-medium <?= $status['laporan_submitted'] ? 'bg-accent text-primary' : 'bg-muted text-muted-foreground' ?>">
                    <?= $status['laporan_submitted'] ? icon('check', 'size-3.5') : '' ?>
                    <?= $status['laporan_submitted'] ? 'Disubmit' : 'Draf' ?>
                </span>
            </div>

            <div class="my-space-lg">
                <span class="block text-label-sm text-muted-foreground">Kunjungan tercatat</span>
                <span class="mt-space-2xs block text-headline-md text-foreground"><?= (int) $ringkasan['jumlah'] ?></span>
                <span class="mt-space-sm block text-body-sm text-muted-foreground">
                    Status: <?= $status['laporan_submitted'] ? 'Sudah disubmit' : 'Draf - belum disubmit' ?>
                </span>
            </div>

            <?php if (!$status['laporan_submitted'] && $status['status_hari'] === 'bertugas'): ?>
                <a
                    href="<?= e(base_url('laporan?periode=' . urlencode($tanggal))) ?>"
                    class="mt-auto inline-flex h-[42px] w-full items-center justify-center gap-space-sm rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
                >
                    <?= icon('clipboard-check', 'size-[18px]') ?>
                    <span>Submit Laporan Harian</span>
                </a>
            <?php else: ?>
                <p class="mt-auto text-body-sm text-muted-foreground">
                    <?= $status['laporan_submitted'] ? 'Laporan sudah dikonfirmasi.' : 'Tidak diperlukan pada tanggal ini.' ?>
                </p>
            <?php endif; ?>
        </section>

        <!-- 3. Pulang -->
        <section class="flex flex-col bg-card p-space-xl">
            <div class="flex items-start justify-between gap-space-sm">
                <div>
                    <h2 class="text-label-lg font-semibold text-foreground">
                        <span class="mr-space-xs font-mono text-label-sm font-normal text-muted-foreground">03</span>
                        Presensi Pulang
                    </h2>
                    <p class="mt-space-2xs text-body-sm text-muted-foreground">Terbuka setelah laporan harian disubmit.</p>
                </div>
                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-space-sm py-0.5 text-label-sm font-medium <?= $status['pulang'] !== null ? 'bg-accent text-primary' : 'bg-muted text-muted-foreground' ?>">
                    <?= $status['pulang'] !== null ? icon('check', 'size-3.5') : '' ?>
                    <?= $status['pulang'] !== null ? 'Tercatat' : ($status['terkunci'] ? 'Terkunci' : 'Terbuka') ?>
                </span>
            </div>

            <div class="my-space-lg">
                <span class="block text-label-sm text-muted-foreground">Waktu pulang</span>
                <span class="mt-space-2xs block text-headline-md text-foreground">
                    <?= $status['pulang'] !== null ? e(format_jam((string) $status['pulang'])) : ($status['terkunci'] ? 'Terkunci' : 'Terbuka') ?>
                </span>
                <?php if ($status['kunci_tersedia']): ?>
                    <span class="mt-space-sm inline-flex rounded-full bg-belum-bg px-space-md py-space-2xs text-label-sm text-belum-fg">Kunci darurat tersedia</span>
                <?php endif; ?>
                <?php if ($status['pulang_awal']): ?>
                    <span class="mt-space-sm inline-flex rounded-full bg-belum-bg px-space-md py-space-2xs text-label-sm text-belum-fg">Pulang lebih awal</span>
                <?php endif; ?>
                <?php if ($shift['selesai'] !== null): ?>
                    <span class="mt-space-sm block text-body-sm text-muted-foreground">Shift selesai pukul <?= e(substr((string) $shift['selesai'], 0, 5)) ?>.</span>
                <?php endif; ?>
            </div>

            <?php if ($status['pulang'] !== null): ?>
                <p class="mt-auto text-body-sm text-muted-foreground">Presensi pulang sudah tercatat.</p>
            <?php elseif ($status['terkunci']): ?>
                <div class="mt-auto rounded-[10px] border border-border bg-muted/50 p-space-md text-body-md text-muted-foreground">
                    Selesaikan dan submit laporan harian dulu.
                </div>
            <?php elseif ($status['status_hari'] === 'bertugas'): ?>
                <form method="post" action="<?= e(base_url('presensi/pulang')) ?>" class="mt-auto flex flex-col gap-space-md">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <label class="flex flex-col gap-space-2xs">
                        <span class="text-label-sm font-medium text-muted-foreground">Alasan pulang lebih awal (wajib bila pulang sebelum jam selesai shift)</span>
                        <input
                            type="text"
                            name="alasan_pulang_awal"
                            maxlength="255"
                            class="w-full rounded-[10px] border border-input bg-card px-space-md py-space-sm text-body-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            placeholder="Contoh: ada keperluan mendesak"
                        >
                    </label>
                    <button
                        type="submit"
                        class="inline-flex h-[42px] w-full items-center justify-center gap-space-sm rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
                    >
                        <?= icon('check-circle', 'size-[18px]') ?>
                        <span>Catat Presensi Pulang</span>
                    </button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
