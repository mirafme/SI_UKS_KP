<?php
/** @var string $content */
?>
<!doctype html>
<html lang="id">
<head>
    <?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="min-h-svh bg-background font-sans text-foreground antialiased">
    <?= $content ?>

    <script src="<?= e(asset('js/vendor/motion.min.js') . '?v=' . config('app_version')) ?>" defer></script>
    <script src="<?= e(asset('js/vendor/lenis.min.js') . '?v=' . config('app_version')) ?>" defer></script>
    <script src="<?= e(asset('js/gerak.js') . '?v=' . config('app_version')) ?>" defer></script>
</body>
</html>
