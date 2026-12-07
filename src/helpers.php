<?php
declare(strict_types=1);

/**
 * Membaca konfigurasi aplikasi.
 */
function config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;

    if ($config === null) {
        $base   = dirname(__DIR__);
        $config = require $base . '/config/config.php';

        /*
         | Override lokal (tidak ikut di-commit). Dipakai di komputer UKS
         | untuk menimpa nilai seperti koneksi basis data tanpa mengubah
         | berkas yang dilacak git.
         */
        $lokal = $base . '/config/config.local.php';

        if (is_file($lokal)) {
            $override = require $lokal;

            if (is_array($override)) {
                $config = array_replace_recursive($config, $override);
            }
        }
    }

    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? $default;
}

/**
 * Meng-escape teks untuk output HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Menyusun URL relatif terhadap root aplikasi.
 */
function base_url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

/**
 * Menyusun URL untuk berkas di public/assets.
 */
function asset(string $path): string
{
    return base_url('assets/' . ltrim($path, '/'));
}

/**
 * Merender sebuah template menjadi string.
 *
 * Catatan: variabel dari `$vars` dimasukkan ke lingkup template dengan
 * `extract()`. Kunci bernama `vars`, `file`, atau `template` akan dilewati
 * (EXTR_SKIP), jadi jangan memakai nama kunci tersebut.
 */
function view(string $template, array $vars = []): string
{
    $file = BASE_PATH . '/templates/' . $template . '.php';

    if (!is_file($file)) {
        throw new RuntimeException("View tidak ditemukan: {$template}");
    }

    extract($vars, EXTR_SKIP);

    ob_start();
    require $file;

    return (string) ob_get_clean();
}

/**
 * Merender template di dalam layout utama, lalu mengirimkannya.
 */
function render(string $template, array $data = []): void
{
    $data['content'] = view($template, $data);

    echo view('layout', $data);
}

/**
 * Mengalihkan ke sebuah URL, lalu menghentikan eksekusi.
 */
function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

/**
 * Menyimpan pesan singkat untuk ditampilkan sekali pada permintaan berikutnya.
 */
function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

/**
 * Mengambil dan menghapus pesan singkat.
 */
function take_flash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $message;
}

/**
 * Token CSRF untuk form.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

/**
 * Memeriksa token CSRF yang dikirim dari form.
 */
function csrf_verify(?string $token): bool
{
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals((string) $_SESSION['csrf_token'], $token);
}

/**
 * Merender template di dalam kerangka aplikasi (sidebar + topbar).
 */
function render_app(string $template, array $data = []): void
{
    $data['content'] = view($template, $data);

    echo view('layout_app', $data);
}

/**
 * Ikon SVG inline.
 */
function icon(string $name, string $class = 'size-5'): string
{
    return Icons::render($name, $class);
}

/**
 * Daftar menu sidebar.
 *
 * `siap` menandai modul yang sudah ada isinya. Modul yang belum siap
 * ditampilkan sebagai menu terkunci, bukan tautan yang mendarat di halaman
 * kosong.
 *
 * @return list<array{key:string,label:string,path:string,icon:string,siap:bool}>
 */
function nav_items(): array
{
    return [
        ['key' => 'dashboard',  'label' => 'Dashboard',          'path' => 'dashboard',     'icon' => 'dashboard', 'siap' => true],
        ['key' => 'analitik',   'label' => 'Analitik',           'path' => 'dashboard/analitik', 'icon' => 'activity', 'siap' => true],
        ['key' => 'layanan',    'label' => 'Catat Layanan',      'path' => 'layanan/baru',  'icon' => 'pen',       'siap' => true],
        ['key' => 'siswa',      'label' => 'Daftar Siswa',       'path' => 'siswa',         'icon' => 'users',     'siap' => true],
        ['key' => 'verifikasi', 'label' => 'Verifikasi',         'path' => 'verifikasi',    'icon' => 'verified',  'siap' => true],
        ['key' => 'laporan',    'label' => 'Laporan',            'path' => 'laporan',       'icon' => 'report',    'siap' => true],
        /*
         | Presensi Kerja UKS adalah mekanisme kontrol pelaporan petugas.
         | Kepala UKS mendapat halaman kepatuhan, bukan presensi.
         */
        Auth::isKepala()
            ? ['key' => 'kepatuhan', 'label' => 'Kepatuhan Presensi', 'path' => 'kepatuhan', 'icon' => 'clipboard', 'siap' => true]
            : ['key' => 'presensi',  'label' => 'Presensi Kerja',     'path' => 'presensi',  'icon' => 'clipboard-check', 'siap' => true],
        ['key' => 'master',     'label' => 'Master Data',        'path' => 'master', 'icon' => 'pill', 'siap' => true],
        ['key' => 'akun',       'label' => Auth::isKepala() ? 'Kelola Akun' : 'Akun Saya', 'path' => 'akun', 'icon' => 'key', 'siap' => true],
    ];
}

