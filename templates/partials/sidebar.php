<?php
/** @var string $active */
/** @var array{id:int,nama:string,username:string,role:string}|null $user */
$active = $active ?? '';

$namaPengguna = $user['nama'] ?? 'Pengguna';
$peranPengguna = Auth::roleLabel($user['role'] ?? null);
?>
<aside
    id="app-sidebar"
    class="fixed inset-y-0 left-0 z-[60] hidden w-[276px] flex-col justify-between border-r border-border bg-card transition-[width] duration-200 lg:flex"
    aria-label="Navigasi utama"
>
    <div class="flex min-h-0 flex-col">
        <div class="sidebar-header flex h-16 shrink-0 items-center justify-between gap-space-sm border-b border-border px-space-md">
            <a
                href="<?= e(base_url('dashboard')) ?>"
                class="flex min-w-0 items-center gap-space-md rounded-lg px-space-sm py-space-xs transition-colors duration-200 hover:bg-muted focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                aria-label="Ke Dashboard"
                data-tooltip="Dashboard"
            >
                <div class="flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-primary text-primary-foreground">
                    <?= icon('medical', 'size-5') ?>
                </div>
                <div class="sidebar-text flex min-w-0 flex-col">
                    <span class="truncate text-headline-sm tracking-tight text-primary"><?= e((string) config('app_name')) ?></span>
                    <span class="truncate text-label-sm uppercase tracking-wide text-muted-foreground"><?= e((string) config('school_name')) ?></span>
                </div>
            </a>
            <button
                type="button"
                id="sidebar-toggle"
                class="hidden size-9 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition-colors duration-200 hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring lg:inline-flex"
                aria-label="Tutup navigasi"
                aria-expanded="true"
                aria-controls="app-sidebar"
                data-tooltip="Tutup navigasi"
            >
                <span id="sidebar-toggle-icon" class="flex items-center justify-center">
                    <?= icon('panel-left-close', 'size-5') ?>
                </span>
            </button>
        </div>

        <nav class="flex flex-col gap-space-lg overflow-y-auto px-space-sm py-space-lg" aria-label="Menu utama" data-lenis-prevent>
            <?php foreach (nav_groups() as $grup): ?>
                <div class="flex flex-col gap-space-2xs">
                    <p class="sidebar-group-label px-space-md pb-space-2xs text-[10px] font-semibold uppercase tracking-[0.14em] text-muted-foreground/80">
                        <?= e($grup['label']) ?>
                    </p>

                    <?php foreach ($grup['items'] as $item): ?>
                        <?php $aktif = $active === $item['key']; ?>

                        <?php if (!$item['siap']): ?>
                            <?php /* Modul belum jadi: dikunci, bukan tautan ke halaman kosong. */ ?>
                            <span
                                class="flex cursor-not-allowed items-center gap-space-md rounded-lg border-l-2 border-transparent px-[10px] py-space-sm text-muted-foreground/50"
                                aria-disabled="true"
                                data-tooltip="<?= e($item['label']) ?>"
                            >
                                <?= icon($item['icon'], 'size-5 shrink-0') ?>
                                <span class="sidebar-text text-label-lg"><?= e($item['label']) ?></span>
                                <span class="sidebar-text ml-auto rounded-full bg-muted px-space-xs py-0.5 text-[10px] font-semibold uppercase tracking-wide text-muted-foreground/70">Segera</span>
                            </span>
                        <?php else: ?>
                            <a
                                href="<?= e(base_url($item['path'])) ?>"
                                class="group flex items-center gap-space-md rounded-lg border-l-2 px-[10px] py-space-sm transition-colors duration-200 <?= $aktif
                                    ? 'border-primary bg-muted font-semibold text-primary'
                                    : 'border-transparent text-muted-foreground hover:bg-muted/70 hover:text-foreground' ?>"
                                data-tooltip="<?= e($item['label']) ?>"
                                <?= $aktif ? 'aria-current="page"' : '' ?>
                            >
                                <?= icon($item['icon'], 'size-5 shrink-0') ?>
                                <span class="sidebar-text text-label-lg"><?= e($item['label']) ?></span>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="border-t border-border p-space-md">
        <div class="flex items-center justify-between gap-space-sm rounded-lg bg-muted p-space-sm">
            <a href="<?= e(base_url('akun')) ?>" class="flex min-w-0 items-center gap-space-sm rounded-md transition-colors hover:text-primary">
                <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                    <?= icon('user', 'size-[18px]') ?>
                </div>
                <div class="sidebar-text flex min-w-0 flex-col">
                    <span class="truncate text-label-lg leading-tight"><?= e($namaPengguna) ?></span>
                    <span class="truncate text-label-sm text-muted-foreground"><?= e($peranPengguna) ?></span>
                </div>
            </a>
            <form method="post" action="<?= e(base_url('logout')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button
                    type="submit"
                    class="flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground transition-colors duration-200 hover:bg-card hover:text-destructive focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                    data-tooltip="Keluar"
                >
                    <?= icon('logout', 'size-[18px]') ?>
                    <span class="sr-only">Keluar</span>
                </button>
            </form>
        </div>
    </div>
</aside>
