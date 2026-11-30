<?php
/** @var string $tanggal */
/** @var list<array<string,mixed>> $daftar */

$totalPetugas = count($daftar);
$totalSubmit = 0;
$totalShiftKosong = 0;
$totalPenanda = 0;

foreach ($daftar as $baris) {
    if ((string) ($baris['laporan_status'] ?? '') === 'submitted') {
        $totalSubmit++;
    }

    if ($baris['shift_mulai'] === null || $baris['shift_selesai'] === null) {
        $totalShiftKosong++;
    }

    if ((int) ($baris['terlambat'] ?? 0) === 1 || (int) ($baris['pulang_awal'] ?? 0) === 1) {
        $totalPenanda++;
    }
}
?>

<div class="flex flex-col gap-space-xl">
    <div class="flex flex-col justify-between gap-space-lg md:flex-row md:items-center">
        <div>
            <h1 class="text-headline-lg tracking-tight text-foreground">Kepatuhan Presensi</h1>
            <p class="mt-space-2xs text-body-md text-muted-foreground">
                <?= e(format_tanggal_id($tanggal)) ?> &middot; khusus Kepala UKS.
            </p>
        </div>
        <form method="get" action="<?= e(base_url('kepatuhan')) ?>" class="flex items-end gap-space-sm">
            <label class="flex flex-col gap-space-2xs">
                <span class="text-label-sm font-medium text-muted-foreground">Tanggal</span>
                <input
                    type="date"
                    name="tanggal"
                    value="<?= e($tanggal) ?>"
                    max="<?= e(date('Y-m-d')) ?>"
                    class="h-[42px] rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                >
            </label>
            <button
                type="submit"
                class="inline-flex h-[42px] items-center rounded-[10px] bg-primary px-space-lg text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
            >Tampilkan</button>
        </form>
    </div>

    <div class="grid grid-cols-2 gap-space-lg lg:grid-cols-4">
        <?php foreach ([
            ['Petugas UKS', $totalPetugas, 'users'],
            ['Laporan submitted', $totalSubmit, 'clipboard-check'],
            ['Shift belum diatur', $totalShiftKosong, 'clock'],
            ['Penanda waktu', $totalPenanda, 'alert'],
        ] as [$label, $nilai, $ikon]): ?>
            <div class="flex flex-col justify-between rounded-2xl border border-border bg-card p-space-lg shadow-card">
                <div class="flex items-center justify-between gap-space-sm">
                    <span class="text-label-lg font-medium text-muted-foreground"><?= e($label) ?></span>
                    <span class="flex size-9 items-center justify-center rounded-full bg-muted text-muted-foreground"><?= icon($ikon, 'size-5') ?></span>
                </div>
                <span class="mt-space-md text-headline-lg text-foreground"><?= (int) $nilai ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalShiftKosong > 0): ?>
        <div class="flex flex-col gap-space-sm rounded-2xl border border-belum-dot/40 bg-belum-bg/50 p-space-lg text-body-md text-belum-fg sm:flex-row sm:items-center">
            <?= icon('alert', 'size-5 shrink-0') ?>
            <span>Shift belum diatur untuk <?= $totalShiftKosong ?> pegawai. Penanda terlambat dan pulang lebih awal tidak dihitung sampai shift diatur.</span>
        </div>
    <?php endif; ?>

    <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card" aria-labelledby="judul-penanda">
        <h2 id="judul-penanda" class="text-headline-sm text-foreground">Daftar Penanda Terlambat / Pulang Lebih Awal</h2>
        <p class="mt-space-2xs text-body-sm text-muted-foreground">Penanda bersifat informasi, bukan penghalang dan bukan penilaian kepegawaian.</p>
        <?php if ($totalPenanda === 0): ?>
            <p class="mt-space-md rounded-xl bg-muted/40 p-space-md text-body-md text-muted-foreground">Tidak ada penanda pada tanggal ini.</p>
        <?php else: ?>
            <div class="mt-space-md overflow-x-auto">
                <table class="w-full min-w-[520px] border-collapse text-left text-body-md">
                    <thead>
                        <tr class="border-b border-border text-label-sm uppercase tracking-wide text-muted-foreground">
                            <th class="py-space-sm pr-space-md font-medium">Pegawai</th>
                            <th class="py-space-sm pr-space-md font-medium">Shift</th>
                            <th class="py-space-sm pr-space-md font-medium">Datang</th>
                            <th class="py-space-sm font-medium">Penanda &amp; keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $baris): ?>
                            <?php if ((int) ($baris['terlambat'] ?? 0) !== 1 && (int) ($baris['pulang_awal'] ?? 0) !== 1) { continue; } ?>
                            <tr class="border-b border-border/70 last:border-0">
                                <td class="py-space-sm pr-space-md text-foreground"><?= e((string) $baris['nama']) ?></td>
                                <td class="py-space-sm pr-space-md text-muted-foreground">
                                    <?= $baris['shift_mulai'] !== null
                                        ? e(substr((string) $baris['shift_mulai'], 0, 5) . ' - ' . substr((string) $baris['shift_selesai'], 0, 5))
                                        : 'Belum diatur' ?>
                                </td>
                                <td class="py-space-sm pr-space-md text-muted-foreground">
                                    <?= $baris['jam_datang'] !== null ? e(format_jam((string) $baris['jam_datang'])) : '-' ?>
                                </td>
                                <td class="py-space-sm text-muted-foreground">
                                    <?php if ((int) ($baris['terlambat'] ?? 0) === 1): ?><span class="text-belum-fg">Terlambat</span><?php endif; ?>
                                    <?php if ((int) ($baris['pulang_awal'] ?? 0) === 1): ?>
                                        <span class="text-belum-fg">Pulang lebih awal</span>
                                        <?php if ($baris['alasan_pulang_awal'] !== null): ?>(<?= e((string) $baris['alasan_pulang_awal']) ?>)<?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card" aria-labelledby="judul-daftar">
        <h2 id="judul-daftar" class="text-headline-sm text-foreground">Kepatuhan per Pegawai</h2>
        <div class="mt-space-md overflow-x-auto">
            <table class="w-full min-w-[980px] border-collapse text-left text-body-md">
                <thead>
                    <tr class="border-b border-border text-label-sm uppercase tracking-wide text-muted-foreground">
                        <th class="py-space-sm pr-space-md font-medium">Pegawai</th>
                        <th class="py-space-sm pr-space-md font-medium">Shift</th>
                        <th class="py-space-sm pr-space-md font-medium">Datang / Pulang</th>
                        <th class="py-space-sm pr-space-md font-medium">Laporan harian</th>
                        <th class="py-space-sm pr-space-md font-medium">Penanda / tidak bertugas</th>
                        <th class="py-space-sm font-medium">Kunci pulang</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $baris): ?>
                        <?php
                        $penggunaId   = (int) $baris['pengguna_id'];
                        $presensiId   = $baris['presensi_id'] === null ? null : (int) $baris['presensi_id'];
                        $laporanId    = $baris['laporan_id'] === null ? null : (int) $baris['laporan_id'];
                        $tidakBertugas = (string) ($baris['status_hari'] ?? 'bertugas') === 'tidak_bertugas';
                        $shiftDiatur  = $baris['shift_mulai'] !== null && $baris['shift_selesai'] !== null;
                        $kunciDipakai = $baris['kunci_digunakan_pada'] !== null;
                        ?>
                        <tr class="border-b border-border/70 align-top last:border-0">
                            <td class="py-space-md pr-space-md">
                                <span class="block font-semibold text-foreground"><?= e((string) $baris['nama']) ?></span>
                                <span class="block text-body-sm text-muted-foreground"><?= e((string) $baris['username']) ?></span>
                            </td>

                            <td class="py-space-md pr-space-md">
                                <span class="block text-foreground">
                                    <?= $shiftDiatur
                                        ? e(substr((string) $baris['shift_mulai'], 0, 5) . ' - ' . substr((string) $baris['shift_selesai'], 0, 5))
                                        : 'Belum diatur' ?>
                                </span>
                                <details class="mt-space-sm text-body-sm text-muted-foreground">
                                    <summary class="cursor-pointer text-primary">Atur shift</summary>
                                    <form method="post" action="<?= e(base_url('kepatuhan/shift')) ?>" class="mt-space-sm flex flex-col gap-space-sm">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                                        <input type="hidden" name="pengguna_id" value="<?= $penggunaId ?>">
                                        <div class="flex gap-space-sm">
                                            <label class="flex flex-col gap-space-2xs">
                                                <span class="text-label-sm">Mulai</span>
                                                <input type="time" name="shift_mulai" value="<?= $shiftDiatur ? e(substr((string) $baris['shift_mulai'], 0, 5)) : '07:00' ?>" class="rounded-[10px] border border-input bg-card px-space-sm py-space-2xs text-body-sm">
                                            </label>
                                            <label class="flex flex-col gap-space-2xs">
                                                <span class="text-label-sm">Selesai</span>
                                                <input type="time" name="shift_selesai" value="<?= $shiftDiatur ? e(substr((string) $baris['shift_selesai'], 0, 5)) : '15:00' ?>" class="rounded-[10px] border border-input bg-card px-space-sm py-space-2xs text-body-sm">
                                            </label>
                                        </div>
                                        <div>
                                            <button type="submit" class="rounded-[10px] bg-primary px-space-md py-space-2xs text-label-md text-primary-foreground hover:bg-primary-hover">Simpan</button>
                                        </div>
                                    </form>
                                    <form method="post" action="<?= e(base_url('kepatuhan/shift')) ?>" class="mt-space-xs">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                                        <input type="hidden" name="pengguna_id" value="<?= $penggunaId ?>">
                                        <input type="hidden" name="shift_mulai" value="">
                                        <input type="hidden" name="shift_selesai" value="">
                                        <button type="submit" class="rounded-[10px] border border-border px-space-md py-space-2xs text-label-md text-muted-foreground hover:bg-muted">Kosongkan shift</button>
                                    </form>
                                </details>
                            </td>

                            <td class="py-space-md pr-space-md">
                                <?php if ($tidakBertugas): ?>
                                    <span class="text-belum-fg">Tidak bertugas</span>
                                <?php else: ?>
                                    <span class="block text-foreground">Datang: <?= $baris['jam_datang'] !== null ? e(format_jam((string) $baris['jam_datang'])) : '-' ?></span>
                                    <span class="mt-space-2xs block text-muted-foreground">Pulang: <?= $baris['jam_pulang'] !== null ? e(format_jam((string) $baris['jam_pulang'])) : '-' ?></span>
                                    <?php if ((int) ($baris['terlambat'] ?? 0) === 1): ?><span class="mt-space-2xs block text-belum-fg">Terlambat</span><?php endif; ?>
                                    <?php if ((int) ($baris['pulang_awal'] ?? 0) === 1): ?><span class="mt-space-2xs block text-belum-fg">Pulang lebih awal</span><?php endif; ?>
                                <?php endif; ?>
                            </td>

                            <td class="py-space-md pr-space-md">
                                <span class="block <?= (string) $baris['laporan_status'] === 'submitted' ? 'text-primary' : 'text-muted-foreground' ?>">
                                    <?= (string) $baris['laporan_status'] === 'submitted' ? 'Sudah disubmit' : 'Draf / belum ada' ?>
                                </span>
                                <?php if ($baris['submitted_at'] !== null): ?>
                                    <span class="block text-body-sm text-muted-foreground"><?= e(format_jam((string) $baris['submitted_at'])) ?></span>
                                <?php endif; ?>
                                <?php if ($baris['dibuka_kembali_pada'] !== null): ?>
                                    <span class="mt-space-2xs block text-body-sm text-belum-fg">
                                        Dibuka kembali: <?= e((string) ($baris['alasan_dibuka_kembali'] ?? '-')) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($laporanId !== null && (string) $baris['laporan_status'] === 'submitted'): ?>
                                    <details class="mt-space-sm text-body-sm text-muted-foreground">
                                        <summary class="cursor-pointer text-primary">Buka kembali</summary>
                                        <form method="post" action="<?= e(base_url('kepatuhan/buka-laporan')) ?>" class="mt-space-sm flex flex-col gap-space-sm">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                                            <input type="hidden" name="laporan_id" value="<?= $laporanId ?>">
                                            <input type="text" name="alasan" required maxlength="255" placeholder="Alasan wajib" class="rounded-[10px] border border-input bg-card px-space-sm py-space-2xs text-body-sm">
                                            <button type="submit" class="rounded-[10px] bg-primary px-space-md py-space-2xs text-label-md text-primary-foreground hover:bg-primary-hover">Simpan</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </td>

                            <td class="py-space-md pr-space-md">
                                <?php if ($tidakBertugas): ?>
                                    <span class="block text-body-sm text-muted-foreground"><?= e((string) ($baris['keterangan_tidak_bertugas'] ?? '')) ?></span>
                                    <?php if ($presensiId !== null): ?>
                                        <details class="mt-space-sm text-body-sm text-muted-foreground">
                                            <summary class="cursor-pointer text-primary">Bertugas kembali</summary>
                                            <form method="post" action="<?= e(base_url('kepatuhan/bertugas-kembali')) ?>" class="mt-space-sm flex flex-col gap-space-sm">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                                                <input type="hidden" name="presensi_id" value="<?= $presensiId ?>">
                                                <input type="text" name="alasan" required maxlength="255" placeholder="Alasan wajib" class="rounded-[10px] border border-input bg-card px-space-sm py-space-2xs text-body-sm">
                                                <button type="submit" class="rounded-[10px] bg-primary px-space-md py-space-2xs text-label-md text-primary-foreground hover:bg-primary-hover">Simpan</button>
                                            </form>
                                        </details>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <details class="text-body-sm text-muted-foreground">
                                        <summary class="cursor-pointer text-primary">Tandai tidak bertugas</summary>
                                        <form method="post" action="<?= e(base_url('kepatuhan/tidak-bertugas')) ?>" class="mt-space-sm flex flex-col gap-space-sm">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                                            <input type="hidden" name="pengguna_id" value="<?= $penggunaId ?>">
                                            <input type="text" name="keterangan" required maxlength="255" placeholder="Keterangan wajib" class="rounded-[10px] border border-input bg-card px-space-sm py-space-2xs text-body-sm">
                                            <button type="submit" class="rounded-[10px] bg-primary px-space-md py-space-2xs text-label-md text-primary-foreground hover:bg-primary-hover">Simpan</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </td>

                            <td class="py-space-md">
                                <?php if ($baris['kunci_dibuka_pada'] !== null): ?>
                                    <span class="block text-body-sm text-muted-foreground">
                                        Dibuka <?= e(format_jam((string) $baris['kunci_dibuka_pada'])) ?> oleh <?= e((string) ($baris['kunci_oleh_nama'] ?? '-')) ?>
                                    </span>
                                    <span class="block text-body-sm text-muted-foreground"><?= e((string) ($baris['alasan_buka_kunci'] ?? '')) ?></span>
                                    <span class="mt-space-2xs block text-label-sm <?= $kunciDipakai ? 'text-muted-foreground' : 'text-primary' ?>">
                                        <?= $kunciDipakai ? 'Sudah dipakai' : 'Belum dipakai' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="block text-body-sm text-muted-foreground">Tidak ada</span>
                                <?php endif; ?>
                                <details class="mt-space-sm text-body-sm text-muted-foreground">
                                    <summary class="cursor-pointer text-primary">Buka kunci pulang</summary>
                                    <form method="post" action="<?= e(base_url('kepatuhan/buka-kunci')) ?>" class="mt-space-sm flex flex-col gap-space-sm">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                                        <input type="hidden" name="pengguna_id" value="<?= $penggunaId ?>">
                                        <input type="text" name="alasan" required maxlength="255" placeholder="Alasan wajib" class="rounded-[10px] border border-input bg-card px-space-sm py-space-2xs text-body-sm">
                                        <button type="submit" class="rounded-[10px] bg-primary px-space-md py-space-2xs text-label-md text-primary-foreground hover:bg-primary-hover">Simpan</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