/**
 * Menu sidebar yang sudah dikelompokkan.
 *
 * Sembilan menu datar sulit dipindai, terutama bagi staf non-teknis.
 * Pengelompokan di sini hanya soal tampilan; `key`, `path`, dan aturan
 * peran tetap sama dengan `nav_items()`.
 *
 * @return list<array{label:string,items:list<array{key:string,label:string,path:string,icon:string,siap:bool}>}>
 */
function nav_groups(): array
{
    $items = [];

    foreach (nav_items() as $item) {
        $items[$item['key']] = $item;
    }

    $susunan = [
        ['label' => 'Ringkasan', 'keys' => ['dashboard', 'analitik']],
        ['label' => 'Pelayanan', 'keys' => ['layanan', 'siswa', 'verifikasi']],
        ['label' => 'Laporan',   'keys' => ['laporan', Auth::isKepala() ? 'kepatuhan' : 'presensi']],
        ['label' => 'Pengaturan', 'keys' => ['master', 'akun']],
    ];

    $grup = [];

    foreach ($susunan as $bagian) {
        $isi = [];

        foreach ($bagian['keys'] as $key) {
            if (isset($items[$key])) {
                $isi[] = $items[$key];
            }
        }

        if ($isi !== []) {
            $grup[] = ['label' => $bagian['label'], 'items' => $isi];
        }
    }

    return $grup;
}

/**
 * Nama bulan dalam Bahasa Indonesia.
 *
 * @return array{0:list<string>,1:list<string>} [panjang, singkat]
 */
function nama_bulan(): array
{
    return [
        ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
        ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
    ];
}

/**
 * Memformat tanggal (Y-m-d) menjadi bentuk Bahasa Indonesia.
 *
 * @param string $gaya 'panjang' atau 'singkat'
 */
function format_tanggal_id(?string $tanggal, string $gaya = 'panjang'): string
{
    if ($tanggal === null || $tanggal === '') {
        return '-';
    }

    $waktu = strtotime($tanggal);

    if ($waktu === false) {
        return $tanggal;
    }

    [$panjang, $singkat] = nama_bulan();
    $hari  = (int) date('j', $waktu);
    $bulan = (int) date('n', $waktu) - 1;
    $tahun = date('Y', $waktu);

    return match ($gaya) {
        'short', 'singkat' => $hari . ' ' . $singkat[$bulan] . ' ' . $tahun,
        'hari_bulan'       => $hari . ' ' . $singkat[$bulan],
        default            => $hari . ' ' . $panjang[$bulan] . ' ' . $tahun,
    };
}

/**
 * Mengambil jam (H:i) dari sebuah datetime.
 */
function format_jam(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return '-';
    }

    $waktu = strtotime($datetime);

    return $waktu === false ? '-' : date('H:i', $waktu);
}

/**
 * Memeriksa tanggal format Y-m-d yang benar-benar ada.
 *
 * Dipakai untuk parameter dari URL (mis. ?tanggal=2026-10-15). Mengembalikan
 * null kalau bentuknya salah atau tanggalnya tidak ada (mis. 2026-02-31),
 * supaya nilai dari pengguna tidak pernah masuk ke kueri apa adanya.
 */
