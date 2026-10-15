<?php
/** @var array<string,string> $galat */
/** @var array<string,mixed> $nilai */
/** @var list<array<string,mixed>> $duplikat */
/** @var list<string> $kelas */
/** @var bool $boleh_lengkap */
$galat    = $galat ?? [];
$nilai    = $nilai ?? ['nama' => '', 'kelas' => '', 'nisn' => ''];
$duplikat = $duplikat ?? [];
$kelas    = $kelas ?? [];
$boleh_lengkap = $boleh_lengkap ?? false;

$nama  = (string) ($nilai['nama'] ?? '');
$kls   = (string) ($nilai['kelas'] ?? '');
$nisn  = (string) ($nilai['nisn'] ?? '');

/** Kelas field dengan penanda galat. */
$kelasInput = static function (string $field) use ($galat): string {
    $dasar = 'mt-space-2xs h-[42px] w-full rounded-[10px] border bg-card px-space-md text-body-md text-foreground outline-none transition-all focus:ring-1';
    return isset($galat[$field])
        ? $dasar . ' border-destructive focus:border-destructive focus:ring-destructive'
        : $dasar . ' border-input focus:border-primary focus:ring-primary';
};
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col">
        <nav class="mb-space-sm flex items-center gap-space-xs text-label-md text-muted-foreground" aria-label="Remah roti">
            <a href="<?= e(base_url('siswa')) ?>" class="hover:text-primary hover:underline">Daftar Siswa</a>
            <span aria-hidden="true">/</span>
            <span class="text-foreground">Tambah siswa</span>
        </nav>
        <h1 class="text-headline-lg tracking-tight text-foreground">Tambah Siswa</h1>
        <p class="mt-space-2xs max-w-2xl text-body-md text-muted-foreground">
            Isi nama dan kelas saja sudah cukup untuk mencatat layanan hari ini.
            Data yang ditambahkan cepat akan ditandai <strong class="font-semibold text-belum-fg">belum terverifikasi</strong>
            sampai dicocokkan dengan daftar resmi oleh Kepala UKS.
        </p>
    </div>

    <?php if ($duplikat !== []): ?>
        <div class="rounded-2xl border border-dashed border-belum-line bg-belum-bg p-space-lg">
            <div class="flex items-start gap-space-sm">
                <span class="mt-0.5 shrink-0 text-belum-fg"><?= icon('alert', 'size-5') ?></span>
                <div class="flex flex-col gap-space-sm">
                    <div>
                        <p class="text-label-lg font-semibold text-belum-fg">Nama ini sudah ada</p>
                        <p class="text-body-sm text-belum-fg">
                            Aplikasi tidak menggabungkan otomatis. Periksa dulu: mungkin siswa yang sama, mungkin memang nama kembar.
                            Bila memang siswa yang sama, buka datanya di bawah ini daripada membuat baris baru.
                        </p>
                    </div>
                    <ul class="flex flex-col gap-space-xs">
                        <?php foreach ($duplikat as $d): ?>
                            <li>
                                <a
                                    href="<?= e(base_url('siswa/' . (int) $d['id'])) ?>"
                                    class="inline-flex flex-wrap items-center gap-space-xs rounded-[10px] border border-belum-line bg-card px-space-md py-space-xs text-label-md font-medium text-foreground hover:border-primary"
                                >
                                    <?= e((string) $d['nama']) ?>
                                    <span class="text-muted-foreground">· <?= e((string) $d['kelas']) ?></span>
                                    <span class="font-mono text-code-sm text-muted-foreground"><?= $d['nisn'] !== null && $d['nisn'] !== '' ? e((string) $d['nisn']) : 'tanpa NISN' ?></span>
                                    <span class="text-primary">Buka</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(base_url('siswa/baru')) ?>" class="max-w-2xl rounded-2xl border border-border bg-card p-space-xl shadow-card">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php if ($duplikat !== []): ?>
            <?php /* Peringatan sudah dibaca: kirim penanda supaya penyimpanan dilanjutkan. */ ?>
            <input type="hidden" name="konfirmasi_duplikat" value="1">
        <?php endif; ?>

        <div class="flex flex-col gap-space-lg">
            <div>
                <label for="nama" class="text-label-lg font-medium text-foreground">
                    Nama lengkap <span class="text-destructive" aria-hidden="true">*</span>
                </label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    required
                    maxlength="120"
                    autocomplete="off"
                    value="<?= e($nama) ?>"
                    class="<?= e($kelasInput('nama')) ?>"
                    placeholder="Contoh: ABIZAR ZAHRAN EFENDI"
                >
                <?php if (isset($galat['nama'])): ?>
                    <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['nama']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="kelas" class="text-label-lg font-medium text-foreground">
                    Kelas <span class="text-destructive" aria-hidden="true">*</span>
                </label>
                <input
                    id="kelas"
                    name="kelas"
                    type="text"
                    required
                    maxlength="30"
                    autocomplete="off"
                    list="daftar-kelas"
                    value="<?= e($kls) ?>"
                    class="<?= e($kelasInput('kelas')) ?>"
                    placeholder="Contoh: 7A"
                >
                <datalist id="daftar-kelas">
                    <?php foreach ($kelas as $k): ?>
                        <option value="<?= e($k) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <?php if (isset($galat['kelas'])): ?>
                    <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['kelas']) ?></p>
                <?php else: ?>
                    <p class="mt-space-2xs text-label-sm text-muted-foreground">Ditulis seperti 7A, 7B, atau 8.</p>
                <?php endif; ?>
            </div>

            <?php if ($boleh_lengkap): ?>
                <div>
                    <label for="nisn" class="text-label-lg font-medium text-foreground">
                        NISN <span class="text-muted-foreground">(opsional)</span>
                    </label>
                    <input
                        id="nisn"
                        name="nisn"
                        type="text"
                        inputmode="numeric"
                        maxlength="30"
                        autocomplete="off"
                        value="<?= e($nisn) ?>"
                        class="<?= e($kelasInput('nisn')) ?> font-mono"
                        placeholder="Contoh: 0134407329"
                    >
                    <?php if (isset($galat['nisn'])): ?>
                        <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['nisn']) ?></p>
                    <?php else: ?>
                        <p class="mt-space-2xs text-label-sm text-muted-foreground">Kosongkan bila belum tahu. NISN tidak dapat diubah setelah tersimpan.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-space-xl flex flex-wrap items-center gap-space-sm border-t border-border pt-space-lg">
            <button
                type="submit"
                class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
            >
                <?= icon('plus', 'size-[18px]') ?>
                <?= $duplikat !== [] ? 'Tetap simpan sebagai siswa baru' : 'Simpan siswa' ?>
            </button>
            <a
                href="<?= e(base_url('siswa')) ?>"
                class="inline-flex h-[42px] items-center rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors hover:bg-muted"
            >Batal</a>
        </div>
    </form>
</div>
