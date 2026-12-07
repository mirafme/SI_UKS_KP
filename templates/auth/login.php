<?php
/** @var array<string, string> $errors */
/** @var string $old_username */
/** @var string|null $notice */
$errors = $errors ?? [];
$old_username = $old_username ?? '';
$notice = $notice ?? take_flash();
?>
<main class="grid min-h-svh md:grid-cols-2">
    <aside class="flex flex-col items-center justify-between bg-primary px-8 py-10 text-center text-primary-foreground md:px-12 md:py-14" aria-label="Sistem Informasi UKS">
        <div class="flex flex-1 flex-col items-center justify-center">
            <h1 class="text-2xl font-bold md:text-3xl">
                <?php foreach (['Sistem', 'Informasi', 'UKS'] as $i => $kata): ?>
                    <span class="gerak-kata" style="--gerak-i: <?= (int) $i ?>"><?= e($kata) ?></span><?= $i < 2 ? ' ' : '' ?>
                <?php endforeach; ?>
            </h1>
            <p class="mt-3 max-w-sm text-sm leading-6 text-sage">Pencatatan, pencarian, dan penelusuran riwayat layanan siswa.</p>
            <img
                src="<?= e(asset('img/uks-login.jpg')) ?>"
                alt="Kotak pertolongan pertama, obat, dan plester UKS"
                width="1024" height="1024"
                class="gerak-masuk mt-10 aspect-square w-48 rounded-2xl object-cover sm:w-56 md:w-64"
                style="animation-delay: 180ms"
            >
        </div>
        <footer class="mt-10 space-y-1">
            <p class="text-sm font-semibold"><?= e((string) config('app_name')) ?> v<?= e((string) config('app_version')) ?> - <?= e((string) config('school_name')) ?></p>
            <p class="text-xs text-sage">Server lokal: terhubung</p>
            <p class="pt-2 text-[11px] leading-4 text-primary-foreground/45"><?= e((string) config('author_credit')) ?> <?= e((string) config('author')) ?></p>
        </footer>
    </aside>

    <section class="flex flex-col items-center justify-center bg-card px-6 py-12 sm:px-12" aria-labelledby="login-heading">
        <div class="gerak-masuk w-full max-w-sm" style="animation-delay: 120ms">
            <h2 id="login-heading" class="text-2xl font-bold text-foreground">Selamat datang kembali</h2>
            <p class="mt-2 text-sm leading-6 text-muted-foreground">Masuk ke akun <?= e((string) config('app_name')) ?> Anda.</p>

            <?php if ($notice !== null): ?>
                <p role="status" class="mt-6 rounded-[10px] border border-border bg-muted px-3.5 py-2.5 text-xs leading-5 text-muted-foreground">
                    <?= e($notice) ?>
                </p>
            <?php endif; ?>

            <form class="mt-8 space-y-5" method="post" action="<?= e(base_url('login')) ?>" novalidate id="login-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="grid gap-2">
                    <label for="username" class="text-sm font-semibold">Username</label>
                    <input
                        id="username" name="username" type="text"
                        value="<?= e($old_username) ?>"
                        autocomplete="username" placeholder="Masukkan username" autofocus
                        class="h-12 w-full rounded-[10px] border border-input bg-card px-3.5 font-mono text-base text-foreground outline-none transition-colors placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring <?= isset($errors['username']) ? 'border-destructive' : '' ?>"
                        <?= isset($errors['username']) ? 'aria-invalid="true" aria-describedby="username-error"' : '' ?>
                    >
                    <?php if (isset($errors['username'])): ?>
                        <p id="username-error" role="alert" class="text-xs leading-5 text-destructive"><?= e($errors['username']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="grid gap-2">
                    <label for="password" class="text-sm font-semibold">Kata sandi</label>
                    <div class="relative">
                        <input
                            id="password" name="password" type="password"
                            autocomplete="current-password" placeholder="Masukkan kata sandi"
                            class="h-12 w-full rounded-[10px] border border-input bg-card px-3.5 pr-12 text-base text-foreground outline-none transition-colors placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-1 focus-visible:ring-ring <?= isset($errors['password']) ? 'border-destructive' : '' ?>"
                            <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>
                        >
                        <button
                            type="button" id="toggle-password"
                            class="absolute right-1 top-1 inline-flex size-10 items-center justify-center rounded-[10px] text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            aria-label="Lihat kata sandi" aria-pressed="false"
                        >
                            <svg id="icon-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="icon-eye-off" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden size-4" aria-hidden="true">
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                <line x1="2" x2="22" y1="2" y2="22"/>
                            </svg>
                        </button>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <p id="password-error" role="alert" class="text-xs leading-5 text-destructive"><?= e($errors['password']) ?></p>
                    <?php endif; ?>
                    <p class="text-xs leading-5 text-muted-foreground">Lupa kata sandi? Hubungi Kepala UKS.</p>
                </div>

                <button
                    type="submit" id="login-submit"
                    class="inline-flex h-12 w-full items-center justify-center gap-2 whitespace-nowrap rounded-[10px] bg-primary text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-70"
                >
                    Masuk
                </button>
            </form>
        </div>
    </section>
</main>

<script>
    (function () {
        var toggle = document.getElementById('toggle-password');
        var input = document.getElementById('password');

        if (toggle && input) {
            var eye = document.getElementById('icon-eye');
            var eyeOff = document.getElementById('icon-eye-off');

            toggle.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
                eye.classList.toggle('hidden', show);
                eyeOff.classList.toggle('hidden', !show);
            });
        }

        var form = document.getElementById('login-form');
        var submit = document.getElementById('login-submit');

        if (form && submit) {
            form.addEventListener('submit', function () {
                submit.disabled = true;
                submit.textContent = 'Memproses...';
            });
        }
    })();
</script>
