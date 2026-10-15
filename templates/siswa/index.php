<?php
/** @var array<string,mixed> $hasil */
/** @var array<string,mixed> $filter */
/** @var array<string,mixed> $ringkasan */
/** @var list<string> $kelas */
$hasil     = $hasil ?? [];
$filter    = $filter ?? [];
$ringkasan = $ringkasan ?? ['total' => 0, 'aktif' => 0, 'belum' => 0, 'nonaktif' => 0];
$kelas     = $kelas ?? [];

$q          = (string) ($filter['q'] ?? '');
$fKelas     = (string) ($filter['kelas'] ?? '');
$fStatus    = (string) ($filter['status'] ?? 'aktif');
$fVerifikasi = (string) ($filter['verifikasi'] ?? '');

$baris        = $hasil['baris'] ?? [];
$total        = (int) ($hasil['total'] ?? 0);
$halaman      = (int) ($hasil['halaman'] ?? 1);
$totalHalaman = (int) ($hasil['total_halaman'] ?? 1);

/** Menyusun ulang URL daftar dengan satu filter diganti. */
$tautanHalaman = static function (int $nomor) use ($q, $fKelas, $fStatus, $fVerifikasi): string {
    return base_url('siswa?' . http_build_query(array_filter([
        'q'          => $q,
        'kelas'      => $fKelas,
        'status'     => $fStatus,
        'verifikasi' => $fVerifikasi,
        'halaman'    => $nomor,
    ], static fn ($v): bool => $v !== '' && $v !== null)));
};
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col justify-between gap-space-lg md:flex-row md:items-end">
        <div class="flex flex-col">
            <?php if ($fVerifikasi === 'belum'): ?>
                <h1 class="text-headline-lg tracking-tight text-foreground">Verifikasi Siswa</h1>
                <p class="mt-space-2xs text-body-md text-muted-foreground">
                    Siswa yang dicatat cepat saat melayani belum punya NISN. Buka datanya, lalu
                    lengkapi NISN dari daftar resmi agar catatannya terhubung dengan benar.
                </p>
            <?php else: ?>
                <h1 class="text-headline-lg tracking-tight text-foreground">Daftar Siswa</h1>
                <p class="mt-space-2xs text-body-md text-muted-foreground">
                    Cari siswa berdasarkan nama atau NISN, lalu buka riwayat layanannya.
                </p>
            <?php endif; ?>
        </div>

        <a
            href="<?= e(base_url('siswa/baru')) ?>"
            class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
        >
            <?= icon('plus', 'size-[18px]') ?>
            Tambah siswa
        </a>
    </div>

    <!-- Ringkasan -->
    <div class="grid grid-cols-2 gap-space-md sm:grid-cols-4">
        <?php
        $kartu = [
            ['label' => 'Total siswa',  'nilai' => (int) $ringkasan['total']],
            ['label' => 'Aktif',        'nilai' => (int) $ringkasan['aktif']],
            ['label' => 'Belum verifikasi', 'nilai' => (int) $ringkasan['belum']],
            ['label' => 'Nonaktif',     'nilai' => (int) $ringkasan['nonaktif']],
        ];
        ?>
        <?php foreach ($kartu as $k): ?>
            <div class="rounded-2xl border border-border bg-card p-space-lg shadow-card">
                <p class="text-label-sm uppercase tracking-wide text-muted-foreground"><?= e($k['label']) ?></p>
                <p class="mt-space-2xs text-headline-lg tracking-tight text-foreground"><?= (int) $k['nilai'] ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pencarian & saringan -->
    <form method="get" action="<?= e(base_url('siswa')) ?>" class="rounded-2xl border border-border bg-card p-space-lg shadow-card">
        <div class="grid gap-space-md md:grid-cols-5">
            <div class="md:col-span-2">
                <label for="q" class="text-label-sm font-medium text-muted-foreground">Cari</label>
                <div class="relative mt-space-2xs flex items-center">
                    <span class="pointer-events-none absolute left-space-md text-muted-foreground">
                        <?= icon('search', 'size-5') ?>
                    </span>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="<?= e($q) ?>"
                        placeholder="Nama atau NISN"
                        class="h-[42px] w-full rounded-[10px] border border-input bg-card pl-10 pr-space-md text-body-md text-foreground outline-none transition-all focus:border-primary focus:ring-1 focus:ring-primary"
                    >
                </div>
            </div>

            <div>
                <label for="kelas" class="text-label-sm font-medium text-muted-foreground">Kelas</label>
                <select
                    id="kelas"
                    name="kelas"
                    class="mt-space-2xs h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none transition-all focus:border-primary focus:ring-1 focus:ring-primary"
                >
                    <option value="">Semua kelas</option>
                    <?php foreach ($kelas as $k): ?>
                        <option value="<?= e($k) ?>" <?= $k === $fKelas ? 'selected' : '' ?>><?= e($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="status" class="text-label-sm font-medium text-muted-foreground">Status</label>
                <select
                    id="status"
                    name="status"
                    class="mt-space-2xs h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none transition-all focus:border-primary focus:ring-1 focus:ring-primary"
                >
                    <?php
                    $pilihanStatus = [
                        'aktif'    => 'Aktif',
                        'lulus'    => 'Lulus',
                        'pindah'   => 'Pindah',
                        'nonaktif' => 'Nonaktif',
                        ''         => 'Semua status',
                    ];
                    ?>
                    <?php foreach ($pilihanStatus as $nilai => $label): ?>
                        <option value="<?= e((string) $nilai) ?>" <?= (string) $nilai === $fStatus ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="verifikasi" class="text-label-sm font-medium text-muted-foreground">Verifikasi</label>
                <select
                    id="verifikasi"
                    name="verifikasi"
                    class="mt-space-2xs h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none transition-all focus:border-primary focus:ring-1 focus:ring-primary"
                >
                    <?php
                    $pilihanVerif = ['' => 'Semua', 'belum' => 'Belum terverifikasi', 'sudah' => 'Sudah terverifikasi'];
                    ?>
                    <?php foreach ($pilihanVerif as $nilai => $label): ?>
                        <option value="<?= e((string) $nilai) ?>" <?= (string) $nilai === $fVerifikasi ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="mt-space-lg flex flex-wrap items-center gap-space-sm">
            <button
                type="submit"
                class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
            >
                <?= icon('search', 'size-[18px]') ?>
                Cari
            </button>
            <a
                href="<?= e(base_url('siswa')) ?>"
                class="inline-flex h-[42px] items-center rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors hover:bg-muted"
            >
                Bersihkan
            </a>
            <span class="ml-auto text-label-md text-muted-foreground"><?= $total ?> siswa ditemukan</span>
        </div>
    </form>

    <!-- Tabel -->
    <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                        <th scope="col" class="px-space-xl py-space-md font-semibold">Nama</th>
                        <th scope="col" class="px-space-md py-space-md font-semibold">NISN</th>
                        <th scope="col" class="px-space-md py-space-md font-semibold">Kelas</th>
                        <th scope="col" class="px-space-md py-space-md font-semibold">Status</th>
                        <th scope="col" class="px-space-md py-space-md text-right font-semibold">Layanan</th>
                        <th scope="col" class="px-space-md py-space-md font-semibold">Terakhir</th>
                        <th scope="col" class="px-space-xl py-space-md text-right font-semibold">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border text-body-md">
                    <?php if ($baris === []): ?>
                        <tr>
                            <td colspan="7" class="px-space-xl py-12 text-center text-body-md text-muted-foreground">
                                Tidak ada siswa yang cocok dengan pencarian ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($baris as $s): ?>
                            <tr class="transition-colors hover:bg-muted/50">
                                <td class="px-space-xl py-space-md">
                                    <div class="flex flex-wrap items-center gap-space-xs">
                                        <a
                                            href="<?= e(base_url('siswa/' . (int) $s['id'])) ?>"
                                            class="font-medium text-foreground hover:text-primary hover:underline"
                                        ><?= e((string) $s['nama']) ?></a>
                                        <?php if ((int) $s['terverifikasi'] !== 1): ?>
                                            <?= verify_chip() ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-space-md py-space-md font-mono text-code-sm text-muted-foreground">
                                    <?= $s['nisn'] !== null && $s['nisn'] !== '' ? e((string) $s['nisn']) : '-' ?>
                                </td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-label-md text-muted-foreground"><?= e((string) $s['kelas']) ?></td>
                                <td class="whitespace-nowrap px-space-md py-space-md"><?= siswa_status_chip((string) $s['status']) ?></td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-sm text-foreground"><?= (int) $s['jumlah_layanan'] ?></td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-body-sm text-muted-foreground">
                                    <?= $s['terakhir'] ? e(format_tanggal_id((string) $s['terakhir'], 'short')) : '-' ?>
                                </td>
                                <td class="whitespace-nowrap px-space-xl py-space-md text-right">
                                    <a
                                        href="<?= e(base_url('siswa/' . (int) $s['id'])) ?>"
                                        class="inline-flex h-8 items-center rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted"
                                    >Riwayat</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalHalaman > 1): ?>
            <div class="flex items-center justify-between border-t border-border px-space-xl py-space-md">
                <p class="text-label-md text-muted-foreground">Halaman <?= $halaman ?> dari <?= $totalHalaman ?></p>
                <div class="flex items-center gap-space-sm">
                    <?php if ($halaman > 1): ?>
                        <a href="<?= e($tautanHalaman($halaman - 1)) ?>" class="inline-flex h-9 items-center rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">Sebelumnya</a>
                    <?php endif; ?>
                    <?php if ($halaman < $totalHalaman): ?>
                        <a href="<?= e($tautanHalaman($halaman + 1)) ?>" class="inline-flex h-9 items-center rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">Berikutnya</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
