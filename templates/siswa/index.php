<?php
/** @var array<string,mixed> $hasil */
/** @var array<string,mixed> $filter */
/** @var array<string,mixed> $ringkasan */
/** @var list<string> $kelas */
/** @var bool $boleh_koreksi */
$hasil         = $hasil ?? [];
$filter        = $filter ?? [];
$ringkasan     = $ringkasan ?? ['total' => 0, 'aktif' => 0, 'belum' => 0, 'sudah' => 0, 'nonaktif' => 0];
$kelas         = $kelas ?? [];
$boleh_koreksi = $boleh_koreksi ?? false;

$q           = (string) ($filter['q'] ?? '');
$fKelas      = (string) ($filter['kelas'] ?? '');
$fStatus     = (string) ($filter['status'] ?? 'aktif');
$fVerifikasi = (string) ($filter['verifikasi'] ?? '');

/*
 | Halaman ini melayani dua pekerjaan yang berbeda:
 |
 |   * Daftar Siswa - pencarian dan penelusuran riwayat (bawaan).
 |   * Verifikasi    - rekonsiliasi entri cepat dengan daftar resmi.
 |
 | Keduanya sengaja memakai SATU daftar (lihat public/index.php), supaya
 | tidak ada dua tabel yang harus dijaga tetap sama. Yang berbeda hanya
 | penekanannya, dan itu ditentukan oleh `$fVerifikasi`: `belum` berarti
 | ini antrean kerja, `sudah` berarti arsip yang sudah sah.
 */
$modeVerifikasi = in_array($fVerifikasi, ['belum', 'sudah'], true);
$antrean        = $fVerifikasi === 'belum';

$baris        = $hasil['baris'] ?? [];
$total        = (int) ($hasil['total'] ?? 0);
$halaman      = (int) ($hasil['halaman'] ?? 1);
$totalHalaman = (int) ($hasil['total_halaman'] ?? 1);

/*
 | Status selalu punya nilai, jadi yang dianggap "saringan pengguna" hanya
 | pencarian dan kelas. Dipakai untuk memilih pesan saat daftar kosong:
 | antrean yang tuntas bukan kegagalan pencarian.
 */
$adaSaringan = $q !== '' || $fKelas !== '';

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

/**
 * Tautan pindah scope Verifikasi.
 *
 * Status sengaja tidak dibawa: bawaannya berbeda di tiap scope, dan membawa
 * saringan status yang sama justru menyembunyikan baris yang baru muncul.
 */
$tautanScope = static function (string $nilai) use ($q, $fKelas): string {
    $isi = array_filter([
        'q'          => $q,
        'kelas'      => $fKelas,
        'verifikasi' => $nilai,
    ], static fn ($v): bool => $v !== '' && $v !== null);

    // Tanpa parameter sama sekali, tautannya cukup /siswa (bukan /siswa?).
    return base_url($isi === [] ? 'siswa' : 'siswa?' . http_build_query($isi));
};

// "Bersihkan" hanya membersihkan pencarian dan kelas. Di mode Verifikasi
// scope-nya dipertahankan, supaya pengguna tidak terlempar ke daftar biasa
// tanpa sadar (dulu tautannya selalu ke /siswa).
$tautanBersih = $modeVerifikasi ? $tautanScope($fVerifikasi) : base_url('siswa');

$totalSiswa = (int) $ringkasan['total'];
$sudahSiswa = (int) $ringkasan['sudah'];
$belumSiswa = (int) $ringkasan['belum'];
$persen     = $totalSiswa > 0 ? (int) round($sudahSiswa / $totalSiswa * 100) : 0;

// Pesan saat daftar kosong, dipilih menurut pekerjaan yang sedang dibuka.
if ($adaSaringan) {
    $judulKosong = 'Tidak ada siswa yang cocok';
    $pesanKosong = 'Coba ubah kata pencarian atau kelasnya, lalu cari lagi.';
} elseif ($antrean) {
    $judulKosong = 'Semua siswa sudah terverifikasi';
    $pesanKosong = 'Tidak ada data siswa yang menunggu rekonsiliasi saat ini.';
} elseif ($fVerifikasi === 'sudah') {
    $judulKosong = 'Belum ada siswa terverifikasi';
    $pesanKosong = 'Siswa yang datanya sudah dicocokkan dengan daftar resmi akan tampil di sini.';
} else {
    $judulKosong = 'Belum ada data siswa';
    $pesanKosong = 'Daftar siswa masih kosong.';
}

