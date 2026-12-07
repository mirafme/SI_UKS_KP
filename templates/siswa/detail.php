<?php
/** @var array<string,mixed> $siswa */
/** @var list<array<string,mixed>> $riwayat */
/** @var array<string,string> $galat */
/** @var bool $boleh_koreksi */
$galat         = $galat ?? [];
$riwayat       = $riwayat ?? [];
$boleh_koreksi = $boleh_koreksi ?? false;

$siswaId = (int) $siswa['id'];
$awalDigital = (string) config('digital_start_date');

$penggunaId = (int) ($pengguna_id ?? 0);
$kepala     = (bool) ($kepala ?? false);

/**
 * Boleh atau tidak sebuah baris riwayat diperbaiki dari sini.
 *
 * Aturannya sama dengan yang ditegakkan di server (Layanan::bolehUbah):
 * Kepala UKS selalu boleh; penulis hanya boleh pada hari layanannya sendiri.
 * Tautan ini hanya kenyamanan, keputusan sebenarnya tetap di server.
 */
$bolehUbahBaris = static function (array $r) use ($penggunaId, $kepala): bool {
    if ((int) $r['void'] === 1) {
        return false;
    }

    if ($kepala) {
        return true;
    }

    return (int) ($r['pencatat_id'] ?? 0) === $penggunaId
        && (string) $r['tanggal_layanan'] === date('Y-m-d');
};

/** Warna latar baris riwayat yang dibatalkan. */
$barisVoid = static fn (int $void): string => $void === 1 ? 'bg-muted/60 text-muted-foreground' : '';

/**
 * Peristiwa yang ditampilkan untuk satu baris.
 *
 * Catatan lama tidak di-backfill, jadi bila belum punya peristiwa, timeline
 * virtual dibentuk dari `created_at` supaya tetap ada jejak "Dibuat".
 */
