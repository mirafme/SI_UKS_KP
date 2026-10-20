<?php
/** @var array{id:int,nama:string,username:string,role:string}|null $user */
$namaPengguna = $user['nama'] ?? 'Pengguna';
$peranPengguna = Auth::roleLabel($user['role'] ?? null);
?>
<header
    id="app-topbar"
    class="fixed inset-x-0 top-0 z-40 flex h-16 items-center justify-between gap-space-xl border-b border-border bg-card px-space-md transition-[left] duration-200 sm:px-space-xl lg:left-[276px]"
>
    <div class="flex flex-1 items-center gap-space-sm lg:gap-space-md">
        <button
            type="button"
            id="mobile-sidebar-toggle"
            class="inline-flex size-9 items-center justify-center rounded-[10px] border border-border bg-card text-muted-foreground transition-colors duration-200 hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring lg:hidden"
            aria-label="Buka navigasi"
            aria-expanded="false"
            aria-controls="app-sidebar"
        >
            <?= icon('menu', 'size-5') ?>
        </button>
        <button
            type="button"
            id="desktop-sidebar-toggle"
            class="hidden size-9 items-center justify-center rounded-[10px] border border-border bg-card text-muted-foreground transition-colors duration-200 hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring lg:inline-flex"
            aria-label="Tutup navigasi"
            aria-expanded="true"
            aria-controls="app-sidebar"
        >
            <?= icon('panel-left-close', 'size-5') ?>
        </button>
        <form class="flex-1 lg:max-w-xl" method="get" action="<?= e(base_url('siswa')) ?>" role="search">
        <div class="relative flex items-center">
            <span class="pointer-events-none absolute left-space-md text-muted-foreground">
                <?= icon('search', 'size-5') ?>
            </span>
            <label for="pencarian-global" class="sr-only">Cari siswa berdasarkan nama atau NISN</label>
            <input
                id="pencarian-global"
                type="search"
                name="q"
                autocomplete="off"
                placeholder="Cari siswa berdasarkan nama atau NISN"
                class="h-[42px] w-full rounded-[10px] border border-input bg-card pl-10 pr-20 text-body-md text-foreground outline-none transition-all placeholder:text-muted-foreground focus:border-primary focus:ring-1 focus:ring-primary"
            >
            <div class="absolute right-space-sm flex items-center">
                <kbd class="rounded border border-border bg-muted px-space-xs py-space-2xs font-mono text-code-sm text-muted-foreground">Ctrl+K</kbd>
            </div>
        </div>
        </form>
    </div>

    <div class="flex shrink-0 items-center gap-space-lg">
        <div class="flex items-center gap-space-sm border-l border-border pl-space-md">
            <div class="flex size-8 items-center justify-center rounded-full bg-primary text-primary-foreground">
                <?= icon('user', 'size-[18px]') ?>
            </div>
            <div class="hidden flex-col text-right sm:flex">
                <span class="text-label-lg leading-tight"><?= e($namaPengguna) ?></span>
                <span class="text-label-sm text-muted-foreground"><?= e($peranPengguna) ?></span>
            </div>
        </div>

        <form method="post" action="<?= e(base_url('logout')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button
                type="submit"
                class="flex h-[38px] items-center gap-space-xs rounded-[10px] border border-border bg-card px-space-md text-label-md text-muted-foreground transition-colors duration-200 hover:bg-muted hover:text-foreground"
            >
                <?= icon('logout', 'size-[18px]') ?>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</header>
