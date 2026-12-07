<?php
/** @var bool $kepala */
/** @var bool $wajib_ganti */
/** @var list<array<string,mixed>> $daftar */
/** @var array{total:int,aktif:int,nonaktif:int,wajib:int}|null $ringkasan */
/** @var array<string,string> $galat_sandi */
/** @var array<string,string> $galat_tambah */
/** @var array{nama:string,username:string,role:string} $nilai_tambah */
/** @var array<string,mixed>|null $reset */
/** @var array<string,string> $galat_reset */
/** @var array{id:int,nama:string,username:string} $identitas */
/** @var bool $identitas_sendiri */
/** @var array<string,string> $galat_identitas */
$kepala       = $kepala ?? false;
$wajib_ganti  = $wajib_ganti ?? false;
$daftar       = $daftar ?? [];
$ringkasan    = $ringkasan ?? null;
$galat_sandi  = $galat_sandi ?? [];
$galat_tambah = $galat_tambah ?? [];
$nilai_tambah = $nilai_tambah ?? ['nama' => '', 'username' => '', 'role' => 'petugas_uks'];
$reset        = $reset ?? null;
$galat_reset  = $galat_reset ?? [];
$identitas    = $identitas ?? ['id' => 0, 'nama' => '', 'username' => ''];
$identitasSendiri = $identitas_sendiri ?? true;
$galatIdentitas   = $galat_identitas ?? [];

$penggunaId   = (int) (Auth::user()['id'] ?? 0);
$judulHalaman = $kepala ? 'Kelola Akun' : 'Akun Saya';

$gayaFokus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card';

/** Kelas input dengan penanda galat. */
$kelasInput = static function (array $galat, string $field): string {
    $dasar = 'mt-space-2xs h-[42px] w-full rounded-[10px] border bg-card px-space-md text-body-md text-foreground outline-none transition-all focus:ring-1';

    return isset($galat[$field])
        ? $dasar . ' border-destructive focus:border-destructive focus:ring-destructive'
        : $dasar . ' border-input focus:border-primary focus:ring-primary';
};

/** Chip keaktifan akun. */
$statusChip = static function (int $aktif): string {
    if ($aktif === 1) {
        return '<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-uks-bg px-space-sm py-0.5 text-label-sm font-medium text-uks-fg">'
            . '<span class="size-1.5 shrink-0 rounded-full bg-uks-fg"></span>Aktif</span>';
    }

    return '<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-muted px-space-sm py-0.5 text-label-sm font-medium text-muted-foreground">'
        . '<span class="size-1.5 shrink-0 rounded-full bg-muted-foreground"></span>Nonaktif</span>';
};

/** Chip kewajiban ganti sandi. */
$sandiChip = static function (int $wajib): string {
    if ($wajib === 1) {
        return '<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-dashed border-belum-line bg-belum-bg px-space-sm py-0.5 text-label-sm font-medium text-belum-fg" title="Pemilik akun wajib mengganti kata sandi saat masuk">'
            . '<span class="size-1.5 shrink-0 rounded-full bg-belum-dot"></span>Wajib ganti</span>';
    }

    return '<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-muted px-space-sm py-0.5 text-label-sm font-medium text-muted-foreground">'
        . '<span class="size-1.5 shrink-0 rounded-full bg-muted-foreground"></span>Sudah diganti</span>';
};

$labelPeran = ['kepala_uks' => 'Kepala UKS', 'petugas_uks' => 'Petugas UKS'];
$gayaTombolKecil = 'inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted active:bg-accent ' . $gayaFokus;

