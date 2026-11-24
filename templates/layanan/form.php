<?php
/**
 * Form catat / perbaiki layanan. Dipakai untuk dua mode:
 *   * `baru`  - mencatat kunjungan baru
 *   * `ubah`  - memperbaiki catatan yang sudah ada
 *
 * @var array<string,mixed>            $siswa
 * @var array<string,mixed>            $nilai
 * @var array<string,string>           $galat
 * @var string                         $aksi
 * @var string                         $mode
 * @var list<array<string,mixed>>      $obatMaster
 * @var list<array<string,mixed>>      $tindakanMaster
 * @var list<array<string,mixed>>      $kategoriMaster
 * @var list<array<string,mixed>>      $gejalaMaster
 * @var bool                           $boleh_void
 */
$galat          = $galat ?? [];
$mode           = $mode ?? 'baru';
$boleh_void     = $boleh_void ?? false;
$obatMaster     = $obatMaster ?? [];
$tindakanMaster = $tindakanMaster ?? [];
$kategoriMaster = $kategoriMaster ?? [];
$gejalaMaster   = $gejalaMaster ?? [];
$gejalaTerpilih = array_map('intval', (array) ($nilai['gejala'] ?? []));

$ubah = $mode === 'ubah';

/** Kelas dasar untuk semua kendali isian. */
$inp = 'h-[42px] w-full rounded-[10px] border border-input bg-card px-space-md text-body-md text-foreground outline-none focus:border-primary focus:ring-1 focus:ring-primary';

$layananId = $layananId ?? 0;

/** Menampilkan pesan galat satu field. */
$pesan = static function (array $galat, string $field): string {
    $teks = (string) ($galat[$field] ?? '');

    return '<p id="galat-' . e($field) . '" data-galat-pesan="' . e($field)
        . '" role="alert" aria-live="polite" class="mt-space-2xs text-label-md text-destructive"'
        . ($teks === '' ? ' hidden' : '') . '>' . e($teks) . '</p>';
};

// Baris obat yang akan digambar di server. Bila kosong, sediakan satu baris
// kosong supaya form tetap bisa dipakai tanpa JavaScript.
$barisObat = $nilai['obat'] !== [] ? $nilai['obat'] : [['id' => null, 'dosis' => '']];
$barisTindakan = $nilai['tindakan'] !== [] ? $nilai['tindakan'] : [null];
$tindakanObatTerpilih = false;
foreach ($barisTindakan as $tindakanId) {
    foreach ($tindakanMaster as $t) {
        if ((int) $t['id'] === (int) $tindakanId && (int) ($t['wajib_obat'] ?? 0) === 1) {
            $tindakanObatTerpilih = true;
            break 2;
        }
    }
}

// Kategori sudah diurutkan per kelompok oleh Layanan::masterKategoriForm().
// Dikelompokkan di sini supaya dropdown memakai <optgroup> yang sama dengan
// urutan di halaman Master.
$kategoriPerKelompok = [];
foreach ($kategoriMaster as $k) {
    $kelompok = trim((string) ($k['kelompok'] ?? '')) ?: 'Lain';
    $kategoriPerKelompok[$kelompok][] = $k;
}
$obatTerpilih = array_filter($barisObat, static fn (array $row): bool => (int) ($row['id'] ?? 0) > 0) !== [];
$obatWajib = $tindakanObatTerpilih && !$obatTerpilih;
?>

