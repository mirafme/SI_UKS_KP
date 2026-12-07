<?php
/** @var array{id:int,nama:string,username:string,role:string}|null $user */
$namaPengguna = $user['nama'] ?? 'Pengguna';
$peranPengguna = Auth::roleLabel($user['role'] ?? null);
?>
<header
    id="app-topbar"
    class="fixed inset-x-0 top-0 z-40 flex h-16 items-center justify-between gap-space-sm border-b border-border bg-card px-space-md transition-[left] duration-200 sm:gap-space-xl sm:px-space-xl lg:left-[276px]"
>
    <div class="flex min-w-0 flex-1 items-center gap-space-sm lg:gap-space-md">
        <button
            type="button"
            id="mobile-sidebar-toggle"
            class="inline-flex size-9 shrink-0 items-center justify-center rounded-[10px] border border-border bg-card text-muted-foreground transition-colors duration-200 hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring lg:hidden"
            aria-label="Buka navigasi"
            aria-expanded="false"
            aria-controls="app-sidebar"
        >
            <?= icon('menu', 'size-5') ?>
        </button>

        <form class="min-w-0 flex-1 lg:max-w-md" method="get" action="<?= e(base_url('siswa')) ?>" role="search">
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
                    placeholder="Cari siswa / NISN"
                    class="h-[42px] w-full rounded-[10px] border border-input bg-card pl-10 pr-3 text-body-md text-foreground outline-none transition-all placeholder:text-muted-foreground focus:border-primary focus:ring-1 focus:ring-primary sm:pr-20"
                >
                <div class="absolute right-space-sm hidden items-center sm:flex">
                    <kbd class="rounded border border-border bg-muted px-space-xs py-space-2xs font-mono text-code-sm text-muted-foreground">Ctrl+K</kbd>
                </div>
            </div>
        </form>
    </div>

    <div class="flex shrink-0 items-center gap-space-sm sm:gap-space-md">
        <a
            href="<?= e(base_url('layanan/baru')) ?>"
            class="inline-flex h-[38px] items-center gap-space-xs rounded-[10px] bg-primary px-space-md text-label-md font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            aria-label="Catat layanan baru"
        >
            <?= icon('plus', 'size-[18px]') ?>
            <span class="hidden sm:inline">Catat</span>
        </a>

        <a
            href="<?= e(base_url('akun')) ?>"
            class="flex items-center gap-space-sm rounded-[10px] p-0.5 transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 sm:border-l sm:border-border sm:pl-space-md"
            aria-label="Buka akun <?= e($namaPengguna) ?>"
        >
            <div class="flex size-8 items-center justify-center rounded-full bg-primary text-primary-foreground">
                <?= icon('user', 'size-[18px]') ?>
            </div>
            <div class="hidden flex-col text-right sm:flex">
                <span class="max-w-[10rem] truncate text-label-lg leading-tight"><?= e($namaPengguna) ?></span>
                <span class="text-label-sm text-muted-foreground"><?= e($peranPengguna) ?></span>
            </div>
        </a>

        <form method="post" action="<?= e(base_url('logout')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button
                type="submit"
                aria-label="Keluar"
                title="Keluar"
                class="flex size-[38px] items-center justify-center rounded-[10px] text-muted-foreground transition-colors duration-200 hover:bg-muted hover:text-destructive focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
            >
                <?= icon('logout', 'size-[18px]') ?>
            </button>
        </form>
    </div>
</header>