/** Field kata sandi dipakai berulang pada tiga form. */
$fieldSandi = static function (string $id, string $name, string $label, string $autocomplete, array $galat, string $bantuan = '') use ($kelasInput): void {
    ?>
    <div>
        <label for="<?= e($id) ?>" class="text-label-lg font-medium text-foreground">
            <?= e($label) ?> <span class="text-destructive" aria-hidden="true">*</span>
        </label>
        <input
            id="<?= e($id) ?>"
            name="<?= e($name) ?>"
            type="password"
            required
            minlength="<?= Akun::SANDI_MIN ?>"
            maxlength="<?= Akun::SANDI_MAX ?>"
            autocomplete="<?= e($autocomplete) ?>"
            class="<?= e($kelasInput($galat, $name)) ?>"
        >
        <?php if (isset($galat[$name])): ?>
            <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat[$name]) ?></p>
        <?php elseif ($bantuan !== ''): ?>
            <p class="mt-space-2xs text-label-sm text-muted-foreground"><?= e($bantuan) ?></p>
        <?php endif; ?>
    </div>
    <?php
};
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col justify-between gap-space-lg md:flex-row md:items-end">
        <div class="flex flex-col">
            <h1 class="text-headline-lg text-balance tracking-tight text-foreground"><?= e($judulHalaman) ?></h1>
            <p class="mt-space-2xs max-w-2xl text-body-md text-pretty text-muted-foreground">
                <?php if ($kepala): ?>
                    Kelola akun Kepala UKS dan Petugas UKS. Akun tidak pernah dihapus &mdash; yang tidak dipakai lagi cukup dinonaktifkan.
                <?php else: ?>
                    Ubah nama, nama pengguna, dan kata sandi akun Anda sendiri. Hubungi Kepala UKS bila akun perlu diaktifkan kembali atau sandi perlu direset.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($wajib_ganti): ?>
        <div class="flex items-start gap-space-sm rounded-2xl border border-kamar-fg/30 bg-kamar-bg p-space-lg" role="alert">
            <span class="mt-0.5 shrink-0 text-kamar-fg"><?= icon('alert', 'size-5') ?></span>
            <div class="text-body-md text-kamar-fg">
                <p class="font-semibold">Anda masih memakai kata sandi bawaan.</p>
                <p class="mt-space-2xs text-pretty">
                    Aplikasi ini hanya membuka halaman Akun sampai kata sandi diganti. Sandi bawaan
                    tertulis di dalam repo, jadi siapa pun yang pernah membacanya mengetahuinya.
                    Pilih sandi baru yang tidak sama dengan nama pengguna dan tidak memakai sandi bawaan.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Akun saya: dua pekerjaan dalam satu panel, dipisah garis tipis. -->
    <section class="overflow-hidden rounded-2xl border border-border bg-card">
    <!-- Ganti sandi sendiri -->
    <div id="form-sandi" class="p-space-xl" aria-labelledby="judul-form-sandi">
        <div class="flex flex-col gap-space-2xs">
            <h2 id="judul-form-sandi" class="text-headline-sm text-foreground">Ganti Kata Sandi</h2>
            <p class="text-body-sm text-muted-foreground">
                Masukkan kata sandi saat ini, lalu kata sandi baru dua kali. Minimal
                <?= Akun::SANDI_MIN ?> karakter, maksimal <?= Akun::SANDI_MAX ?> karakter.
            </p>
        </div>

        <?php if (isset($galat_sandi['umum'])): ?>
            <p class="mt-space-md flex items-start gap-space-sm rounded-[10px] border border-destructive/30 bg-destructive/5 px-space-md py-space-sm text-body-md text-destructive" role="alert">
                <?= icon('alert', 'mt-0.5 size-4 shrink-0') ?>
                <span><?= e($galat_sandi['umum']) ?></span>
            </p>
        <?php endif; ?>

        <form method="post" action="<?= e(base_url('akun/sandi')) ?>" class="mt-space-lg">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="grid gap-space-md md:grid-cols-3">
                <?php
                $fieldSandi('sandi-lama', 'sandi_lama', 'Kata sandi saat ini', 'current-password', $galat_sandi);
                $fieldSandi('sandi-baru', 'sandi_baru', 'Kata sandi baru', 'new-password', $galat_sandi);
                $fieldSandi('sandi-ulangi', 'sandi_ulangi', 'Ulangi kata sandi baru', 'new-password', $galat_sandi);
                ?>
            </div>

            <div class="mt-space-lg flex flex-wrap items-center gap-space-sm border-t border-border pt-space-lg">
                <button
                    type="submit"
                    class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover active:bg-primary-hover <?= $gayaFokus ?>"
                >
                    <?= icon('check', 'size-[18px]') ?>
                    Simpan kata sandi
                </button>
            </div>
        </form>
    </div>

    <!-- Ubah nama & nama pengguna -->
    <div id="form-identitas" class="border-t border-border p-space-xl" aria-labelledby="judul-form-identitas">
        <div class="flex flex-col gap-space-2xs">
            <h2 id="judul-form-identitas" class="text-headline-sm text-foreground">Ubah Nama &amp; Nama Pengguna</h2>
            <p class="text-body-sm text-pretty text-muted-foreground">
                <?php if ($identitasSendiri): ?>
                    Nama pengguna dipakai untuk masuk, jadi perubahan ini meminta kata sandi saat ini.
                <?php else: ?>
                    Anda mengubah identitas akun
                    <span class="font-medium text-foreground"><?= e((string) $identitas['username']) ?></span>.
                    Kata sandi akun tidak berubah.
                <?php endif; ?>
            </p>
        </div>

        <?php if (isset($galatIdentitas['umum'])): ?>
            <p class="mt-space-md flex items-start gap-space-sm rounded-[10px] border border-destructive/30 bg-destructive/5 px-space-md py-space-sm text-body-md text-destructive" role="alert">
                <?= icon('alert', 'mt-0.5 size-4 shrink-0') ?>
                <span><?= e($galatIdentitas['umum']) ?></span>
            </p>
        <?php endif; ?>

        <form method="post" action="<?= e(base_url('akun/ubah')) ?>" class="mt-space-lg">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $identitas['id'] ?>">

            <div class="grid gap-space-md md:grid-cols-2">
                <div>
                    <label for="identitas-nama" class="text-label-lg font-medium text-foreground">
                        Nama lengkap <span class="text-destructive" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="identitas-nama"
                        name="nama"
                        type="text"
                        required
                        maxlength="100"
                        autocomplete="name"
                        value="<?= e((string) $identitas['nama']) ?>"
                        class="<?= e($kelasInput($galatIdentitas, 'nama')) ?>"
                        placeholder="Contoh: Siti Rahma"
                    >
                    <?php if (isset($galatIdentitas['nama'])): ?>
                        <p class="mt-space-2xs text-label-md text-destructive"><?= e($galatIdentitas['nama']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="identitas-username" class="text-label-lg font-medium text-foreground">
                        Nama pengguna <span class="text-destructive" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="identitas-username"
                        name="username"
                        type="text"
                        required
                        minlength="3"
                        maxlength="50"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        value="<?= e((string) $identitas['username']) ?>"
                        class="<?= e($kelasInput($galatIdentitas, 'username')) ?>"
                        placeholder="Contoh: siti.rahma"
                    >
                    <?php if (isset($galatIdentitas['username'])): ?>
                        <p class="mt-space-2xs text-label-md text-destructive"><?= e($galatIdentitas['username']) ?></p>
                    <?php else: ?>
                        <p class="mt-space-2xs text-label-sm text-muted-foreground">Huruf kecil, angka, titik, garis bawah, atau tanda hubung.</p>
                    <?php endif; ?>
                </div>

                <?php if ($identitasSendiri): ?>
                    <div class="md:col-span-2">
                        <label for="identitas-sandi" class="text-label-lg font-medium text-foreground">
                            Kata sandi saat ini <span class="text-destructive" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="identitas-sandi"
                            name="sandi_saat_ini"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="<?= e($kelasInput($galatIdentitas, 'sandi_saat_ini')) ?>"
                        >
                        <?php if (isset($galatIdentitas['sandi_saat_ini'])): ?>
                            <p class="mt-space-2xs text-label-md text-destructive"><?= e($galatIdentitas['sandi_saat_ini']) ?></p>
                        <?php else: ?>
                            <p class="mt-space-2xs text-label-sm text-muted-foreground">
                                Dipakai untuk memastikan perubahan dilakukan oleh pemilik akun.
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mt-space-lg flex flex-wrap items-center gap-space-sm border-t border-border pt-space-lg">
                <button
                    type="submit"
                    class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover active:bg-primary-hover <?= $gayaFokus ?>"
                >
                    <?= icon('check', 'size-[18px]') ?>
                    Simpan nama &amp; nama pengguna
                </button>
                <?php if (!$identitasSendiri): ?>
                    <a
                        href="<?= e(base_url('akun') . '#form-identitas') ?>"
                        class="inline-flex h-[42px] items-center rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors hover:bg-muted <?= $gayaFokus ?>"
                    >Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    </section>

    <?php if ($kepala && $ringkasan !== null): ?>
        <!-- Ringkasan akun -->
        <section
            class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-border bg-border md:grid-cols-4"
            aria-label="Ringkasan akun"
        >
            <?php
            $kartu = [
                ['label' => 'Total akun',  'nilai' => (int) $ringkasan['total']],
                ['label' => 'Aktif',       'nilai' => (int) $ringkasan['aktif']],
                ['label' => 'Nonaktif',    'nilai' => (int) $ringkasan['nonaktif']],
                ['label' => 'Wajib ganti', 'nilai' => (int) $ringkasan['wajib'], 'nada' => (int) $ringkasan['wajib'] > 0 ? 'text-belum-fg' : 'text-foreground'],
            ];
            ?>
            <?php foreach ($kartu as $k): ?>
                <div class="bg-card p-space-lg">
                    <p class="text-label-sm text-muted-foreground"><?= e($k['label']) ?></p>
                    <p class="mt-space-2xs font-mono text-headline-lg tracking-tight <?= $k['nada'] ?? 'text-foreground' ?>"><?= (int) $k['nilai'] ?></p>
                </div>
            <?php endforeach; ?>
        </section>

        <!-- Tambah akun -->
        <section id="form-tambah" class="rounded-2xl border border-border bg-card p-space-xl" aria-labelledby="judul-form-tambah">
            <div class="flex flex-col gap-space-2xs">
                <h2 id="judul-form-tambah" class="text-headline-sm text-foreground">Tambah Akun</h2>
                <p class="text-body-sm text-muted-foreground">
                    Kata sandi yang diisi di sini adalah sandi sementara. Pemilik akun wajib
                    menggantinya saat pertama masuk.
                </p>
            </div>

            <?php if (isset($galat_tambah['umum'])): ?>
                <p class="mt-space-md flex items-start gap-space-sm rounded-[10px] border border-destructive/30 bg-destructive/5 px-space-md py-space-sm text-body-md text-destructive" role="alert">
                    <?= icon('alert', 'mt-0.5 size-4 shrink-0') ?>
                    <span><?= e($galat_tambah['umum']) ?></span>
                </p>
            <?php endif; ?>

            <form method="post" action="<?= e(base_url('akun/tambah')) ?>" class="mt-space-lg">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="grid gap-space-md md:grid-cols-2">
                    <div>
                        <label for="tambah-nama" class="text-label-lg font-medium text-foreground">
                            Nama lengkap <span class="text-destructive" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="tambah-nama"
                            name="nama"
                            type="text"
                            required
                            maxlength="100"
                            autocomplete="off"
                            value="<?= e((string) ($nilai_tambah['nama'] ?? '')) ?>"
                            class="<?= e($kelasInput($galat_tambah, 'nama')) ?>"
                            placeholder="Contoh: Siti Rahma"
                        >
                        <?php if (isset($galat_tambah['nama'])): ?>
                            <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat_tambah['nama']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="tambah-username" class="text-label-lg font-medium text-foreground">
                            Nama pengguna <span class="text-destructive" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="tambah-username"
                            name="username"
                            type="text"
                            required
                            minlength="3"
                            maxlength="50"
                            autocomplete="off"
                            autocapitalize="none"
                            spellcheck="false"
                            value="<?= e((string) ($nilai_tambah['username'] ?? '')) ?>"
                            class="<?= e($kelasInput($galat_tambah, 'username')) ?>"
                            placeholder="Contoh: siti.rahma"
                        >
                        <?php if (isset($galat_tambah['username'])): ?>
                            <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat_tambah['username']) ?></p>
                        <?php else: ?>
                            <p class="mt-space-2xs text-label-sm text-muted-foreground">Huruf kecil, angka, titik, garis bawah, atau tanda hubung.</p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="tambah-role" class="text-label-lg font-medium text-foreground">
                            Peran <span class="text-destructive" aria-hidden="true">*</span>
                        </label>
                        <?php $roleDipilih = (string) ($nilai_tambah['role'] ?? 'petugas_uks'); ?>
                        <select
                            id="tambah-role"
                            name="role"
                            required
                            class="<?= e($kelasInput($galat_tambah, 'role')) ?>"
                        >
                            <option value="petugas_uks" <?= $roleDipilih === 'petugas_uks' ? 'selected' : '' ?>>Petugas UKS</option>
                            <option value="kepala_uks" <?= $roleDipilih === 'kepala_uks' ? 'selected' : '' ?>>Kepala UKS</option>
                        </select>
                        <?php if (isset($galat_tambah['role'])): ?>
                            <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat_tambah['role']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="hidden md:block"></div>

                    <?php
                    $fieldSandi('tambah-sandi', 'sandi', 'Kata sandi sementara', 'new-password', $galat_tambah);
                    $fieldSandi('tambah-sandi-ulangi', 'sandi_ulangi', 'Ulangi kata sandi sementara', 'new-password', $galat_tambah);
                    ?>
                </div>

                <div class="mt-space-lg flex flex-wrap items-center gap-space-sm border-t border-border pt-space-lg">
                    <button
                        type="submit"
                        class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover active:bg-primary-hover <?= $gayaFokus ?>"
                    >
                        <?= icon('plus', 'size-[18px]') ?>
                        Tambah akun
                    </button>
                </div>
            </form>
        </section>

        <?php if ($reset !== null): ?>
            <!-- Reset sandi akun terpilih -->
            <section id="form-reset" class="rounded-2xl border border-border bg-card p-space-xl" aria-labelledby="judul-form-reset">
                <div class="flex flex-col gap-space-2xs">
                    <h2 id="judul-form-reset" class="text-headline-sm text-foreground">
                        Reset Kata Sandi: <?= e((string) $reset['nama']) ?>
                    </h2>
                    <p class="text-body-sm text-muted-foreground">
                        Akun <span class="font-medium text-foreground"><?= e((string) $reset['username']) ?></span>
                        akan memakai sandi sementara ini dan wajib menggantinya saat masuk berikutnya.
                    </p>
                </div>

                <?php if (isset($galat_reset['umum'])): ?>
                    <p class="mt-space-md flex items-start gap-space-sm rounded-[10px] border border-destructive/30 bg-destructive/5 px-space-md py-space-sm text-body-md text-destructive" role="alert">
                        <?= icon('alert', 'mt-0.5 size-4 shrink-0') ?>
                        <span><?= e($galat_reset['umum']) ?></span>
                    </p>
                <?php endif; ?>

                <form method="post" action="<?= e(base_url('akun/reset')) ?>" class="mt-space-lg">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $reset['id'] ?>">

                    <div class="grid gap-space-md md:grid-cols-2">
                        <?php
                        $fieldSandi('reset-sandi', 'sandi', 'Kata sandi sementara', 'new-password', $galat_reset);
                        $fieldSandi('reset-sandi-ulangi', 'sandi_ulangi', 'Ulangi kata sandi sementara', 'new-password', $galat_reset);
                        ?>
                    </div>

                    <div class="mt-space-lg flex flex-wrap items-center gap-space-sm border-t border-border pt-space-lg">
                        <button
                            type="submit"
                            class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover active:bg-primary-hover <?= $gayaFokus ?>"
                        >
                            <?= icon('key', 'size-[18px]') ?>
                            Reset kata sandi
                        </button>
                        <a
                            href="<?= e(base_url('akun') . '#tabel-akun') ?>"
                            class="inline-flex h-[42px] items-center rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors hover:bg-muted <?= $gayaFokus ?>"
                        >Batal</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <!-- Tabel akun -->
        <div id="tabel-akun" class="overflow-hidden rounded-2xl border border-border bg-card">
            <?php if ($daftar === []): ?>
                <div class="flex flex-col items-center justify-center px-space-xl py-16 text-center">
                    <div class="mb-space-md flex size-14 items-center justify-center rounded-full bg-muted text-primary">
                        <?= icon('users', 'size-7') ?>
                    </div>
                    <h2 class="text-headline-sm text-balance text-foreground">Belum ada akun</h2>
                    <p class="mt-space-xs max-w-md text-body-md text-pretty text-muted-foreground">
                        Tambahkan akun lewat form di atas.
                    </p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                                <th scope="col" class="px-space-xl py-space-md font-semibold">Nama</th>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Nama pengguna</th>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Peran</th>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Status</th>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Kata sandi</th>
                                <th scope="col" class="px-space-xl py-space-md text-right font-semibold">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border text-body-md">
                            <?php foreach ($daftar as $baris): ?>
                                <?php
                                $idBaris    = (int) $baris['id'];
                                $aktif      = (int) $baris['aktif'];
                                $wajib      = (int) $baris['harus_ganti_sandi'];
                                $akunSendiri = $idBaris === $penggunaId;
                                ?>
                                <tr class="transition-colors duration-200 hover:bg-muted/50">
                                    <td class="px-space-xl py-space-md">
                                        <span class="font-medium text-foreground"><?= e((string) $baris['nama']) ?></span>
                                        <?php if ($akunSendiri): ?>
                                            <span class="ml-space-xs rounded-full bg-muted px-space-xs py-0.5 text-[10px] font-semibold uppercase tracking-wide text-muted-foreground">Anda</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="whitespace-nowrap px-space-md py-space-md font-mono text-body-sm text-muted-foreground"><?= e((string) $baris['username']) ?></td>
                                    <td class="whitespace-nowrap px-space-md py-space-md text-muted-foreground">
                                        <?= e($labelPeran[(string) $baris['role']] ?? (string) $baris['role']) ?>
                                    </td>
                                    <td class="whitespace-nowrap px-space-md py-space-md"><?= $statusChip($aktif) ?></td>
                                    <td class="whitespace-nowrap px-space-md py-space-md"><?= $sandiChip($wajib) ?></td>
                                    <td class="whitespace-nowrap px-space-xl py-space-md">
                                        <div class="flex flex-wrap items-center justify-end gap-space-xs">
                                            <a
                                                href="<?= e(base_url('akun?edit=' . $idBaris) . '#form-identitas') ?>"
                                                class="<?= $gayaTombolKecil ?>"
                                            >
                                                <?= icon('pen', 'size-4') ?>
                                                Ubah
                                            </a>
                                            <?php if ($akunSendiri): ?>
                                                <span class="text-label-sm text-muted-foreground">Sandi lewat form di atas</span>
                                            <?php else: ?>
                                                <a
                                                    href="<?= e(base_url('akun?reset=' . $idBaris) . '#form-reset') ?>"
                                                    class="<?= $gayaTombolKecil ?>"
                                                >
                                                    <?= icon('key', 'size-4') ?>
                                                    Reset sandi
                                                </a>
                                                <form method="post" action="<?= e(base_url('akun/status')) ?>" class="inline-flex">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                    <input type="hidden" name="id" value="<?= $idBaris ?>">
                                                    <input type="hidden" name="aktif" value="<?= $aktif === 1 ? '0' : '1' ?>">
                                                    <button
                                                        type="submit"
                                                        class="<?= $gayaTombolKecil ?> <?= $aktif === 1 ? 'text-muted-foreground hover:text-destructive' : 'text-primary' ?>"
                                                    >
                                                        <?= icon($aktif === 1 ? 'minus' : 'check', 'size-4') ?>
                                                        <?= $aktif === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
