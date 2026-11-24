<?php
/** @var string $jenis */
/** @var list<array<string,mixed>> $daftar */
/** @var array{total:int,aktif:int,nonaktif:int} $ringkasan */
/** @var bool $kepala */
/** @var array<string,string> $galat */
/** @var array{nama:string,dosis:string,kelompok?:string,waspada_menular?:bool,wajib_obat?:bool} $nilai */
/** @var array<string,mixed>|null $ubah */
$jenis     = $jenis ?? 'obat';
$daftar    = $daftar ?? [];
$ringkasan = $ringkasan ?? ['total' => 0, 'aktif' => 0, 'nonaktif' => 0];
$kepala    = $kepala ?? false;
$galat     = $galat ?? [];
$nilai     = $nilai ?? ['nama' => '', 'dosis' => ''];
$ubah      = $ubah ?? null;

$labelJenis = [
    'obat'     => ['judul' => 'Obat',             'tunggal' => 'obat'],
    'tindakan' => ['judul' => 'Tindakan',         'tunggal' => 'tindakan'],
    'kategori' => ['judul' => 'Kategori Keluhan', 'tunggal' => 'kategori keluhan'],
    'gejala'   => ['judul' => 'Gejala',           'tunggal' => 'gejala'],
];

$label          = $labelJenis[$jenis]['judul'] ?? 'Master';
$tunggal        = $labelJenis[$jenis]['tunggal'] ?? 'data';
$punyaDosis     = $jenis === 'obat';
$punyaKelompok  = $jenis === 'kategori';
$punyaWajibObat = $jenis === 'tindakan';
$sedangUbah     = $ubah !== null;
$nilaiNama      = (string) ($nilai['nama'] ?? '');
$nilaiDosis     = (string) ($nilai['dosis'] ?? '');
$nilaiKelompok  = (string) ($nilai['kelompok'] ?? 'Lain');
$nilaiWaspada   = (bool) ($nilai['waspada_menular'] ?? false);
$nilaiWajibObat = (bool) ($nilai['wajib_obat'] ?? false);
$tautanJenis = static fn (string $j): string => base_url('master?jenis=' . urlencode($j));
$tautanBatal = base_url('master?jenis=' . urlencode($jenis));

$gayaFokus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card';

/** Kelas input dengan penanda galat. */
$kelasInput = static function (string $field) use ($galat): string {
    $dasar = 'mt-space-2xs h-[42px] w-full rounded-[10px] border bg-card px-space-md text-body-md text-foreground outline-none transition-all focus:ring-1';

    return isset($galat[$field])
        ? $dasar . ' border-destructive focus:border-destructive focus:ring-destructive'
        : $dasar . ' border-input focus:border-primary focus:ring-primary';
};

/** Chip status aktif/nonaktif. */
$statusChip = static function (int $aktif): string {
    if ($aktif === 1) {
        return '<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-uks-bg px-space-sm py-0.5 text-label-sm font-medium text-uks-fg">'
            . '<span class="size-1.5 shrink-0 rounded-full bg-uks-fg"></span>Aktif</span>';
    }

    return '<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-muted px-space-sm py-0.5 text-label-sm font-medium text-muted-foreground">'
        . '<span class="size-1.5 shrink-0 rounded-full bg-muted-foreground"></span>Nonaktif</span>';
};

/** Chip kecil untuk penanda tambahan (waspada menular, wajib obat). */
$chipPenanda = static function (string $teks, string $kelas): string {
    return '<span class="inline-flex items-center whitespace-nowrap rounded-full px-space-sm py-0.5 text-label-sm font-medium '
        . $kelas . '">' . e($teks) . '</span>';
};

$ikonJenis = ['obat' => 'pill', 'tindakan' => 'clipboard-check', 'kategori' => 'clipboard', 'gejala' => 'activity'][$jenis] ?? 'settings';
$gayaTombolKecil = 'inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-border bg-card px-space-md text-label-md font-semibold text-primary transition-colors hover:bg-muted active:bg-accent ' . $gayaFokus;
?>