function tanggal_valid(?string $nilai): ?string
{
    if (!is_string($nilai) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nilai, $cocok)) {
        return null;
    }

    return checkdate((int) $cocok[2], (int) $cocok[3], (int) $cocok[1]) ? $nilai : null;
}

/**
 * Mengambil nama berkas untuk unduhan, dengan tanggal di dalamnya.
 */
function nama_berkas_unduhan(string $awalan, string $tanggal, string $ekstensi): string
{
    return $awalan . '-' . $tanggal . '.' . $ekstensi;
}

/**
 * Menyusun keterangan periode untuk satu tahun penuh.
 *
 * @return array{mode:string,nilai:string,awal:string,akhir:string,label:string,label_berkas:string,awalan_berkas:string}
 */
function periode_tahunan(int $tahun): array
{
    return [
        'mode'          => 'tahunan',
        'nilai'         => sprintf('%04d', $tahun),
        'awal'          => sprintf('%04d-01-01', $tahun),
        'akhir'         => sprintf('%04d-12-31', $tahun),
        'label'         => 'Tahun ' . $tahun,
        'label_berkas'  => sprintf('%04d', $tahun),
        'awalan_berkas' => 'laporan-tahunan',
    ];
}

/**
 * Menyusun keterangan periode untuk satu bulan penuh.
 *
 * @return array{mode:string,nilai:string,awal:string,akhir:string,label:string,label_berkas:string,awalan_berkas:string}
 */
function periode_bulanan(int $tahun, int $bulan): array
{
    [$panjang] = nama_bulan();
    $awal      = sprintf('%04d-%02d-01', $tahun, $bulan);

    return [
        'mode'          => 'bulanan',
        'nilai'         => sprintf('%04d-%02d', $tahun, $bulan),
        'awal'          => $awal,
        'akhir'         => date('Y-m-t', (int) strtotime($awal)),
        'label'         => $panjang[$bulan - 1] . ' ' . $tahun,
        'label_berkas'  => sprintf('%04d-%02d', $tahun, $bulan),
        'awalan_berkas' => 'laporan-bulanan',
    ];
}

/**
 * Menerjemahkan satu parameter periode menjadi rentang tanggal.
 *
 * Satu parameter menangani tiga bentuk, dibedakan dari bentuknya sendiri:
 *   * `2026`        -> setahun penuh
 *   * `2026-10`     -> sebulan penuh
 *   * `2026-10-15`  -> sehari
 *
 * Nilai yang tidak dikenali dikembalikan ke tahun berjalan, supaya apa pun
 * yang datang dari URL tidak pernah masuk ke kueri apa adanya.
 *
 * @return array{mode:string,nilai:string,awal:string,akhir:string,label:string,label_berkas:string,awalan_berkas:string}
 */
function periode_parse(?string $nilai): array
{
    $nilai = trim((string) $nilai);

    // Setahun penuh: 2026
    if (preg_match('/^(\d{4})$/', $nilai, $cocok) === 1) {
        $tahun = (int) $cocok[1];

        if ($tahun >= 2000 && $tahun <= 2100) {
            return periode_tahunan($tahun);
        }
    }

    // Sebulan penuh: 2026-10
    if (preg_match('/^(\d{4})-(\d{2})$/', $nilai, $cocok) === 1) {
        $tahun = (int) $cocok[1];
        $bulan = (int) $cocok[2];

        if ($tahun >= 2000 && $tahun <= 2100 && $bulan >= 1 && $bulan <= 12) {
            return periode_bulanan($tahun, $bulan);
        }
    }

    // Sehari: 2026-10-15
    $harian = tanggal_valid($nilai);

    if ($harian !== null) {
        return [
            'mode'          => 'harian',
            'nilai'         => $harian,
            'awal'          => $harian,
            'akhir'         => $harian,
            'label'         => format_tanggal_id($harian, 'panjang'),
            'label_berkas'  => $harian,
            'awalan_berkas' => 'laporan-harian',
        ];
    }

    return periode_tahunan((int) date('Y'));
}

/**
 * Rentang tanggal untuk sebuah periode, siap ditampilkan sebagai keterangan
 * berkas (mis. "1 Januari 2026 - 31 Desember 2026").
 */