$peristiwaBaris = static function (array $r): array {
    if (!empty($r['peristiwa'])) {
        return $r['peristiwa'];
    }

    return [[
        'jenis'        => 'dibuat',
        'dari_status'  => null,
        'ke_status'    => (string) $r['status'],
        'keterangan'   => null,
        'terjadi_pada' => (string) $r['created_at'],
        'oleh'         => (string) $r['dicatat_oleh'],
    ]];
};
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col justify-between gap-space-lg md:flex-row md:items-end">
        <div class="flex flex-col">
            <nav class="mb-space-sm flex items-center gap-space-xs text-label-md text-muted-foreground" aria-label="Remah roti">
                <a href="<?= e(base_url('siswa')) ?>" class="hover:text-primary hover:underline">Daftar Siswa</a>
                <span aria-hidden="true">/</span>
                <span class="text-foreground"><?= e((string) $siswa['nama']) ?></span>
            </nav>

            <div class="flex flex-wrap items-center gap-space-sm">
                <h1 class="text-headline-lg tracking-tight text-foreground"><?= e((string) $siswa['nama']) ?></h1>
                <?php if ((int) $siswa['terverifikasi'] !== 1): ?>
                    <?= verify_chip() ?>
                <?php endif; ?>
                <?= siswa_status_chip((string) $siswa['status']) ?>
            </div>

            <p class="mt-space-2xs text-body-md text-muted-foreground">
                Kelas <?= e((string) $siswa['kelas']) ?>
                &middot;
                <?= $siswa['nisn'] !== null && $siswa['nisn'] !== '' ? 'NISN <span class="font-mono text-code-sm">' . e((string) $siswa['nisn']) . '</span>' : 'NISN belum ada' ?>
                &middot;
                <?= (int) $siswa['jumlah_layanan'] ?> layanan tercatat
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-space-sm">
            <a href="<?= e(base_url('layanan/baru?siswa=' . $siswaId)) ?>"
                class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
                <?= icon('medical', 'size-[18px]') ?>
                Catat layanan
            </a>
        </div>
    </div>

    <?php if ((int) $siswa['terverifikasi'] !== 1): ?>
        <div class="flex items-start gap-space-sm rounded-2xl border border-dashed border-belum-line bg-belum-bg p-space-lg text-belum-fg">
            <?= icon('clipboard-check', 'mt-0.5 size-5 shrink-0') ?>
            <div>
                <p class="text-label-lg font-semibold">Belum terverifikasi</p>
                <p class="text-body-sm">
                    Data siswa ini ditambahkan cepat. Cocokkan dengan daftar resmi, lalu tandai terverifikasi supaya
                    tercatat sebagai data sah. Aplikasi tidak menggabungkan otomatis.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid gap-space-xl lg:grid-cols-3">
        <!-- Profil -->
        <div class="flex flex-col gap-space-lg">
            <h2 class="border-b border-border pb-space-sm text-headline-sm text-foreground">Profil</h2>

            <dl class="flex flex-col divide-y divide-border text-body-md">
                <div class="flex items-baseline justify-between gap-space-md py-space-sm first:pt-0">
                    <dt class="text-label-md text-muted-foreground">NISN</dt>
                    <dd class="font-mono text-code-md text-foreground"><?= $siswa['nisn'] !== null && $siswa['nisn'] !== '' ? e((string) $siswa['nisn']) : '-' ?></dd>
                </div>
                <div class="flex items-baseline justify-between gap-space-md py-space-sm">
                    <dt class="text-label-md text-muted-foreground">Kelas</dt>
                    <dd class="text-foreground"><?= e((string) $siswa['kelas']) ?></dd>
                </div>
                <div class="flex items-baseline justify-between gap-space-md py-space-sm">
                    <dt class="text-label-md text-muted-foreground">Status</dt>
                    <dd class="text-foreground"><?= e(Siswa::statusLabel((string) $siswa['status'])) ?></dd>
                </div>
                <div class="flex items-baseline justify-between gap-space-md py-space-sm">
                    <dt class="text-label-md text-muted-foreground">Layanan terakhir</dt>
                    <dd class="text-right text-foreground"><?= $siswa['terakhir'] ? e(format_tanggal_id((string) $siswa['terakhir'], 'panjang')) : '-' ?></dd>
                </div>
                <div class="flex items-baseline justify-between gap-space-md py-space-sm">
                    <dt class="text-label-md text-muted-foreground">Ditambahkan</dt>
                    <dd class="text-right text-muted-foreground"><?= e(format_tanggal_id(date('Y-m-d', (int) strtotime((string) $siswa['created_at'])), 'panjang')) ?></dd>
                </div>
            </dl>

            <?php if ($boleh_koreksi): ?>
                <details class="border-t border-border pt-space-lg">
                    <summary class="cursor-pointer text-label-lg font-semibold text-primary">Perbaiki data siswa</summary>

                    <form method="post" action="<?= e(base_url('siswa/' . $siswaId . '/ubah')) ?>" class="mt-space-md flex flex-col gap-space-md">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                        <!--
                            NISN hanya dibaca di sini, tidak bisa diubah. Ia
                            kunci bisnis: diisi lewat rekonsiliasi Kepala UKS
                            atau jalur impor daftar resmi, bukan lewat form ini.
                        -->
                        <div>
                            <span class="text-label-sm font-medium text-muted-foreground">NISN</span>
                            <p class="mt-space-2xs flex h-[42px] items-center rounded-[10px] border border-dashed border-border bg-muted px-space-md font-mono text-code-md text-muted-foreground">
                                <?= $siswa['nisn'] !== null && $siswa['nisn'] !== '' ? e((string) $siswa['nisn']) : 'Belum ada' ?>
                            </p>
                            <p class="mt-space-2xs text-label-md text-muted-foreground">
                                NISN tidak diubah dari sini. Gunakan rekonsiliasi atau jalur impor daftar resmi.
                            </p>
                        </div>

                        <div>
                            <label for="edit-nama" class="text-label-sm font-medium text-muted-foreground">Nama</label>
                            <input id="edit-nama" name="nama" type="text" maxlength="120" value="<?= e((string) $siswa['nama']) ?>"
                                class="mt-space-2xs h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label for="edit-kelas" class="text-label-sm font-medium text-muted-foreground">Kelas</label>
                            <input id="edit-kelas" name="kelas" type="text" maxlength="30" value="<?= e((string) $siswa['kelas']) ?>"
                                class="mt-space-2xs h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        </div>
                        <div>
                            <label for="edit-status" class="text-label-sm font-medium text-muted-foreground">Status</label>
                            <select id="edit-status" name="status"
                                class="mt-space-2xs h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                                <?php foreach (Siswa::STATUS as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $st === $siswa['status'] ? 'selected' : '' ?>><?= e(Siswa::statusLabel($st)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit"
                            class="inline-flex h-[42px] items-center justify-center rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
                            Simpan perubahan
                        </button>
                    </form>
                </details>
            <?php endif; ?>
        </div>

        <!-- Riwayat -->
        <div class="flex flex-col gap-space-lg lg:col-span-2">
            <div class="overflow-hidden rounded-2xl border border-border bg-card">
                <div class="flex flex-col gap-space-xs border-b border-border px-space-xl py-space-lg sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-headline-sm text-foreground">Riwayat layanan</h2>
                    <p class="text-label-sm text-muted-foreground">
                        Data digital tersedia sejak <?= e(format_tanggal_id($awalDigital, 'panjang')) ?>
                    </p>
                </div>

                <?php if ($riwayat === []): ?>
                    <div class="flex flex-col items-center justify-center px-space-xl py-16 text-center">
                        <div class="mb-space-md flex size-14 items-center justify-center rounded-full bg-muted text-primary">
                            <?= icon('clipboard', 'size-7') ?>
                        </div>
                        <h3 class="text-headline-sm text-foreground">Belum ada riwayat</h3>
                        <p class="mt-space-xs max-w-sm text-body-md text-muted-foreground">
                            Siswa ini belum pernah tercatat dilayani di UKS sejak pencatatan digital dimulai.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                                    <th scope="col" class="px-space-xl py-space-md font-semibold">Tanggal</th>
                                    <th scope="col" class="px-space-md py-space-md text-right font-semibold">Suhu</th>
                                    <th scope="col" class="px-space-md py-space-md font-semibold">Keluhan</th>
                                    <th scope="col" class="px-space-md py-space-md font-semibold">Obat</th>
                                    <th scope="col" class="px-space-md py-space-md font-semibold">Tindakan</th>
                                    <th scope="col" class="px-space-md py-space-md font-semibold">Status</th>
                                    <th scope="col" class="px-space-xl py-space-md font-semibold">Kasus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border text-body-sm">
                                <?php foreach ($riwayat as $r): ?>
                                    <?php $void = (int) $r['void'] === 1; ?>
                                    <tr class="align-top transition-colors hover:bg-muted/40 <?= $barisVoid((int) $r['void']) ?>">
                                        <td class="whitespace-nowrap px-space-xl py-space-md">
                                            <span class="<?= $void ? 'line-through' : '' ?>"><?= e(format_tanggal_id((string) $r['tanggal_layanan'], 'short')) ?></span>
                                            <div class="text-label-sm text-muted-foreground">oleh <?= e((string) $r['dicatat_oleh']) ?></div>
                                            <?php if ($bolehUbahBaris($r)): ?>
                                                <a href="<?= e(base_url('layanan/' . (int) $r['id'] . '/ubah')) ?>"
                                                    class="mt-space-2xs inline-flex items-center gap-1 text-label-sm font-semibold text-primary hover:underline">
                                                    <?= icon('pen', 'size-3') ?>
                                                    Perbaiki
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td class="whitespace-nowrap px-space-md py-space-md text-right font-mono text-code-sm <?= $void ? '' : suhu_kelas($r['suhu']) ?>">
                                            <?= e(format_suhu($r['suhu'])) ?>
                                        </td>
                                        <td class="max-w-[16rem] px-space-md py-space-md">
                                            <?= e(trim((string) ($r['keluhan'] ?? '')) !== '' ? (string) $r['keluhan'] : '-') ?>
                                            <?php if (!$void && trim((string) ($r['kategori'] ?? '')) !== ''): ?>
                                                <div class="mt-space-2xs">
                                                    <span class="inline-flex items-center rounded-full border border-border bg-accent px-space-sm py-0.5 text-label-sm font-medium text-primary">
                                                        <?= e((string) $r['kategori']) ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            <?php
                                            $gejalaBaris = array_values(array_filter(array_map(
                                                'trim',
                                                explode(',', (string) ($r['gejala'] ?? ''))
                                            )));
                                            ?>
                                            <?php if (!$void && $gejalaBaris !== []): ?>
                                                <div class="mt-space-2xs flex flex-wrap gap-1">
                                                    <?php foreach ($gejalaBaris as $g): ?>
                                                        <span class="inline-flex items-center rounded-full border border-border bg-card px-space-sm py-0.5 text-label-sm text-muted-foreground">
                                                            <?= e($g) ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($void): ?>
                                                <div class="mt-space-2xs rounded-[10px] border border-dashed border-destructive/40 px-space-sm py-space-2xs text-label-sm text-destructive">
                                                    Dibatalkan<?= trim((string) ($r['alasan_void'] ?? '')) !== '' ? ': ' . e((string) $r['alasan_void']) : '' ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="max-w-[12rem] px-space-md py-space-md text-muted-foreground"><?= e($r['obat'] !== null && $r['obat'] !== '' ? (string) $r['obat'] : '-') ?></td>
                                        <td class="max-w-[12rem] px-space-md py-space-md text-muted-foreground"><?= e($r['tindakan'] !== null && $r['tindakan'] !== '' ? (string) $r['tindakan'] : '-') ?></td>
                                        <td class="px-space-xl py-space-md">
                                            <?= $void
                                                ? '<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-muted px-space-sm py-0.5 text-label-sm font-medium text-muted-foreground"><span class="size-1.5 shrink-0 rounded-full bg-muted-foreground"></span>Dibatalkan</span>'
                                                : status_chip((string) $r['status']) ?>
                                            <?php if (!$void && trim((string) ($r['keterangan_tindak_lanjut'] ?? '')) !== ''): ?>
                                                <div class="mt-space-2xs max-w-[14rem] text-label-sm text-muted-foreground"><?= e((string) $r['keterangan_tindak_lanjut']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-space-xl py-space-md">
                                            <?php if ($void): ?>
                                                <span class="text-muted-foreground">-</span>
                                            <?php elseif ($r['selesai_pada'] !== null): ?>
                                                <div class="flex flex-wrap items-center gap-1">
                                                    <?= hasil_chip($r['hasil_akhir'] ?? null) ?>
                                                </div>
                                                <div class="mt-space-2xs text-label-sm text-muted-foreground">
                                                    Ditutup <?= e(format_tanggal_id(date('Y-m-d', (int) strtotime((string) $r['selesai_pada'])), 'short')) ?>
                                                    <?= trim((string) ($r['ditutup_oleh'] ?? '')) !== '' ? 'oleh ' . e((string) $r['ditutup_oleh']) : '' ?>
                                                </div>

                                                <?php if ($kepala): ?>
                                                    <details class="mt-space-2xs">
                                                        <summary class="cursor-pointer text-label-sm font-semibold text-primary">Buka kembali</summary>
                                                        <form method="post" action="<?= e(base_url('layanan/' . (int) $r['id'] . '/buka')) ?>" class="mt-space-2xs">
                                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                            <button type="submit"
                                                                class="inline-flex h-8 items-center rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">
                                                                Buka kembali kasus
                                                            </button>
                                                        </form>
                                                    </details>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-muted px-space-sm py-0.5 text-label-sm font-medium text-muted-foreground">
                                                    <span class="size-1.5 shrink-0 rounded-full bg-muted-foreground"></span>Terbuka
                                                </span>

                                                <details class="mt-space-2xs">
                                                    <summary class="cursor-pointer text-label-sm font-semibold text-primary">Tutup kasus</summary>
                                                    <form method="post" action="<?= e(base_url('layanan/' . (int) $r['id'] . '/selesai')) ?>" class="mt-space-sm flex flex-col gap-space-2xs">
                                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                                                        <label for="hasil-<?= (int) $r['id'] ?>" class="text-label-sm text-muted-foreground">Hasil akhir</label>
                                                        <select id="hasil-<?= (int) $r['id'] ?>" name="hasil_akhir"
                                                            class="h-[38px] w-full rounded-[10px] border border-input bg-card px-space-sm text-label-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                                                            <?php foreach (Layanan::HASIL_AKHIR as $h): ?>
                                                                <option value="<?= e($h) ?>" <?= $h === hasil_default((string) $r['status']) ? 'selected' : '' ?>>
                                                                    <?= e(hasil_label($h)) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>

                                                        <input type="text" name="keterangan_selesai" maxlength="255" autocomplete="off"
                                                            placeholder="Catatan penutupan (opsional)"
                                                            class="h-[38px] w-full rounded-[10px] border border-input bg-card px-space-sm text-label-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary">

                                                        <button type="submit"
                                                            class="inline-flex h-8 items-center justify-center rounded-[10px] bg-primary px-space-md text-label-md font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
                                                            Tutup kasus
                                                        </button>
                                                    </form>
                                                </details>
                                            <?php endif; ?>

                                            <?php if (!$void && !empty($r['boleh_void'])): ?>
                                                <form method="post"
                                                    action="<?= e(base_url('layanan/' . (int) $r['id'] . '/void')) ?>"
                                                    class="mt-space-sm flex flex-col gap-space-2xs rounded-[10px] border border-dashed border-destructive/40 p-space-sm">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                    <label for="alasan-void-<?= (int) $r['id'] ?>" class="text-label-sm text-muted-foreground">Alasan pembatalan</label>
                                                    <input id="alasan-void-<?= (int) $r['id'] ?>" name="alasan_void" type="text"
                                                        maxlength="255" required autocomplete="off"
                                                        placeholder="Contoh: salah pilih siswa"
                                                        class="h-[38px] w-full rounded-[10px] border border-input bg-card px-space-sm text-label-md text-foreground outline-none focus:border-destructive focus:ring-1 focus:ring-destructive">
                                                    <button type="submit"
                                                        class="inline-flex h-8 items-center justify-center gap-space-xs rounded-[10px] border border-destructive/50 px-space-md text-label-md font-semibold text-destructive transition-colors hover:bg-rujuk-bg">
                                                        <?= icon('trash', 'size-4') ?>
                                                        Batalkan catatan
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php $daftarPeristiwa = $peristiwaBaris($r); ?>
                                            <details class="mt-space-sm">
                                                <summary class="cursor-pointer text-label-sm font-semibold text-primary">
                                                    Riwayat kasus (<?= count($daftarPeristiwa) ?>)
                                                </summary>
                                                <ol class="mt-space-2xs flex flex-col gap-space-2xs border-l border-border pl-space-sm">
                                                    <?php foreach ($daftarPeristiwa as $p): ?>
                                                        <li class="text-label-sm text-muted-foreground">
                                                            <span class="font-medium text-foreground"><?= e(peristiwa_label((string) $p['jenis'])) ?></span>
                                                            <span>&middot; <?= e(format_tanggal_id(date('Y-m-d', (int) strtotime((string) $p['terjadi_pada'])), 'short')) ?> <?= e(format_jam((string) $p['terjadi_pada'])) ?></span>
                                                            <div>
                                                                <?= e((string) $p['oleh']) ?><?= trim((string) ($p['keterangan'] ?? '')) !== '' ? ' &mdash; ' . e((string) $p['keterangan']) : '' ?>
                                                            </div>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ol>
                                            </details>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($boleh_koreksi && (int) $siswa['terverifikasi'] !== 1): ?>
                <div id="rekonsiliasi" class="scroll-mt-24 rounded-2xl border border-border bg-card p-space-xl">
                    <h2 class="text-headline-sm text-foreground">Rekonsiliasi data siswa</h2>
                    <p class="mt-space-2xs text-body-md text-muted-foreground">
                        Isi NISN dari daftar resmi (bila ada), lalu tandai terverifikasi. Biarkan kosong bila NISN belum diketahui.
                    </p>

                    <form method="post" action="<?= e(base_url('siswa/' . $siswaId . '/verifikasi')) ?>" class="mt-space-lg flex flex-col gap-space-md sm:flex-row sm:items-end">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                        <div class="flex-1">
                            <label for="verif-nisn" class="text-label-sm font-medium text-muted-foreground">NISN resmi (opsional)</label>
                            <input
                                id="verif-nisn"
                                name="nisn"
                                type="text"
                                inputmode="numeric"
                                maxlength="30"
                                autocomplete="off"
                                class="mt-space-2xs h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md font-mono text-body-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                                placeholder="Contoh: 0134407329"
                            >
                            <?php if (isset($galat['nisn'])): ?>
                                <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['nisn']) ?></p>
                            <?php endif; ?>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex h-[42px] items-center justify-center gap-space-sm rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
                        >
                            <?= icon('verified', 'size-[18px]') ?>
                            Tandai terverifikasi
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
