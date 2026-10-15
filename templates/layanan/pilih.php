<?php
/**
 * Langkah pertama Catat Layanan: memilih siswa.
 *
 * Dipisah dari form utama dengan sengaja. Kesalahan paling mahal di sini
 * adalah menempelkan catatan ke siswa yang salah, jadi siswa dipilih lebih
 * dulu, ditampilkan besar-besar di form, dan baru kemudian diisi keluhannya.
 *
 * @var array<string,mixed>            $hasil
 * @var array<string,string>           $filter
 * @var list<string>                   $kelas
 * @var array<string,string>           $galat
 * @var array<string,mixed>            $nilai
 * @var list<array<string,mixed>>      $duplikat
 * @var bool                           $boleh_lengkap
 */
$galat         = $galat ?? [];
$duplikat      = $duplikat ?? [];
$nilai         = $nilai ?? ['nama' => '', 'kelas' => '', 'nisn' => ''];
$boleh_lengkap = $boleh_lengkap ?? false;

$inp = 'h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary';

$kataKunci = trim((string) ($filter['q'] ?? ''));

/** Menyusun URL kembali ke halaman ini dengan kata kunci tertentu. */
$tautan = static function (array $tambahan = []) use ($filter): string {
    $kueri = array_filter([
        'q'     => $filter['q'] ?? '',
        'kelas' => $filter['kelas'] ?? '',
    ], static fn ($v): bool => $v !== '');

    return base_url('layanan/baru') . ($kueri === [] && $tambahan === [] ? '' : '?' . http_build_query($kueri + $tambahan));
};
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col">
        <nav class="mb-space-sm flex items-center gap-space-xs text-label-md text-muted-foreground" aria-label="Remah roti">
            <span class="text-foreground">Catat Layanan</span>
        </nav>

        <h1 class="text-headline-lg tracking-tight text-foreground">Catat layanan</h1>
        <p class="mt-space-2xs text-body-md text-muted-foreground">
            Langkah 1 dari 2. Pilih siswa yang dilayani, lalu isi catatan kunjungannya.
        </p>
    </div>

    <div class="grid gap-space-xl lg:grid-cols-3">
        <!-- Pencarian -->
        <div class="flex flex-col gap-space-lg lg:col-span-2">
            <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
                <div class="border-b border-border px-space-xl py-space-lg">
                    <form method="get" action="<?= e(base_url('layanan/baru')) ?>" class="flex flex-col gap-space-sm sm:flex-row sm:items-center">
                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute left-space-md top-1/2 -translate-y-1/2 text-muted-foreground">
                                <?= icon('search', 'size-4') ?>
                            </span>
                            <input type="search" name="q" value="<?= e($kataKunci) ?>" autocomplete="off" autofocus
                                placeholder="Cari nama atau NISN siswa"
                                class="<?= e($inp) ?> pl-10">
                        </div>

                        <?php if ($kelas !== []): ?>
                            <select name="kelas" class="<?= e($inp) ?> sm:max-w-[9rem]">
                                <option value="">Semua kelas</option>
                                <?php foreach ($kelas as $k): ?>
                                    <option value="<?= e($k) ?>" <?= ($filter['kelas'] ?? '') === $k ? 'selected' : '' ?>><?= e($k) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>

                        <button type="submit"
                            class="inline-flex h-[42px] shrink-0 items-center justify-center gap-space-xs rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
                            <?= icon('search', 'size-[18px]') ?>
                            Cari
                        </button>
                    </form>
                </div>

                <?php if ($hasil['baris'] === []): ?>
                    <div class="flex flex-col items-center justify-center px-space-xl py-16 text-center">
                        <div class="mb-space-md flex size-14 items-center justify-center rounded-full bg-muted text-primary">
                            <?= icon('users', 'size-7') ?>
                        </div>
                        <h2 class="text-headline-sm text-foreground">Siswa tidak ditemukan</h2>
                        <p class="mt-space-xs max-w-md text-body-md text-muted-foreground">
                            <?= $kataKunci !== ''
                                ? 'Tidak ada siswa yang cocok dengan pencarian Anda. Coba kata kunci lain, atau tambahkan siswa baru lewat panel di samping.'
                                : 'Ketik nama atau NISN siswa pada kotak pencarian di atas.' ?>
                        </p>
                    </div>
                <?php else: ?>
                    <ul class="divide-y divide-border">
                        <?php foreach ($hasil['baris'] as $s): ?>
                            <li>
                                <a href="<?= e(base_url('layanan/baru') . '?siswa=' . (int) $s['id']) ?>"
                                    class="flex items-center justify-between gap-space-lg px-space-xl py-space-md transition-colors hover:bg-muted/50">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-space-sm">
                                            <span class="text-body-md font-semibold text-foreground"><?= e((string) $s['nama']) ?></span>
                                            <?php if ((int) $s['terverifikasi'] !== 1): ?>
                                                <?= verify_chip() ?>
                                            <?php endif; ?>
                                            <?php if ((string) $s['status'] !== 'aktif'): ?>
                                                <?= siswa_status_chip((string) $s['status']) ?>
                                            <?php endif; ?>
                                        </div>
                                        <p class="mt-space-2xs text-label-md text-muted-foreground">
                                            Kelas <?= e((string) $s['kelas']) ?>
                                            &middot;
                                            <?= $s['nisn'] !== null && $s['nisn'] !== '' ? 'NISN <span class="font-mono text-code-sm">' . e((string) $s['nisn']) . '</span>' : 'NISN belum ada' ?>
                                            &middot;
                                            <?= (int) $s['jumlah_layanan'] ?> layanan
                                        </p>
                                    </div>
                                    <span class="inline-flex shrink-0 items-center gap-space-xs whitespace-nowrap text-label-md font-semibold text-primary">
                                        Pilih
                                        <?= icon('chevron-right', 'size-4') ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if ((int) $hasil['total_halaman'] > 1): ?>
                        <div class="flex items-center justify-between gap-space-md border-t border-border px-space-xl py-space-md text-label-md text-muted-foreground">
                            <span>Halaman <?= (int) $hasil['halaman'] ?> dari <?= (int) $hasil['total_halaman'] ?> &middot; <?= (int) $hasil['total'] ?> siswa</span>
                            <div class="flex items-center gap-space-xs">
                                <?php if ((int) $hasil['halaman'] > 1): ?>
                                    <a href="<?= e($tautan(['halaman' => (int) $hasil['halaman'] - 1])) ?>"
                                        class="inline-flex h-[34px] items-center rounded-[10px] border border-border px-space-md font-semibold text-primary hover:bg-muted">Sebelumnya</a>
                                <?php endif; ?>
                                <?php if ((int) $hasil['halaman'] < (int) $hasil['total_halaman']): ?>
                                    <a href="<?= e($tautan(['halaman' => (int) $hasil['halaman'] + 1])) ?>"
                                        class="inline-flex h-[34px] items-center rounded-[10px] border border-border px-space-md font-semibold text-primary hover:bg-muted">Berikutnya</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tambah cepat siswa -->
        <div class="flex flex-col gap-space-lg">
            <div class="rounded-2xl border border-dashed border-belum-line bg-card p-space-xl shadow-card">
                <div class="flex items-start gap-space-sm">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-belum-bg text-belum-fg">
                        <?= icon('plus', 'size-5') ?>
                    </span>
                    <div>
                        <h2 class="text-headline-sm text-foreground">Siswa belum terdaftar?</h2>
                        <p class="mt-space-2xs text-body-sm text-muted-foreground">
                            Tambahkan nama dan kelas saja supaya layanan hari ini tetap tercatat. Data ini ditandai
                            belum terverifikasi dan dicocokkan oleh Kepala UKS nanti.
                        </p>
                    </div>
                </div>

                <form method="post" action="<?= e(base_url('siswa/baru')) ?>" class="mt-space-lg flex flex-col gap-space-md">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <!-- Setelah tersimpan, langsung kembali ke form layanan siswa baru itu. -->
                    <input type="hidden" name="lanjut" value="layanan">

                    <div>
                        <label for="cepat-nama" class="text-label-sm font-medium text-muted-foreground">Nama lengkap</label>
                        <input id="cepat-nama" name="nama" type="text" maxlength="120" value="<?= e((string) $nilai['nama']) ?>"
                            class="<?= e($inp) ?> mt-space-2xs">
                        <?php if (isset($galat['nama'])): ?>
                            <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['nama']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="cepat-kelas" class="text-label-sm font-medium text-muted-foreground">Kelas</label>
                        <input id="cepat-kelas" name="kelas" type="text" maxlength="30" value="<?= e((string) $nilai['kelas']) ?>"
                            placeholder="Contoh: 7A"
                            class="<?= e($inp) ?> mt-space-2xs">
                        <?php if (isset($galat['kelas'])): ?>
                            <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['kelas']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($boleh_lengkap): ?>
                        <div>
                            <label for="cepat-nisn" class="text-label-sm font-medium text-muted-foreground">NISN (opsional)</label>
                            <input id="cepat-nisn" name="nisn" type="text" inputmode="numeric" maxlength="30" value="<?= e((string) $nilai['nisn']) ?>"
                                class="<?= e($inp) ?> mt-space-2xs font-mono">
                            <?php if (isset($galat['nisn'])): ?>
                                <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['nisn']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($duplikat !== []): ?>
                        <div class="rounded-[10px] border border-dashed border-belum-line bg-belum-bg px-space-md py-space-sm text-belum-fg">
                            <p class="text-label-lg font-semibold">Nama serupa sudah ada</p>
                            <ul class="mt-space-2xs list-disc pl-5 text-body-sm">
                                <?php foreach ($duplikat as $d): ?>
                                    <li><?= e((string) $d['nama']) ?> (kelas <?= e((string) $d['kelas']) ?>)</li>
                                <?php endforeach; ?>
                            </ul>
                            <label class="mt-space-sm flex items-start gap-space-sm text-body-sm">
                                <input type="checkbox" name="konfirmasi_duplikat" value="1" class="mt-1 size-4 accent-[#264541]">
                                <span>Ya, ini orang yang berbeda. Tetap tambahkan.</span>
                            </label>
                        </div>
                    <?php endif; ?>

                    <button type="submit"
                        class="inline-flex h-[42px] items-center justify-center gap-space-sm rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors hover:bg-muted">
                        <?= icon('plus', 'size-[18px]') ?>
                        Tambah &amp; lanjut catat
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