function periode_rentang_teks(array $periode): string
{
    if ($periode['awal'] === $periode['akhir']) {
        return format_tanggal_id($periode['awal'], 'panjang');
    }

    return format_tanggal_id($periode['awal'], 'short')
        . ' - '
        . format_tanggal_id($periode['akhir'], 'short');
}

/**
 * Suhu tubuh dalam format Indonesia (koma desimal), satu angka di belakang
 * koma.
 *
 * Nilai dari basis data bisa berupa string (mis. "36.8"), jadi diterima
 * apa adanya lalu diubah ke float.
 *
 * @param string $kosong Teks pengganti bila suhu tidak diukur. Lembar cetak
 *                       memakai '-' (dibaca mata), berkas CSV memakai ''
 *                       (diolah mesin).
 */
function format_suhu(mixed $nilai, string $kosong = '-'): string
{
    if ($nilai === null || $nilai === '' || $nilai === false || !is_numeric($nilai)) {
        return $kosong;
    }

    return number_format((float) $nilai, 1, ',', '');
}

/**
 * Kategori suhu: 'tinggi', 'sedang', 'normal', atau 'kosong'.
 *
 * Ambang batas sengaja ditulis SEKALI di sini, supaya tampilan layar (kelas
 * Tailwind) dan lembar Excel (gaya inline) tidak pernah berbeda:
 *   * di bawah 37,5 °C  -> normal
 *   * 37,5 - 37,9 °C    -> sedang (subfebris, perlu diperhatikan)
 *   * 38,0 °C ke atas   -> tinggi (demam)
 */
function suhu_kategori(mixed $nilai): string
{
    if ($nilai === null || $nilai === '' || $nilai === false || !is_numeric($nilai)) {
        return 'kosong';
    }

    $suhu = (float) $nilai;

    if ($suhu >= 38.0) {
        return 'tinggi';
    }

    if ($suhu >= 37.5) {
        return 'sedang';
    }

    return 'normal';
}

/**
 * Kelas warna Tailwind untuk nilai suhu (dipakai di layar).
 *
 * Nilai demam ditebalkan supaya tetap menonjol kalau laporan dicetak
 * hitam-putih. Warna memakai token di templates/partials/head.php.
 */
function suhu_kelas(mixed $nilai): string
{
    return match (suhu_kategori($nilai)) {
        'tinggi' => 'text-rujuk-fg font-semibold',
        'sedang' => 'text-kamar-fg font-semibold',
        'kosong' => 'text-muted-foreground',
        default  => 'text-foreground',
    };
}

/**
 * Gaya warna inline untuk suhu di berkas Excel (HTML -> .xls).
 *
 * Warna sama dengan token status di templates/partials/head.php, ditulis
 * sebagai CSS karena berkas Excel tidak mengenal kelas Tailwind.
 */
function suhu_gaya_excel(mixed $nilai): string
{
    return match (suhu_kategori($nilai)) {
        'tinggi' => 'color:#9B3B2A;font-weight:bold;',
        'sedang' => 'color:#8A6D1F;font-weight:bold;',
        'kosong' => 'color:#6F746C;',
        default  => '',
    };
}

/**
 * Label status tindak lanjut.
 */
function status_label(string $status): string
{
    return match ($status) {
        'di_uks'   => 'Di UKS',
        'di_kamar' => 'Di kamar',
        'dirujuk'  => 'Dirujuk',
        'belum'    => 'Belum terverifikasi',
        default    => $status,
    };
}

/**
 * Chip status tindak lanjut (HTML).
 *
 * Warna mengikuti token di templates/partials/head.php.
 */
