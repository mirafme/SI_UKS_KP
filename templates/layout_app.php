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

    <div class="lg:pl-[260px]">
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

    <script>
        (function () {
            var pencarian = document.getElementById('pencarian-global');

            if (!pencarian) {
                return;
            }

            document.addEventListener('keydown', function (event) {
                if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                    event.preventDefault();
                    pencarian.focus();
                    pencarian.select();
                }
            });
        })();
    </script>

    <?= $scripts ?? '' ?>
</body>
</html>
