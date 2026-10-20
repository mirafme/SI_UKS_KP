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
    <div class="flex flex-col">
        <div class="flex h-16 shrink-0 items-center gap-space-md border-b border-border px-space-xl">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                <?= icon('medical', 'size-[22px]') ?>
            </div>
            <div class="sidebar-text flex min-w-0 flex-col">
                <span class="truncate text-headline-sm tracking-tight text-primary"><?= e((string) config('app_name')) ?></span>
                <span class="truncate text-label-sm uppercase tracking-wide text-muted-foreground"><?= e((string) config('school_name')) ?></span>
            </div>
        </div>

        <nav class="flex flex-col gap-space-2xs px-space-lg py-space-lg">
            <?php foreach (nav_items() as $item): ?>
                <?php $aktif = $active === $item['key']; ?>

                <?php if (!$item['siap']): ?>
                    <?php /* Modul belum jadi: dikunci, bukan tautan ke halaman kosong. */ ?>
                    <span
                        class="flex cursor-not-allowed items-center gap-space-md rounded-md px-space-md py-space-sm text-muted-foreground/50"
                        aria-disabled="true"
                        title="Belum tersedia"
                        data-tooltip="<?= e($item['label']) ?>"
                    >
                        <?= icon($item['icon'], 'size-5 shrink-0') ?>
                        <span class="sidebar-text text-label-lg"><?= e($item['label']) ?></span>
                        <span class="sidebar-text ml-auto rounded-full bg-muted px-space-xs py-0.5 text-[10px] font-semibold uppercase tracking-wide text-muted-foreground/70">Segera</span>
                    </span>
                <?php else: ?>
                    <a
                        href="<?= e(base_url($item['path'])) ?>"
                        class="group flex items-center gap-space-md rounded-md px-space-md py-space-sm transition-colors duration-200 <?= $aktif
                            ? 'border-l-4 border-primary bg-muted pl-3 font-semibold text-primary'
                            : 'text-muted-foreground hover:bg-muted hover:text-foreground' ?>"
                        data-tooltip="<?= e($item['label']) ?>"
                        <?= $aktif ? 'aria-current="page"' : '' ?>
                    >
                        <?= icon($item['icon'], 'size-5 shrink-0') ?>
                        <span class="sidebar-text text-label-lg"><?= e($item['label']) ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="border-t border-border p-space-md">
        <div class="flex items-center justify-between gap-space-sm rounded-xl border border-border bg-muted p-space-md">
            <div class="flex min-w-0 items-center gap-space-sm">
                <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                    <?= icon('user', 'size-[18px]') ?>
                </div>
                <div class="sidebar-text flex min-w-0 flex-col">
                    <span class="truncate text-label-lg leading-tight"><?= e($namaPengguna) ?></span>
                    <span class="truncate text-label-sm text-muted-foreground"><?= e($peranPengguna) ?></span>
                </div>
            </div>
            <form method="post" action="<?= e(base_url('logout')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button
                    type="submit"
                    class="flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground transition-colors duration-200 hover:bg-accent hover:text-destructive"
                    title="Keluar"
                    data-tooltip="Keluar"
                >
                    <?= icon('logout', 'size-[18px]') ?>
                    <span class="sr-only">Keluar</span>
                </button>
            </form>
        </div>
    </div>
</aside>
