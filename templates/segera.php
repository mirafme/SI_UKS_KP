<?php
/** @var string $judul */
/** @var string $catatan */
$judul   = $judul ?? 'Modul';
$catatan = $catatan ?? 'Modul ini belum tersedia.';
?>

<div class="flex flex-col gap-space-xl">
    <div class="flex flex-col">
        <h1 class="text-headline-lg tracking-tight text-foreground"><?= e($judul) ?></h1>
        <p class="mt-space-2xs text-body-md text-muted-foreground">Modul ini sedang dikembangkan.</p>
    </div>

    <div class="flex flex-col items-center justify-center rounded-2xl border border-border bg-card p-space-3xl py-20 text-center shadow-card">
        <div class="mb-space-lg flex size-16 items-center justify-center rounded-full bg-muted text-primary">
            <?= icon('settings', 'size-8') ?>
        </div>
        <h2 class="text-headline-sm text-foreground">Belum tersedia</h2>
        <p class="mt-space-xs max-w-md text-body-md text-muted-foreground"><?= e($catatan) ?></p>
        <a
            href="<?= e(base_url('dashboard')) ?>"
            class="mt-space-xl inline-flex h-[42px] items-center rounded-[10px] border border-border bg-muted px-space-xl text-label-lg font-semibold text-primary transition-colors hover:bg-accent"
        >
            Kembali ke Dashboard
        </a>
    </div>
</div>
