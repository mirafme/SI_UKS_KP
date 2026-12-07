<?php
/** @var string $content */
/** @var array{id:int,nama:string,username:string,role:string}|null $user */
/** @var string $active */
$user   = $user ?? Auth::user();
$active = $active ?? '';
$notice = take_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="min-h-svh bg-background font-sans text-foreground antialiased">
    <a
        href="#konten-utama"
        class="sr-only z-[80] rounded-[10px] bg-primary px-space-lg py-space-sm text-label-lg font-semibold text-primary-foreground focus:not-sr-only focus:fixed focus:left-space-lg focus:top-space-lg"
    >Lompat ke konten</a>
    <script>
        (function () {
            try {
                if (localStorage.getItem('uks-sidebar-collapsed') === 'true') {
                    document.body.classList.add('sidebar-collapsed');
                }
            } catch (error) {
                /* localStorage bisa diblokir peramban; biarkan sidebar terbuka. */
            }
        })();
    </script>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

    <div id="app-content" class="transition-[padding-left] duration-200 lg:pl-[276px]">
        <?php require __DIR__ . '/partials/topbar.php'; ?>

        <main id="konten-utama" class="min-h-svh px-space-lg pb-space-2xl pt-16 sm:px-margin">
            <div class="flex flex-col gap-space-xl pt-space-xl">
                <?php if ($notice !== null): ?>
                    <p role="status" class="flex items-start gap-space-sm rounded-[10px] border border-border bg-muted px-space-md py-space-sm text-body-md text-muted-foreground">
                        <?= icon('check-circle', 'mt-0.5 size-4 shrink-0') ?>
                        <span><?= e($notice) ?></span>
                    </p>
                <?php endif; ?>

                <?= $content ?>
            </div>
        </main>

        <footer class="px-margin pb-space-lg text-[11px] leading-4 text-muted-foreground/70">
            <?= e((string) config('app_name')) ?> v<?= e((string) config('app_version')) ?> - <?= e((string) config('author_credit')) ?> <?= e((string) config('author')) ?>
        </footer>
    </div>

    <style>
        @media (min-width: 1024px) {
            body.sidebar-collapsed #app-sidebar {
                width: 80px;
            }
            body.sidebar-collapsed #app-content {
                padding-left: 80px;
            }
            body.sidebar-collapsed #app-topbar {
                left: 80px;
            }

            /*
             * Label menu tetap ada di pohon aksesibilitas. Hanya tampilannya
             * yang disembunyikan, supaya tautan tidak kehilangan nama saat rail.
             */
            body.sidebar-collapsed #app-sidebar .sidebar-text {
                position: absolute;
                width: 1px;
                height: 1px;
                padding: 0;
                margin: -1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
                border-width: 0;
            }

            body.sidebar-collapsed #app-sidebar .sidebar-header {
                justify-content: center;
                gap: 0.25rem;
                padding-left: 0.25rem;
                padding-right: 0.25rem;
            }
            body.sidebar-collapsed #app-sidebar .sidebar-header > a {
                position: relative;
                gap: 0;
                padding-left: 0;
                padding-right: 0;
            }
            body.sidebar-collapsed #app-sidebar #sidebar-toggle {
                position: relative;
                display: inline-flex;
                width: 1.75rem;
                height: 1.75rem;
            }

            body.sidebar-collapsed #app-sidebar nav {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }
            body.sidebar-collapsed #app-sidebar .sidebar-group-label {
                display: none;
            }
            body.sidebar-collapsed #app-sidebar nav > div {
                gap: 0;
            }
            body.sidebar-collapsed #app-sidebar nav a,
            body.sidebar-collapsed #app-sidebar nav span {
                position: relative;
                justify-content: center;
                gap: 0;
                padding-left: 0;
                padding-right: 0;
            }
            body.sidebar-collapsed #app-sidebar nav a {
                border-left-width: 0;
            }
            body.sidebar-collapsed #app-sidebar nav a[aria-current="page"] {
                background-color: var(--color-muted);
                box-shadow: inset 3px 0 0 var(--color-primary);
            }

            /* Satu gaya tooltip untuk logo, tombol lipat, menu, dan tombol keluar. */
            body.sidebar-collapsed #app-sidebar .sidebar-header > a::after,
            body.sidebar-collapsed #app-sidebar #sidebar-toggle::after,
            body.sidebar-collapsed #app-sidebar nav a::after,
            body.sidebar-collapsed #app-sidebar nav span::after,
            body.sidebar-collapsed #app-sidebar .border-t button::after {
                content: attr(data-tooltip);
                position: absolute;
                left: calc(100% + 0.5rem);
                top: 50%;
                transform: translateY(-50%);
                white-space: nowrap;
                border-radius: 8px;
                border: 1px solid var(--color-border);
                background: var(--color-card);
                padding: 0.25rem 0.5rem;
                font-size: 0.75rem;
                line-height: 1rem;
                color: var(--color-foreground);
                box-shadow: var(--shadow-soft);
                opacity: 0;
                pointer-events: none;
                transition: opacity 120ms ease;
                z-index: 70;
            }
            body.sidebar-collapsed #app-sidebar .sidebar-header > a:hover::after,
            body.sidebar-collapsed #app-sidebar .sidebar-header > a:focus-visible::after,
            body.sidebar-collapsed #app-sidebar #sidebar-toggle:hover::after,
            body.sidebar-collapsed #app-sidebar #sidebar-toggle:focus-visible::after,
            body.sidebar-collapsed #app-sidebar nav a:hover::after,
            body.sidebar-collapsed #app-sidebar nav a:focus-visible::after,
            body.sidebar-collapsed #app-sidebar nav span:hover::after,
            body.sidebar-collapsed #app-sidebar .border-t button:hover::after,
            body.sidebar-collapsed #app-sidebar .border-t button:focus-visible::after {
                opacity: 1;
            }

            body.sidebar-collapsed #app-sidebar .border-t {
                padding: 0.5rem;
            }
            body.sidebar-collapsed #app-sidebar .border-t > div {
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 0;
                padding: 0.25rem;
                background: transparent;
                border: none;
            }
            body.sidebar-collapsed #app-sidebar .border-t > div > a {
                display: none;
            }
            body.sidebar-collapsed #app-sidebar .border-t form {
                width: 100%;
                display: flex;
                justify-content: center;
            }
            body.sidebar-collapsed #app-sidebar .border-t button {
                position: relative;
                margin: 0 auto;
                width: 2.5rem;
                height: 2.5rem;
            }
        }
    </style>

    <script>
        (function () {
            var pencarian = document.getElementById('pencarian-global');
            if (pencarian) {
                document.addEventListener('keydown', function (event) {
                    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                        event.preventDefault();
                        pencarian.focus();
                        pencarian.select();
                    }
                });
            }

            var toggle = document.getElementById('mobile-sidebar-toggle');
            var sidebar = document.getElementById('app-sidebar');
            if (toggle && sidebar) {
                var backdrop = document.createElement('div');
                backdrop.className = 'fixed inset-0 z-[59] bg-black/30 hidden lg:hidden';
                document.body.appendChild(backdrop);

                var closeSidebar = function () {
                    sidebar.classList.add('hidden');
                    sidebar.classList.remove('flex');
                    backdrop.classList.add('hidden');
                    toggle.setAttribute('aria-expanded', 'false');
                    document.body.classList.remove('overflow-hidden');
                };

                var openSidebar = function () {
                    sidebar.classList.remove('hidden');
                    sidebar.classList.add('flex');
                    backdrop.classList.remove('hidden');
                    toggle.setAttribute('aria-expanded', 'true');
                    document.body.classList.add('overflow-hidden');
                };

                toggle.addEventListener('click', function () {
                    if (sidebar.classList.contains('hidden')) {
                        openSidebar();
                    } else {
                        closeSidebar();
                    }
                });

                backdrop.addEventListener('click', closeSidebar);

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        closeSidebar();
                    }
                });

                sidebar.querySelectorAll('a').forEach(function (link) {
                    link.addEventListener('click', closeSidebar);
                });
            }

            var desktopToggle = document.getElementById('sidebar-toggle');
            var desktopToggleIcon = document.getElementById('sidebar-toggle-icon');
            if (desktopToggle && sidebar) {
                var iconCollapse = '<?php echo addslashes(icon("panel-left-close", "size-5")); ?>';
                var iconExpand = '<?php echo addslashes(icon("panel-left-open", "size-5")); ?>';

                var syncToggle = function (isCollapsed) {
                    var label = isCollapsed ? 'Buka navigasi' : 'Tutup navigasi';
                    desktopToggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
                    desktopToggle.setAttribute('aria-label', label);
                    desktopToggle.setAttribute('data-tooltip', label);
                    if (desktopToggleIcon) {
                        desktopToggleIcon.innerHTML = isCollapsed ? iconExpand : iconCollapse;
                    }
                };

                syncToggle(document.body.classList.contains('sidebar-collapsed'));

                desktopToggle.addEventListener('click', function () {
                    var isCollapsed = document.body.classList.toggle('sidebar-collapsed');
                    try {
                        localStorage.setItem('uks-sidebar-collapsed', isCollapsed ? 'true' : 'false');
                    } catch (error) {
                        /* localStorage bisa diblokir peramban; state hanya berlaku sesi ini. */
                    }
                    syncToggle(isCollapsed);
                });
            }
        })();
    </script>

    <?= $scripts ?? '' ?>

    <script src="<?= e(asset('js/vendor/motion.min.js') . '?v=' . config('app_version')) ?>" defer></script>
    <script src="<?= e(asset('js/vendor/lenis.min.js') . '?v=' . config('app_version')) ?>" defer></script>
    <script src="<?= e(asset('js/gerak.js') . '?v=' . config('app_version')) ?>" defer></script>
</body>
</html>