<div class="flex flex-col gap-space-xl">
    <!-- Kepala halaman -->
    <div class="flex flex-col justify-between gap-space-lg md:flex-row md:items-end">
        <div class="flex flex-col">
            <h1 class="text-headline-lg text-balance tracking-tight text-foreground">Master Data</h1>
            <p class="mt-space-2xs max-w-2xl text-body-md text-pretty text-muted-foreground">
                Obat, tindakan, kategori keluhan, dan gejala dipakai berulang saat mencatat layanan.
                Data lama tidak dihapus &mdash; entri yang tidak dipakai lagi cukup dinonaktifkan.
            </p>
        </div>
    </div>

    <?php if (!$kepala): ?>
        <div class="flex items-start gap-space-sm rounded-2xl border border-border bg-muted p-space-lg">
            <span class="mt-0.5 shrink-0 text-kamar-fg"><?= icon('alert', 'size-5') ?></span>
            <p class="text-body-md text-muted-foreground">
                <span class="font-semibold text-foreground">Hanya Kepala UKS yang dapat mengelola master.</span>
                Anda tetap bisa melihat daftar ini. Entri baru untuk pencatatan layanan bisa ditambahkan
                lewat tombol tambah cepat di form Catat Layanan.
            </p>
        </div>
    <?php endif; ?>

    <!-- Pemilih jenis master -->
    <div class="flex flex-wrap gap-0.5 self-start rounded-[10px] border border-border bg-muted p-0.5" role="group" aria-label="Pilih jenis master">
        <?php foreach ($labelJenis as $kunci => $info): ?>
            <?php $aktif = $kunci === $jenis; ?>
            <a
                href="<?= e($tautanJenis($kunci)) ?>"
                class="inline-flex h-9 whitespace-nowrap items-center rounded-[8px] px-space-lg text-label-lg font-semibold transition-colors <?= $gayaFokus ?> <?= $aktif ? 'bg-card text-primary shadow-card' : 'text-muted-foreground hover:text-foreground' ?>"
                <?= $aktif ? 'aria-current="page"' : '' ?>
            ><?= e($info['judul']) ?></a>
        <?php endforeach; ?>
    </div>

    <!-- Ringkasan jenis yang sedang dibuka -->
    <div class="grid grid-cols-3 gap-space-sm sm:gap-space-md">
        <?php
        $kartu = [
            ['label' => 'Total',    'nilai' => (int) $ringkasan['total']],
            ['label' => 'Aktif',    'nilai' => (int) $ringkasan['aktif']],
            ['label' => 'Nonaktif', 'nilai' => (int) $ringkasan['nonaktif']],
        ];
        ?>
        <?php foreach ($kartu as $k): ?>
            <div class="rounded-2xl border border-border bg-card p-space-md shadow-card sm:p-space-lg">
                <p class="text-label-sm uppercase tracking-wide text-muted-foreground"><?= e($k['label']) ?></p>
                <p class="mt-space-2xs font-mono text-headline-lg tracking-tight text-foreground"><?= (int) $k['nilai'] ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($kepala): ?>
        <!-- Form tambah / ubah -->
        <section id="form-master" class="rounded-2xl border border-border bg-card p-space-xl shadow-card" aria-labelledby="judul-form-master">
            <div class="flex flex-col gap-space-2xs">
                <h2 id="judul-form-master" class="text-headline-sm text-foreground">
                    <?= $sedangUbah ? 'Ubah ' . e($label) : 'Tambah ' . e($label) ?>
                </h2>
                <p class="text-body-sm text-muted-foreground">
                    <?php if ($sedangUbah): ?>
                        Nama baru langsung terlihat pada pilihan saat mencatat layanan. Catatan lama tetap memakai baris yang sama.
                    <?php else: ?>
                        Entri baru langsung aktif dan bisa dipilih saat mencatat layanan.
                    <?php endif; ?>
                </p>
            </div>

            <?php if (isset($galat['umum'])): ?>
                <p class="mt-space-md flex items-start gap-space-sm rounded-[10px] border border-destructive/30 bg-destructive/5 px-space-md py-space-sm text-body-md text-destructive" role="alert">
                    <?= icon('alert', 'mt-0.5 size-4 shrink-0') ?>
                    <span><?= e($galat['umum']) ?></span>
                </p>
            <?php endif; ?>

            <form
                method="post"
                action="<?= e($sedangUbah ? base_url('master/ubah') : base_url('master/tambah')) ?>"
                class="mt-space-lg"
            >
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
                <?php if ($sedangUbah): ?>
                    <input type="hidden" name="id" value="<?= (int) $ubah['id'] ?>">
                <?php endif; ?>

                <div class="grid gap-space-md md:grid-cols-2">
                    <div>
                        <label for="nama" class="text-label-lg font-medium text-foreground">
                            Nama <?= e($label) ?> <span class="text-destructive" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="nama"
                            name="nama"
                            type="text"
                            required
                            maxlength="120"
                            autocomplete="off"
                            value="<?= e($nilaiNama) ?>"
                            class="<?= e($kelasInput('nama')) ?>"
                            placeholder="Contoh: <?= e($jenis === 'obat' ? 'Paracetamol' : ($jenis === 'tindakan' ? 'Kompres hangat' : ($jenis === 'gejala' ? 'Batuk' : 'Sakit perut'))) ?>"
                        >
                        <?php if (isset($galat['nama'])): ?>
                            <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['nama']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($punyaDosis): ?>
                        <div>
                            <label for="dosis" class="text-label-lg font-medium text-foreground">
                                Dosis <span class="text-muted-foreground">(opsional)</span>
                            </label>
                            <input
                                id="dosis"
                                name="dosis"
                                type="text"
                                maxlength="100"
                                autocomplete="off"
                                value="<?= e($nilaiDosis) ?>"
                                class="<?= e($kelasInput('dosis')) ?>"
                                placeholder="Contoh: 500 mg, 3x sehari"
                            >
                            <?php if (isset($galat['dosis'])): ?>
                                <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['dosis']) ?></p>
                            <?php else: ?>
                                <p class="mt-space-2xs text-label-sm text-muted-foreground">Boleh dikosongkan bila belum ditentukan.</p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="hidden md:block"></div>
                    <?php endif; ?>
                </div>

                <?php if ($punyaKelompok): ?>
                    <div class="mt-space-md grid gap-space-md md:grid-cols-2">
                        <div>
                            <label for="kelompok" class="text-label-lg font-medium text-foreground">
                                Kelompok <span class="text-destructive" aria-hidden="true">*</span>
                            </label>
                            <select
                                id="kelompok"
                                name="kelompok"
                                class="<?= e($kelasInput('kelompok')) ?>"
                            >
                                <?php foreach (Master::KELOMPOK as $kelompok): ?>
                                    <option value="<?= e($kelompok) ?>" <?= $nilaiKelompok === $kelompok ? 'selected' : '' ?>>
                                        <?= e($kelompok) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($galat['kelompok'])): ?>
                                <p class="mt-space-2xs text-label-md text-destructive"><?= e($galat['kelompok']) ?></p>
                            <?php else: ?>
                                <p class="mt-space-2xs text-label-sm text-muted-foreground">
                                    Dipakai untuk mengelompokkan pilihan kategori di form layanan dan rekap tren.
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-end">
                            <label class="flex w-full cursor-pointer items-start gap-space-sm rounded-[10px] border border-border bg-card p-space-md">
                                <input
                                    type="checkbox"
                                    name="waspada_menular"
                                    value="1"
                                    class="mt-0.5 size-4 shrink-0 accent-[#264541]"
                                    <?= $nilaiWaspada ? 'checked' : '' ?>
                                >
                                <span class="flex flex-col">
                                    <span class="text-label-lg font-medium text-foreground">Waspada menular</span>
                                    <span class="mt-space-2xs text-label-md text-muted-foreground">
                                        Layak dipantau bila muncul berkelompok. Ini penanda pemantauan, bukan klaim diagnosis menular.
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($punyaWajibObat): ?>
                    <div class="mt-space-md">
                        <label class="flex cursor-pointer items-start gap-space-sm rounded-[10px] border border-border bg-card p-space-md">
                            <input
                                type="checkbox"
                                name="wajib_obat"
                                value="1"
                                class="mt-0.5 size-4 shrink-0 accent-[#264541]"
                                <?= $nilaiWajibObat ? 'checked' : '' ?>
                            >
                            <span class="flex flex-col">
                                <span class="text-label-lg font-medium text-foreground">Mewajibkan obat</span>
                                <span class="mt-space-2xs text-label-md text-muted-foreground">
                                    Bila dicentang, memilih tindakan ini di form layanan mewajibkan minimal satu obat dipilih.
                                </span>
                            </span>
                        </label>
                    </div>
                <?php endif; ?>

                <div class="mt-space-lg flex flex-wrap items-center gap-space-sm border-t border-border pt-space-lg">
                    <button
                        type="submit"
                        class="inline-flex h-[42px] items-center gap-space-sm rounded-[10px] bg-primary px-space-xl text-label-lg font-semibold text-primary-foreground transition-colors duration-200 hover:bg-primary-hover active:bg-primary-hover <?= $gayaFokus ?>"
                    >
                        <?= icon($sedangUbah ? 'check' : 'plus', 'size-[18px]') ?>
                        <?= $sedangUbah ? 'Simpan perubahan' : 'Tambah ' . e($label) ?>
                    </button>
                    <?php if ($sedangUbah): ?>
                        <a
                            href="<?= e($tautanBatal) ?>"
                            class="inline-flex h-[42px] items-center rounded-[10px] border border-border bg-card px-space-lg text-label-lg font-semibold text-primary transition-colors hover:bg-muted <?= $gayaFokus ?>"
                        >Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <!-- Tabel master -->
    <div id="tabel-master" class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
        <?php if ($daftar === []): ?>
            <div class="flex flex-col items-center justify-center px-space-xl py-16 text-center">
                <div class="mb-space-md flex size-14 items-center justify-center rounded-full bg-muted text-primary">
                    <?= icon($ikonJenis, 'size-7') ?>
                </div>
                <h2 class="text-headline-sm text-balance text-foreground">Belum ada data <?= e($tunggal) ?></h2>
                <p class="mt-space-xs max-w-md text-body-md text-pretty text-muted-foreground">
                    <?php if ($kepala): ?>
                        Tambahkan lewat form di atas. Entri baru bisa langsung dipilih saat mencatat layanan.
                    <?php else: ?>
                        Data bisa ditambahkan lewat tambah cepat di form Catat Layanan atau oleh Kepala UKS.
                    <?php endif; ?>
                </p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-border bg-muted text-label-sm uppercase tracking-wider text-muted-foreground">
                            <th scope="col" class="px-space-xl py-space-md font-semibold">Nama</th>
                            <?php if ($punyaDosis): ?>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Dosis</th>
                            <?php endif; ?>
                            <?php if ($punyaKelompok): ?>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Kelompok</th>
                            <?php endif; ?>
                            <?php if ($punyaWajibObat): ?>
                                <th scope="col" class="px-space-md py-space-md font-semibold">Wajib obat</th>
                            <?php endif; ?>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Status</th>
                            <th scope="col" class="px-space-md py-space-md font-semibold">Ditambahkan</th>
                            <?php if ($kepala): ?>
                                <th scope="col" class="px-space-xl py-space-md text-right font-semibold">Tindakan</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border text-body-md">
                        <?php foreach ($daftar as $baris): ?>
                            <?php $aktif = (int) $baris['aktif'] === 1; ?>
                            <tr class="transition-colors duration-200 hover:bg-muted/50">
                                <td class="px-space-xl py-space-md">
                                    <div class="flex flex-wrap items-center gap-space-xs">
                                        <span class="font-medium text-foreground"><?= e((string) $baris['nama']) ?></span>
                                        <?php if ($punyaKelompok && (int) ($baris['waspada_menular'] ?? 0) === 1): ?>
                                            <?= $chipPenanda('Waspada menular', 'bg-kamar-bg text-kamar-fg') ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php if ($punyaDosis): ?>
                                    <td class="px-space-md py-space-md text-muted-foreground">
                                        <?= $baris['dosis'] !== null && $baris['dosis'] !== '' ? e((string) $baris['dosis']) : '-' ?>
                                    </td>
                                <?php endif; ?>
                                <?php if ($punyaKelompok): ?>
                                    <td class="whitespace-nowrap px-space-md py-space-md text-muted-foreground">
                                        <?= e((string) ($baris['kelompok'] ?? 'Lain')) ?>
                                    </td>
                                <?php endif; ?>
                                <?php if ($punyaWajibObat): ?>
                                    <td class="whitespace-nowrap px-space-md py-space-md">
                                        <?php if ((int) ($baris['wajib_obat'] ?? 0) === 1): ?>
                                            <?= $chipPenanda('Wajib obat', 'bg-uks-bg text-uks-fg') ?>
                                        <?php else: ?>
                                            <span class="text-muted-foreground">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td class="whitespace-nowrap px-space-md py-space-md"><?= $statusChip((int) $baris['aktif']) ?></td>
                                <td class="whitespace-nowrap px-space-md py-space-md text-body-sm text-muted-foreground">
                                    <?= !empty($baris['created_at'])
                                        ? e(format_tanggal_id(date('Y-m-d', (int) strtotime((string) $baris['created_at'])), 'short'))
                                        : '-' ?>
                                </td>
                                <?php if ($kepala): ?>
                                    <td class="whitespace-nowrap px-space-xl py-space-md">
                                        <div class="flex flex-wrap items-center justify-end gap-space-xs">
                                            <a
                                                href="<?= e($tautanJenis($jenis) . '&ubah=' . (int) $baris['id'] . '#form-master') ?>"
                                                class="<?= $gayaTombolKecil ?>"
                                            >
                                                <?= icon('pen', 'size-4') ?>
                                                Ubah
                                            </a>
                                            <form method="post" action="<?= e(base_url('master/status')) ?>" class="inline-flex">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $baris['id'] ?>">
                                                <input type="hidden" name="aktif" value="<?= $aktif ? '0' : '1' ?>">
                                                <button
                                                    type="submit"
                                                    class="<?= $gayaTombolKecil ?> <?= $aktif ? 'text-muted-foreground hover:text-destructive' : 'text-primary' ?>"
                                                >
                                                    <?= icon($aktif ? 'minus' : 'check', 'size-4') ?>
                                                    <?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
