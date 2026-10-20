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
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

    <div id="app-content" class="transition-[padding-left] duration-200 lg:pl-[276px]">
        <?php require __DIR__ . '/partials/topbar.php'; ?>

        <main class="min-h-svh px-margin pb-space-2xl pt-16">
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
            body.sidebar-collapsed #app-sidebar .sidebar-text {
                display: none;
            }
            body.sidebar-collapsed #app-sidebar nav {
                padding-left: 0.75rem;
                padding-right: 0.75rem;
            }
            body.sidebar-collapsed #app-sidebar nav a,
            body.sidebar-collapsed #app-sidebar nav span {
                justify-content: center;
                gap: 0;
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }
            body.sidebar-collapsed #app-sidebar nav a {
                border-left-width: 0;
                padding-left: 0.5rem;
            }
            body.sidebar-collapsed #app-sidebar nav a[aria-current="page"] {
                background-color: hsl(var(--muted));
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
            body.sidebar-collapsed #app-sidebar .border-t > div > div:first-child {
                display: none;
            }
            body.sidebar-collapsed #app-sidebar .border-t form {
                width: 100%;
                display: flex;
                justify-content: center;
            }
            body.sidebar-collapsed #app-sidebar .border-t button {
                margin: 0 auto;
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

            var desktopToggle = document.getElementById('desktop-sidebar-toggle');
            if (desktopToggle && sidebar) {
                var collapsed = localStorage.getItem('uks-sidebar-collapsed') === 'true';
                if (collapsed) {
                    document.body.classList.add('sidebar-collapsed');
                    desktopToggle.setAttribute('aria-expanded', 'false');
                    desktopToggle.setAttribute('aria-label', 'Buka navigasi');
                    var icon = desktopToggle.querySelector('svg');
                    if (icon) {
                        icon.outerHTML = '<?php echo addslashes(icon("panel-left-open", "size-5")); ?>';
                    }
                }

                desktopToggle.addEventListener('click', function () {
                    var isCollapsed = document.body.classList.toggle('sidebar-collapsed');
                    localStorage.setItem('uks-sidebar-collapsed', isCollapsed ? 'true' : 'false');
                    desktopToggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
                    desktopToggle.setAttribute('aria-label', isCollapsed ? 'Buka navigasi' : 'Tutup navigasi');
                    var svg = desktopToggle.querySelector('svg');
                    if (svg) {
                        svg.outerHTML = isCollapsed
                            ? '<?php echo addslashes(icon("panel-left-open", "size-5")); ?>'
                            : '<?php echo addslashes(icon("panel-left-close", "size-5")); ?>';
                    }
                });
            }
        })();
    </script>

    <?= $scripts ?? '' ?>
</body>
</html>