function status_chip(string $status, bool $dengan_titik = true): string
{
    $gaya = match ($status) {
        'di_uks'   => 'bg-uks-bg text-uks-fg',
        'di_kamar' => 'bg-kamar-bg text-kamar-fg',
        'dirujuk'  => 'bg-rujuk-bg text-rujuk-fg',
        'belum'    => 'border border-dashed border-belum-line bg-belum-bg text-belum-fg',
        default    => 'bg-muted text-muted-foreground',
    };

    $titik = match ($status) {
        'di_uks'   => 'bg-uks-fg',
        'di_kamar' => 'bg-kamar-fg',
        'dirujuk'  => 'bg-rujuk-fg',
        'belum'    => 'bg-belum-dot animate-pulse',
        default    => 'bg-muted-foreground',
    };

    $isi = $dengan_titik
        ? '<span class="size-1.5 shrink-0 rounded-full ' . $titik . '"></span>'
        : '';

    return '<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-space-sm py-0.5 text-label-sm font-medium ' . $gaya . '">'
        . $isi
        . e(status_label($status))
        . '</span>';
}

/**
 * Label hasil akhir penutupan kasus. Bukan diagnosis.
 */
function hasil_label(?string $hasil): string
{
    return match ((string) $hasil) {
        'tuntas'  => 'Tuntas',
        'membaik' => 'Membaik',
        'dirujuk' => 'Dirujuk',
        'lainnya' => 'Lainnya',
        default   => '-',
    };
}

/**
 * Usulan hasil akhir dari status tindak lanjut. Hanya nilai awal form;
 * pengguna boleh menggantinya saat menutup kasus.
 */
function hasil_default(string $status): string
{
    return Layanan::hasilDefault($status);
}

/**
 * Chip hasil akhir penutupan kasus (HTML).
 */
function hasil_chip(?string $hasil): string
{
    $gaya = match ((string) $hasil) {
        'tuntas'  => 'bg-uks-bg text-uks-fg',
        'membaik' => 'bg-kamar-bg text-kamar-fg',
        'dirujuk' => 'bg-rujuk-bg text-rujuk-fg',
        default   => 'bg-muted text-muted-foreground',
    };

    return '<span class="inline-flex items-center whitespace-nowrap rounded-full px-space-sm py-0.5 text-label-sm font-medium '
        . $gaya . '">' . e(hasil_label($hasil)) . '</span>';
}

/**
 * Label peristiwa kasus.
 */
function peristiwa_label(string $jenis): string
{
    return match ($jenis) {
        'dibuat'          => 'Dibuat',
        'status_diubah'   => 'Status diubah',
        'selesai'         => 'Ditutup',
        'dibuka_kembali'  => 'Dibuka kembali',
        'dibatalkan'      => 'Dibatalkan',
        default           => $jenis,
    };
}

/**
 * Penanda kecil untuk siswa yang datanya belum diverifikasi (HTML).
 *
 * Sengaja terpisah dari chip status tindak lanjut: sebelumnya status
 * "Belum terverifikasi" menimpa status "Dirujuk"/"Di kamar", sehingga
 * informasi rujukan hilang dari daftar.
 */
function verify_chip(): string
{
    return '<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-dashed border-belum-line px-space-xs py-0.5 text-label-sm font-medium text-belum-fg" title="Data siswa belum diverifikasi Kepala UKS">'
        . '<span class="size-1.5 shrink-0 rounded-full bg-belum-dot"></span>'
        . 'Belum terverifikasi'
        . '</span>';
}

/**
 * Chip status keaktifan siswa (HTML).
 */
function siswa_status_chip(string $status): string
{
    $aktif = $status === 'aktif';

    $gaya = $aktif
        ? 'bg-uks-bg text-uks-fg'
        : 'bg-muted text-muted-foreground';

    $titik = $aktif ? 'bg-uks-fg' : 'bg-muted-foreground';

    return '<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-space-sm py-0.5 text-label-sm font-medium ' . $gaya . '">'
        . '<span class="size-1.5 shrink-0 rounded-full ' . $titik . '"></span>'
        . e(Siswa::statusLabel($status))
        . '</span>';
}

/**
 * Status tindak lanjut plus penanda verifikasi (HTML).
 *
 * Dipakai bersama oleh daftar dan tabel supaya keduanya konsisten.
 */
function status_marker(int $terverifikasi, string $status): string
{
    $html = '<span class="flex flex-wrap items-center gap-space-xs">'
        . status_chip($status);

    if ($terverifikasi !== 1) {
        $html .= verify_chip();
    }

    return $html . '</span>';
}