<form method="post" action="<?= e($aksi) ?>" class="flex flex-col gap-space-xl" data-form-layanan data-kelas="<?= e($inp) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <?php if (!$ubah): ?>
        <input type="hidden" name="siswa_id" value="<?= (int) $siswa['id'] ?>">
    <?php endif; ?>

    <!-- ============================ Kunjungan ============================ -->
    <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card">
        <div class="flex flex-col gap-space-lg sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-space-md">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-accent text-primary">
                    <?= icon('users', 'size-5') ?>
                </span>
                <div>
                    <p class="text-label-sm uppercase tracking-wide text-muted-foreground">
                        Siswa <span class="text-destructive" aria-hidden="true">*</span>
                    </p>
                    <p class="text-headline-sm text-foreground"><?= e((string) $siswa['nama']) ?></p>
                    <p class="text-body-sm text-muted-foreground">
                        Kelas <?= e((string) $siswa['kelas']) ?>
                        &middot;
                        <?= $siswa['nisn'] !== null && $siswa['nisn'] !== ''
                            ? 'NISN <span class="font-mono text-code-sm">' . e((string) $siswa['nisn']) . '</span>'
                            : 'NISN belum ada' ?>
                    </p>
                    <?= $pesan($galat, 'siswa_id') ?>
                </div>
            </div>

            <?php if (!$ubah): ?>
                <a href="<?= e(base_url('layanan/baru')) ?>"
                    class="inline-flex h-[38px] items-center gap-space-xs whitespace-nowrap rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">
                    <?= icon('users', 'size-4') ?>
                    Ganti siswa
                </a>
            <?php else: ?>
                <a href="<?= e(base_url('siswa/' . (int) $siswa['id'])) ?>"
                    class="inline-flex h-[38px] items-center gap-space-xs whitespace-nowrap rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">
                    Lihat riwayat siswa
                </a>
            <?php endif; ?>
        </div>

        <div class="mt-space-lg grid gap-space-lg sm:grid-cols-2">
            <div>
                <label for="tanggal_layanan" class="text-label-sm font-medium text-muted-foreground">
                    Tanggal layanan <span class="text-destructive" aria-hidden="true">*</span>
                </label>
                <input id="tanggal_layanan" name="tanggal_layanan" type="date" required
                    data-galat-field="tanggal_layanan" data-pesan-wajib="Tanggal layanan wajib diisi."
                    aria-describedby="galat-tanggal_layanan"
                    max="<?= e(date('Y-m-d')) ?>"
                    value="<?= e((string) $nilai['tanggal_layanan']) ?>"
                    class="<?= e($inp) ?> mt-space-2xs">
                <?= $pesan($galat, 'tanggal_layanan') ?>
                <p class="mt-space-2xs text-label-md text-muted-foreground">
                    Tanggal saat siswa dilayani, bukan tanggal pencatatan.
                </p>
            </div>
        </div>
    </section>

    <!-- ============================ Pemeriksaan ============================ -->
    <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card">
        <h2 class="text-headline-sm text-foreground">Keluhan &amp; pemeriksaan</h2>
        <div class="mt-space-lg flex flex-col gap-space-lg">
            <div>
                <label for="keluhan" class="text-label-sm font-medium text-muted-foreground">Keluhan</label>
                <textarea id="keluhan" name="keluhan" rows="3" maxlength="1000"
                    placeholder="Contoh: pusing sejak upacara, perut mual"
                    class="<?= e($inp) ?> mt-space-2xs h-auto min-h-[84px] resize-y py-space-sm"><?= e((string) $nilai['keluhan']) ?></textarea>
                <?= $pesan($galat, 'keluhan') ?>
            </div>

            <div>
                <span class="text-label-sm font-medium text-muted-foreground">Gejala terstruktur (opsional)</span>
                <p class="mt-space-2xs text-label-md text-muted-foreground">
                    Boleh lebih dari satu. Kategori di bawah tetap tunggal untuk rekap.
                </p>

                <div data-wadah-gejala class="mt-space-sm grid gap-space-sm sm:grid-cols-2 lg:grid-cols-3">
                    <?php foreach ($gejalaMaster as $g): ?>
                        <label class="flex cursor-pointer items-center gap-space-sm rounded-[10px] border border-input bg-card px-space-md py-space-sm text-body-md text-foreground transition-colors hover:bg-muted/60 has-[:checked]:border-primary has-[:checked]:bg-accent">
                            <input type="checkbox" name="gejala[]" value="<?= (int) $g['id'] ?>"
                                <?= in_array((int) $g['id'], $gejalaTerpilih, true) ? 'checked' : '' ?>
                                class="size-4 shrink-0 accent-[#264541]">
                            <span>
                                <?= e((string) $g['nama']) ?><?= (int) ($g['aktif'] ?? 1) !== 1 ? ' (nonaktif)' : '' ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <?php if ($gejalaMaster === []): ?>
                    <p class="mt-space-sm text-label-md text-muted-foreground">
                        Daftar gejala masih kosong. Tambahkan lewat halaman Master.
                    </p>
                <?php endif; ?>

                <div class="mt-space-sm border-t border-border pt-space-sm">
                    <p class="text-label-md text-muted-foreground">Tidak ada di daftar? Tambah cepat</p>
                    <div class="mt-space-2xs flex items-center gap-space-sm">
                        <input type="text" maxlength="120" autocomplete="off" data-cepat-nama="gejala"
                            placeholder="Gejala baru"
                            class="<?= e($inp) ?>">
                        <button type="button" data-cepat="gejala"
                            class="inline-flex h-[42px] shrink-0 items-center justify-center rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">
                            Tambah
                        </button>
                    </div>
                    <p data-cepat-pesan="gejala" class="mt-space-2xs text-label-md text-muted-foreground"></p>
                </div>
                <?= $pesan($galat, 'gejala') ?>
            </div>

            <div class="grid gap-space-lg sm:grid-cols-2">
                <div>
                    <label for="kategori_keluhan_id" class="text-label-sm font-medium text-muted-foreground">
                        Kategori keluhan <span class="text-destructive" aria-hidden="true">*</span>
                    </label>
                    <div class="mt-space-2xs flex items-center gap-space-sm">
                        <select id="kategori_keluhan_id" name="kategori_keluhan_id" required
                            data-galat-field="kategori_keluhan_id" data-pesan-wajib="Kategori keluhan wajib dipilih."
                            aria-describedby="galat-kategori_keluhan_id"
                            class="<?= e($inp) ?> pilih-kategori">
                            <option value="" <?= $nilai['kategori_keluhan_id'] === null ? 'selected' : '' ?>>Pilih kategori</option>
                            <?php foreach ($kategoriPerKelompok as $kelompok => $daftarKategori): ?>
                                <optgroup label="<?= e((string) $kelompok) ?>" data-kelompok="<?= e((string) $kelompok) ?>">
                                    <?php foreach ($daftarKategori as $k): ?>
                                        <option value="<?= (int) $k['id'] ?>" <?= (int) $nilai['kategori_keluhan_id'] === (int) $k['id'] ? 'selected' : '' ?>>
                                            <?= e((string) $k['nama']) ?><?= (int) ($k['aktif'] ?? 1) !== 1 ? ' (nonaktif)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?= $pesan($galat, 'kategori_keluhan_id') ?>
                    <p class="mt-space-2xs text-label-md text-muted-foreground">
                        Satu kategori utama per kunjungan, dipakai untuk rekap tren.
                    </p>

                    <div class="mt-space-sm border-t border-border pt-space-sm">
                        <p class="text-label-md text-muted-foreground">Tidak ada di daftar? Tambah cepat</p>
                        <div class="mt-space-2xs flex items-center gap-space-sm">
                            <input type="text" maxlength="120" autocomplete="off" data-cepat-nama="kategori"
                                placeholder="Kategori baru"
                                class="<?= e($inp) ?>">
                            <button type="button" data-cepat="kategori"
                                class="inline-flex h-[42px] shrink-0 items-center justify-center rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">
                                Tambah
                            </button>
                        </div>
                        <p data-cepat-pesan="kategori" class="mt-space-2xs text-label-md text-muted-foreground"></p>
                    </div>
                </div>

                <div>
                    <label for="suhu" class="text-label-sm font-medium text-muted-foreground">
                        Suhu tubuh <span class="text-destructive" aria-hidden="true">*</span>
                    </label>
                    <div class="mt-space-2xs flex items-center gap-space-sm">
                        <input id="suhu" name="suhu" type="text" inputmode="decimal" pattern="[0-9]+([.][0-9]+)?" required
                            data-galat-field="suhu" data-pesan-wajib="Suhu tubuh wajib diisi."
                            aria-describedby="galat-suhu"
                            value="<?= e((string) $nilai['suhu']) ?>"
                            placeholder="Contoh: 36.5"
                            class="<?= e($inp) ?> font-mono">
                        <span class="shrink-0 text-body-md text-muted-foreground">&deg;C</span>
                    </div>
                    <?= $pesan($galat, 'suhu') ?>
                    <p class="mt-space-2xs text-label-md text-muted-foreground">Masukkan angka 34.0 sampai 42.0.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================ Tindakan ============================ -->
    <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card">
        <div class="flex flex-col gap-space-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-headline-sm text-foreground">
                    Tindakan <span class="text-destructive" aria-hidden="true">*</span>
                </h2>
                <p class="text-body-sm text-muted-foreground">Pilih minimal satu tindakan. Boleh lebih dari satu.</p>
            </div>
            <button type="button" data-tambah="tindakan"
                class="inline-flex h-[38px] items-center gap-space-xs self-start rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">
                <?= icon('plus', 'size-4') ?>
                Tambah baris
            </button>
        </div>

        <!-- Sumber daftar pilihan untuk baris yang dibuat JavaScript. -->
        <select class="hidden" data-sumber="tindakan" aria-hidden="true" tabindex="-1">
            <option value="">Belum dipilih</option>
            <?php foreach ($tindakanMaster as $t): ?>
                <option value="<?= (int) $t['id'] ?>" data-wajib-obat="<?= (int) ($t['wajib_obat'] ?? 0) ?>"><?= e((string) $t['nama']) ?></option>
            <?php endforeach; ?>
        </select>

        <div id="wadah-tindakan" class="mt-space-md flex flex-col gap-space-sm">
            <?php foreach ($barisTindakan as $indeks => $tindakanId): ?>
                <div class="flex items-center gap-space-sm">
                    <select name="tindakan[<?= (int) ($tindakanId ?? 0) ?>]"
                        <?= $nilai['tindakan'] === [] && $indeks === 0 ? 'required' : '' ?>
                        data-galat-field="tindakan" data-pesan-wajib="Tindakan wajib dipilih minimal satu."
                        aria-describedby="galat-tindakan"
                        class="<?= e($inp) ?> pilih-tindakan">
                        <option value="">Belum dipilih</option>
                        <?php foreach ($tindakanMaster as $t): ?>
                            <option value="<?= (int) $t['id'] ?>" data-wajib-obat="<?= (int) ($t['wajib_obat'] ?? 0) ?>" <?= (int) $tindakanId === (int) $t['id'] ? 'selected' : '' ?>>
                                <?= e((string) $t['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" data-hapus
                        class="flex size-[42px] shrink-0 items-center justify-center rounded-[10px] border border-border text-muted-foreground transition-colors hover:bg-muted hover:text-destructive"
                        title="Hapus baris">
                        <?= icon('trash', 'size-4') ?>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
        <?= $pesan($galat, 'tindakan') ?>

        <?php if ($tindakanMaster === []): ?>
            <p class="mt-space-md text-label-md text-muted-foreground">
                Daftar tindakan masih kosong. Tambahkan lewat master di halaman Master.
            </p>
        <?php endif; ?>

        <div class="mt-space-lg border-t border-border pt-space-md">
            <p class="text-label-sm font-medium text-muted-foreground">Tidak ada di daftar? Tambah cepat</p>
            <div class="mt-space-2xs flex flex-col gap-space-sm sm:flex-row sm:items-center">
                <input type="text" maxlength="120" autocomplete="off" data-cepat-nama="tindakan"
                    placeholder="Nama tindakan baru"
                    class="<?= e($inp) ?>">
                <button type="button" data-cepat="tindakan"
                    class="inline-flex h-[42px] shrink-0 items-center justify-center gap-space-xs rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">
                    <?= icon('plus', 'size-4') ?>
                    Tambah ke daftar
                </button>
            </div>
            <p data-cepat-pesan="tindakan" class="mt-space-2xs text-label-md text-muted-foreground"></p>
        </div>
    </section>

    <!-- ============================ Obat ============================ -->
    <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card">
        <div class="flex flex-col gap-space-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-headline-sm text-foreground">
                    Obat <span data-obat-wajib-mark class="text-destructive" aria-hidden="true" <?= $obatWajib ? '' : 'hidden' ?>>*</span>
                </h2>
                <p class="text-body-sm text-muted-foreground">Pilih obat jika tindakan yang dipilih mewajibkan obat. Dosis tetap opsional.</p>
            </div>
            <button type="button" data-tambah="obat"
                class="inline-flex h-[38px] items-center gap-space-xs self-start rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">
                <?= icon('plus', 'size-4') ?>
                Tambah baris
            </button>
        </div>

        <select class="hidden" data-sumber="obat" aria-hidden="true" tabindex="-1">
            <option value="">Belum dipilih</option>
            <?php foreach ($obatMaster as $o): ?>
                <option value="<?= (int) $o['id'] ?>"><?= e((string) $o['nama']) ?></option>
            <?php endforeach; ?>
        </select>

        <div id="wadah-obat" class="mt-space-md flex flex-col gap-space-sm">
            <?php foreach ($barisObat as $n => $row): ?>
                <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-[minmax(0,1fr)_minmax(0,12rem)_42px]">
                    <select name="obat[<?= (int) ($row['id'] ?? $n) ?>]"
                        <?= $obatWajib && $n === array_key_first($barisObat) ? 'required' : '' ?>
                        data-galat-field="obat" data-pesan-wajib="Obat wajib dipilih untuk tindakan yang mewajibkan obat."
                        aria-describedby="galat-obat"
                        class="<?= e($inp) ?> pilih-obat">
                        <option value="">Belum dipilih</option>
                        <?php foreach ($obatMaster as $o): ?>
                            <option value="<?= (int) $o['id'] ?>" <?= (int) $row['id'] === (int) $o['id'] ? 'selected' : '' ?>>
                                <?= e((string) $o['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input name="dosis[<?= (int) ($row['id'] ?? $n) ?>]" type="text" maxlength="60"
                        value="<?= e((string) $row['dosis']) ?>"
                        placeholder="Dosis"
                        class="<?= e($inp) ?>">
                    <button type="button" data-hapus
                        class="flex h-[42px] items-center justify-center rounded-[10px] border border-border text-muted-foreground transition-colors hover:bg-muted hover:text-destructive"
                        title="Hapus baris">
                        <?= icon('trash', 'size-4') ?>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
        <?= $pesan($galat, 'obat') ?>

        <?php if ($obatMaster === []): ?>
            <p class="mt-space-md text-label-md text-muted-foreground">
                Daftar obat masih kosong. Tambahkan lewat master di halaman Master.
            </p>
        <?php endif; ?>

        <div class="mt-space-lg border-t border-border pt-space-md">
            <p class="text-label-sm font-medium text-muted-foreground">Tidak ada di daftar? Tambah cepat</p>
            <div class="mt-space-2xs flex flex-col gap-space-sm sm:flex-row sm:items-center">
                <input type="text" maxlength="120" autocomplete="off" data-cepat-nama="obat"
                    placeholder="Nama obat baru"
                    class="<?= e($inp) ?>">
                <input type="text" maxlength="60" autocomplete="off" data-cepat-dosis="obat"
                    placeholder="Dosis (opsional)"
                    class="<?= e($inp) ?> sm:max-w-[12rem]">
                <button type="button" data-cepat="obat"
                    class="inline-flex h-[42px] shrink-0 items-center justify-center gap-space-xs rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted">
                    <?= icon('plus', 'size-4') ?>
                    Tambah ke daftar
                </button>
            </div>
            <p data-cepat-pesan="obat" class="mt-space-2xs text-label-md text-muted-foreground"></p>
        </div>
    </section>

    <!-- ============================ Tindak lanjut ============================ -->
    <section class="rounded-2xl border border-border bg-card p-space-xl shadow-card">
        <h2 class="text-headline-sm text-foreground">Tindak lanjut</h2>

        <fieldset class="mt-space-lg">
            <legend class="text-label-sm font-medium text-muted-foreground">
                Status <span class="text-destructive" aria-hidden="true">*</span>
            </legend>
            <div class="mt-space-2xs grid gap-space-sm sm:grid-cols-3">
                <?php foreach (Layanan::STATUS as $indeks => $st): ?>
                    <label class="flex cursor-pointer items-center gap-space-sm rounded-[10px] border border-input bg-card px-space-md py-space-sm text-body-md text-foreground transition-colors hover:bg-muted/60 has-[:checked]:border-primary has-[:checked]:bg-accent has-[:checked]:font-semibold">
                        <input type="radio" name="status" value="<?= e($st) ?>"
                            <?= $indeks === 0 ? 'required' : '' ?>
                            data-galat-field="status" data-pesan-wajib="Status wajib dipilih."
                            aria-describedby="galat-status"
                            <?= $nilai['status'] === $st ? 'checked' : '' ?>
                            class="size-4 accent-[#264541]">
                        <?= e(status_label($st)) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <?= $pesan($galat, 'status') ?>
        </fieldset>

        <div class="mt-space-lg">
            <label for="keterangan" class="text-label-sm font-medium text-muted-foreground">Keterangan tindak lanjut (opsional)</label>
            <textarea id="keterangan" name="keterangan" rows="2" maxlength="1000"
                placeholder="Contoh: istirahat di UKS sampai jam pelajaran berikutnya"
                class="<?= e($inp) ?> mt-space-2xs h-auto min-h-[64px] resize-y py-space-sm"><?= e((string) $nilai['keterangan']) ?></textarea>
            <?= $pesan($galat, 'keterangan') ?>
        </div>
    </section>

    <!-- ============================ Aksi ============================ -->
    <div class="flex flex-col gap-space-md sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= e(base_url('siswa/' . (int) $siswa['id'])) ?>"
            class="text-label-lg font-semibold text-muted-foreground hover:text-foreground hover:underline">
            Batal
        </a>

        <button type="submit"
            class="inline-flex h-[46px] items-center justify-center gap-space-sm rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
            <?= icon('check', 'size-[18px]') ?>
            <?= $ubah ? 'Simpan perbaikan' : 'Simpan catatan layanan' ?>
        </button>
    </div>
</form>

<?php if ($boleh_void): ?>
    <details class="mt-space-xl rounded-2xl border border-dashed border-destructive/40 bg-card p-space-xl">
        <summary class="cursor-pointer text-label-lg font-semibold text-destructive">Batalkan catatan ini</summary>
        <p class="mt-space-sm text-body-sm text-muted-foreground">
            Catatan tidak dihapus, hanya ditandai dibatalkan beserta alasannya. Riwayat kesehatan tetap jujur dan
            angka pada laporan otomatis tidak lagi menghitung catatan ini.
        </p>

        <form method="post" action="<?= e(base_url('layanan/' . (int) $layananId . '/void')) ?>" class="mt-space-lg flex flex-col gap-space-md">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div>
                <label for="alasan_void" class="text-label-sm font-medium text-muted-foreground">Alasan pembatalan</label>
                <input id="alasan_void" name="alasan_void" type="text" maxlength="255" required
                    placeholder="Contoh: salah pilih siswa"
                    class="<?= e($inp) ?> mt-space-2xs">
            </div>
            <button type="submit"
                class="inline-flex h-[42px] items-center justify-center gap-space-sm self-start rounded-[10px] border border-destructive/50 px-space-lg text-label-lg font-semibold text-destructive transition-colors hover:bg-rujuk-bg">
                <?= icon('trash', 'size-4') ?>
                Batalkan catatan
            </button>
        </form>
    </details>
<?php endif; ?>

<script src="<?= e(asset('js/layanan.js') . '?v=' . config('app_version')) ?>"></script>