// Gaya tautan yang berulang dipakai beberapa kali di halaman ini.
$gayaTautanUtama = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card';
$gayaTombolKecil = 'inline-flex h-8 items-center rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted active:bg-accent ' . $gayaTautanUtama;
$gayaTautanScope = 'inline-flex h-9 whitespace-nowrap items-center rounded-[8px] px-space-lg text-label-lg font-semibold transition-colors ' . $gayaTautanUtama;
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col justify-between gap-space-lg md:flex-row md:items-end">
        <div class="flex flex-col">
            <?php if ($modeVerifikasi): ?>
                <h1 class="text-headline-lg text-balance tracking-tight text-foreground">Verifikasi Siswa</h1>
                <p class="mt-space-2xs max-w-2xl text-body-md text-pretty text-muted-foreground">
                    <?php if ($antrean): ?>
                        Siswa yang dicatat cepat saat melayani belum punya NISN. Cocokkan dengan daftar
                        resmi, lalu tandai terverifikasi agar catatannya terhubung dengan benar.
                    <?php else: ?>
                        Data siswa yang sudah dicocokkan dengan daftar resmi dan dianggap sah.
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <h1 class="text-headline-lg text-balance tracking-tight text-foreground">Daftar Siswa</h1>
                <p class="mt-space-2xs max-w-2xl text-body-md text-pretty text-muted-foreground">
                    Cari siswa berdasarkan nama atau NISN, lalu buka riwayat layanannya.
                </p>
            <?php endif; ?>
        </div>

        <?php
        // Menambah siswa adalah tindakan sekunder di halaman Verifikasi: di
        // sana yang dicari justru catatan yang sudah ada, bukan yang baru.
        $kelasTombolTambah = $modeVerifikasi
            ? 'border border-border bg-card text-primary hover:bg-muted active:bg-accent'
            : 'bg-primary text-primary-foreground hover:bg-primary-hover active:bg-primary-hover';
        ?>
        <a
            href="<?= e(base_url('siswa/baru')) ?>"
            class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] px-space-lg text-label-lg font-semibold transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background <?= $kelasTombolTambah ?>"
        >
            <?= icon('plus', 'size-[18px]') ?>
            Tambah siswa
        </a>
    </div>

    <?php if ($modeVerifikasi): ?>
        <!-- Ringkasan antrean: angka yang berguna untuk pekerjaan ini, bukan
             hitungan seluruh sekolah seperti pada daftar biasa. -->
        <div class="flex flex-col gap-space-md">
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-3">
                <?php
                $kartuAntrean = [
                    [
                        'label' => 'Menunggu verifikasi',
                        'nilai' => $belumSiswa,
                        'tint'  => $belumSiswa > 0 ? 'border-belum-line bg-belum-bg text-belum-fg' : '',
                    ],
                    ['label' => 'Sudah terverifikasi', 'nilai' => $sudahSiswa, 'tint' => ''],
                    ['label' => 'Total siswa',         'nilai' => $totalSiswa, 'tint' => ''],
                ];
                ?>
                <?php foreach ($kartuAntrean as $k): ?>
                    <div class="rounded-2xl border border-border bg-card p-space-lg shadow-card <?= $k['tint'] ?>">
                        <p class="text-label-sm uppercase tracking-wide <?= $k['tint'] === '' ? 'text-muted-foreground' : '' ?>"><?= e($k['label']) ?></p>
                        <p class="mt-space-2xs font-mono text-headline-lg tracking-tight"><?= (int) $k['nilai'] ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="rounded-2xl border border-border bg-card p-space-lg shadow-card">
                <div class="flex flex-wrap items-baseline justify-between gap-space-sm">
                    <p class="text-label-lg font-semibold text-foreground">Progres verifikasi</p>
                    <p class="text-label-md text-muted-foreground">
                        <span class="font-mono text-code-sm text-foreground"><?= $sudahSiswa ?></span>
                        dari <?= $totalSiswa ?> siswa
                    </p>
                </div>

                <div
                    class="mt-space-md h-2 w-full overflow-hidden rounded-full bg-muted"
                    role="progressbar"
                    aria-valuenow="<?= $persen ?>"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Progres verifikasi data siswa"
                >
                    <div class="h-full rounded-full bg-primary transition-[width] duration-500" style="width: <?= $persen ?>%"></div>
                </div>

                <p class="mt-space-xs text-label-md text-muted-foreground">
                    <?= $persen ?>% selesai
                    &middot;
                    <?= $belumSiswa ?> siswa masih menunggu rekonsiliasi
                </p>
            </div>
        </div>
    <?php else: ?>
        <!-- Ringkasan -->
        <div class="grid grid-cols-2 gap-space-md sm:grid-cols-4">
            <?php
            $kartu = [
                ['label' => 'Total siswa',  'nilai' => (int) $ringkasan['total']],
                ['label' => 'Aktif',        'nilai' => (int) $ringkasan['aktif']],
                ['label' => 'Belum terverifikasi', 'nilai' => (int) $ringkasan['belum'], 'danger' => (int) $ringkasan['belum'] > 0],
                ['label' => 'Nonaktif',     'nilai' => (int) $ringkasan['nonaktif']],
            ];
            ?>
            <?php foreach ($kartu as $k): ?>
                <?php
                $danger = $k['danger'] ?? false;
                $card = 'rounded-2xl border bg-card p-space-lg shadow-card transition-all duration-200 hover:-translate-y-0.5 hover:shadow-soft';
                $card .= $danger ? ' border-belum-dot/40 ring-1 ring-belum-dot/30' : ' border-border';
                ?>
                <div class="<?= $card ?>">
                    <p class="text-label-sm uppercase tracking-wide <?= $danger ? 'text-foreground' : 'text-muted-foreground' ?>"><?= e($k['label']) ?></p>
                    <p class="mt-space-2xs text-headline-lg tracking-tight <?= $danger ? 'text-belum-fg' : 'text-foreground' ?>"><?= (int) $k['nilai'] ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Pencarian & saringan -->
    <form method="get" action="<?= e(base_url('siswa')) ?>" class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
        <?php if ($modeVerifikasi): ?>
            <!-- Pemilih scope. Menggantikan dropdown "Verifikasi" yang dulu
                 berulang di dalam form saringan. -->
            <div class="flex flex-col gap-space-md border-b border-border p-space-lg lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-space-2xs">
                    <span class="text-label-sm font-medium text-muted-foreground">Tampilkan</span>
                    <div class="flex flex-wrap gap-0.5 self-start rounded-[10px] border border-border bg-muted p-0.5" role="group" aria-label="Saringan verifikasi">
                        <?php
                        $pilihanScope = [
                            'belum' => 'Menunggu verifikasi',
                            'sudah' => 'Sudah terverifikasi',
                            ''      => 'Semua siswa',
                        ];
                        ?>
                        <?php foreach ($pilihanScope as $nilai => $label): ?>
                            <?php $aktif = $fVerifikasi === (string) $nilai; ?>
                            <a
                                href="<?= e($tautanScope((string) $nilai)) ?>"
                                class="<?= $gayaTautanScope ?> <?= $aktif ? 'bg-card text-primary shadow-card' : 'text-muted-foreground hover:text-foreground' ?>"
                                <?= $aktif ? 'aria-current="true"' : '' ?>
                            ><?= e($label) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (!$boleh_koreksi): ?>
                    <p class="flex items-start gap-space-xs text-label-md text-muted-foreground lg:max-w-xs">
                        <?= icon('alert', 'mt-0.5 size-4 shrink-0 text-kamar-fg') ?>
                        <span>Hanya Kepala UKS yang dapat menandai siswa terverifikasi. Anda tetap bisa melihat daftarnya.</span>
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="p-space-lg">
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

                <div class="md:col-span-2">
                    <label for="status" class="text-label-sm font-medium text-muted-foreground">Status siswa</label>
                    <select
                        id="status"
                        name="status"
                        class="mt-space-2xs h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none transition-all focus:border-primary focus:ring-1 focus:ring-primary"
                    >
                        <?php
                        // Urutan tetap: "Semua status" di bawah, supaya pilihan
                        // "Aktif" selalu yang pertama terlihat. Yang menentukan
                        // pilihan terpilih adalah nilai $fStatus dari pengendali.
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
            </div>

            <?php // Scope Verifikasi dibawa lewat parameter tersembunyi supaya tidak hilang saat mencari. ?>
            <input type="hidden" name="verifikasi" value="<?= e($fVerifikasi) ?>">

            <div class="mt-space-lg flex flex-wrap items-center gap-space-sm">
                <button
                    type="submit"
                    class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover active:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card"
                >
                    <?= icon('search', 'size-[18px]') ?>
                    Cari
                </button>
                <a
                    href="<?= e($tautanBersih) ?>"
                    class="inline-flex h-[42px] items-center rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors duration-200 hover:bg-muted active:bg-accent <?= $gayaTautanUtama ?>"
                >
                    Bersihkan
                </a>
                <span class="ml-auto text-label-md text-muted-foreground"><?= $total ?> siswa ditemukan</span>
            </div>
        </div>
    </form>

    <!-- Tabel -->
    <div class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
        <?php if ($baris === []): ?>
            <div class="flex flex-col items-center justify-center px-space-xl py-16 text-center">
                <div class="mb-space-md flex size-14 items-center justify-center rounded-full bg-muted text-primary">
                    <?= icon($antrean && !$adaSaringan ? 'check-circle' : 'clipboard', 'size-7') ?>
                </div>
                <h2 class="text-headline-sm text-balance text-foreground"><?= e($judulKosong) ?></h2>
                <p class="mt-space-xs max-w-md text-body-md text-pretty text-muted-foreground"><?= e($pesanKosong) ?></p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Nama</th>
                            <?php if (!$antrean): ?>
                                <th scope="col" class="px-space-md py-space-md font-semibold">NISN</th>
                            <?php endif; ?>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Kelas</th>
                            <?php if ($antrean): ?>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Ditambahkan</th>
                            <?php else: ?>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Status</th>
                            <?php endif; ?>
                            <th scope="col" class="px-space-md py-space-md text-right font-semibold">Layanan</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Terakhir</th>
                            <th scope="col" class="px-space-xl py-space-md text-right font-semibold">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border text-body-md">
                        <?php foreach ($baris as $s): ?>
                            <tr class="transition-colors duration-200 hover:bg-muted/50">
                                <td class="px-space-xl py-space-md">
                                    <div class="flex flex-wrap items-center gap-space-xs">
                                        <a
                                            href="<?= e(base_url('siswa/' . (int) $s['id'])) ?>"
                                            class="rounded-[4px] font-medium text-foreground hover:text-primary hover:underline <?= $gayaTautanUtama ?>"
                                        ><?= e((string) $s['nama']) ?></a>
                                        <?php // Di antrean semua baris belum terverifikasi, jadi penandanya tidak perlu diulang. ?>
                                        <?php if (!$antrean && (int) $s['terverifikasi'] !== 1): ?>
                                            <?= verify_chip() ?>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <?php if (!$antrean): ?>
                                    <td class="whitespace-nowrap px-space-md py-space-md font-mono text-code-sm text-muted-foreground">
                                        <?= $s['nisn'] !== null && $s['nisn'] !== '' ? e((string) $s['nisn']) : '-' ?>
                                    </td>
                                <?php endif; ?>

                                <td class="whitespace-nowrap px-space-md py-space-md text-label-md text-muted-foreground"><?= e((string) $s['kelas']) ?></td>

                                <?php if ($antrean): ?>
                                    <td class="whitespace-nowrap px-space-md py-space-md text-body-sm text-muted-foreground">
                                        <?= !empty($s['created_at'])
                                            ? e(format_tanggal_id(date('Y-m-d', (int) strtotime((string) $s['created_at'])), 'short'))
                                            : '-' ?>
                                    </td>
                                <?php else: ?>
                                    <td class="whitespace-nowrap px-space-md py-space-md"><?= siswa_status_chip((string) $s['status']) ?></td>
                                <?php endif; ?>

                                <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-sm text-foreground"><?= (int) $s['jumlah_layanan'] ?></td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-body-sm text-muted-foreground">
                                    <?= $s['terakhir'] ? e(format_tanggal_id((string) $s['terakhir'], 'short')) : '-' ?>
                                </td>
                                <td class="whitespace-nowrap px-space-xl py-space-md text-right">
                                    <?php if ($antrean && $boleh_koreksi): ?>
                                        <a
                                            href="<?= e(base_url('siswa/' . (int) $s['id'] . '#rekonsiliasi')) ?>"
                                            class="<?= $gayaTombolKecil ?> gap-1.5"
                                        >
                                            <?= icon('verified', 'size-4') ?>
                                            Verifikasi
                                        </a>
                                    <?php elseif ($antrean): ?>
                                        <a href="<?= e(base_url('siswa/' . (int) $s['id'])) ?>" class="<?= $gayaTombolKecil ?> gap-1.5">
                                            Lihat
                                            <?= icon('chevron-right', 'size-4') ?>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= e(base_url('siswa/' . (int) $s['id'])) ?>" class="<?= $gayaTombolKecil ?>">Riwayat</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalHalaman > 1): ?>
                <div class="flex items-center justify-between border-t border-border px-space-xl py-space-md">
                    <p class="text-label-md text-muted-foreground">Halaman <?= $halaman ?> dari <?= $totalHalaman ?></p>
                    <div class="flex items-center gap-space-sm">
                        <?php if ($halaman > 1): ?>
                            <a href="<?= e($tautanHalaman($halaman - 1)) ?>" class="<?= $gayaTombolKecil ?> h-9">Sebelumnya</a>
                        <?php endif; ?>
                        <?php if ($halaman < $totalHalaman): ?>
                            <a href="<?= e($tautanHalaman($halaman + 1)) ?>" class="<?= $gayaTombolKecil ?> h-9">Berikutnya</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
