<?php
declare(strict_types=1);

/**
 * Smoke test HTTP untuk edit nama & nama pengguna akun.
 *
 * Menjalankan `php -S` sesungguhnya lalu membuktikan aturan rute:
 *   1. perubahan akun sendiri dengan sandi salah ditolak;
 *   2. perubahan akun sendiri dengan sandi benar berhasil;
 *   3. petugas tidak dapat mengubah akun lain;
 *   4. Kepala UKS dapat mengubah akun lain tanpa mengetahui sandinya.
 *
 * Skrip ini membuat dua akun uji di `uks_uji_kp` (petugas dan Kepala UKS),
 * lalu menonaktifkannya di akhir. Tidak ada hard delete. Basis data `uks_kp`,
 * `uks`, dan `uks_uji` tidak pernah disentuh.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

$pdo    = Database::pdo();
$namaDb = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

if ($namaDb !== 'uks_uji_kp') {
    fwrite(
        STDERR,
        'Dilewati: smoke test HTTP akun hanya boleh dijalankan pada basis data uks_uji_kp '
        . '(sekarang: ' . $namaDb . ").\n"
    );
    exit(0);
}

$cek = static function (bool $benar, string $kasus): void {
    if (!$benar) {
        throw new RuntimeException('Gagal: ' . $kasus);
    }
};

$sandiUji        = 'ujiSandi123';
$akhiran         = bin2hex(random_bytes(4));
$usernamePetugas = 'uji_akun_p_' . $akhiran;
$usernameKepala  = 'uji_akun_k_' . $akhiran;

$buatAkun = static function (string $nama, string $username, string $role) use ($pdo, $sandiUji): int {
    $pdo->prepare(
        'INSERT INTO pengguna (nama, username, password_hash, role, aktif, harus_ganti_sandi)
         VALUES (?, ?, ?, ?, 1, 0)'
    )->execute([$nama, $username, password_hash($sandiUji, PASSWORD_DEFAULT), $role]);

    return (int) $pdo->lastInsertId();
};

$petugasId = $buatAkun('Petugas Uji Akun', $usernamePetugas, 'petugas_uks');
$kepalaId  = $buatAkun('Kepala Uji Akun', $usernameKepala, 'kepala_uks');
$cek($petugasId > 0 && $kepalaId > 0, 'dua akun uji berhasil dibuat');

// Pilih port lokal yang kosong, lalu jalankan server bawaan PHP.
$soket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
$cek($soket !== false, 'soket lokal untuk mendengar port tersedia');
$namaSoket = (string) stream_socket_get_name($soket, false);
$port      = (int) substr($namaSoket, strrpos($namaSoket, ':') + 1);
fclose($soket);
$cek($port > 0, 'port lokal untuk php -S ditemukan');

$perintah = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port
    . ' -t ' . escapeshellarg(dirname(__DIR__) . '/public');
$proses = proc_open($perintah, [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
], $pipes);
$cek(is_resource($proses), 'proses php -S berhasil dijalankan');

/** Matikan pohon proses; proc_terminate saja bisa menyisakan anak di Windows. */
$matikanServer = static function () use (&$proses, &$pipes): void {
    if (!is_resource($proses)) {
        return;
    }

    $status = proc_get_status($proses);
    $pid    = isset($status['pid']) ? (int) $status['pid'] : 0;

    foreach ($pipes as &$pipe) {
        if (is_resource($pipe)) {
            fclose($pipe);
        }
    }
    unset($pipe);

    if (PHP_OS_FAMILY === 'Windows' && $pid > 0) {
        exec('taskkill /PID ' . $pid . ' /T /F > NUL 2>&1');
    } else {
        proc_terminate($proses);
    }

    for ($percobaan = 0; $percobaan < 20; $percobaan++) {
        $statusAkhir = proc_get_status($proses);
        if (!(bool) ($statusAkhir['running'] ?? false)) {
            proc_close($proses);
            break;
        }
        usleep(50000);
    }

    $proses = null;
};

register_shutdown_function(static function () use ($matikanServer, $pdo, $petugasId, $kepalaId): void {
    foreach ([$petugasId, $kepalaId] as $idUji) {
        if ($idUji > 0) {
            $pdo->prepare('UPDATE pengguna SET aktif = 0 WHERE id = ?')->execute([$idUji]);
        }
    }

    $matikanServer();
});

$siap = false;
for ($percobaan = 0; $percobaan < 100; $percobaan++) {
    $koneksi = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);

    if (is_resource($koneksi)) {
        fclose($koneksi);
        $siap = true;
        break;
    }

    usleep(50000);
}
$cek($siap, 'server php -S siap menerima permintaan');

$dasar = 'http://127.0.0.1:' . $port;

/**
 * @return array{status:int,body:string,location:string,cookie:?string}
 */
$permintaan = static function (string $metode, string $path, ?string $cookie, array $post = []) use ($dasar): array {
    $header = ['Accept: text/html'];

    if ($cookie !== null && $cookie !== '') {
        $header[] = 'Cookie: ' . $cookie;
    }

    $isi = '';
    if ($post !== []) {
        $isi = http_build_query($post);
        $header[] = 'Content-Type: application/x-www-form-urlencoded';
        $header[] = 'Content-Length: ' . strlen($isi);
    }

    $konteks = stream_context_create([
        'http' => [
            'method'           => $metode,
            'header'           => implode("\r\n", $header),
            'content'          => $isi,
            'follow_location'  => 0,
            'ignore_errors'    => true,
            'timeout'          => 10,
            'protocol_version' => '1.1',
        ],
    ]);

    $badan = file_get_contents($dasar . $path, false, $konteks);
    $headerRespons = $http_response_header ?? [];

    $status = 0;
    if (isset($headerRespons[0]) && preg_match('/\s(\d{3})\s/', $headerRespons[0], $cocok) === 1) {
        $status = (int) $cocok[1];
    }

    $lokasi = '';
    $cookieBaru = $cookie;
    foreach ($headerRespons as $baris) {
        if (stripos($baris, 'Location:') === 0) {
            $lokasi = trim(substr($baris, strlen('Location:')));
        }

        if (stripos($baris, 'Set-Cookie:') === 0
            && preg_match('/PHPSESSID=([^;,\s]+)/', $baris, $cocok) === 1) {
            $cookieBaru = 'PHPSESSID=' . $cocok[1];
        }
    }

    return [
        'status'   => $status,
        'body'     => $badan === false ? '' : $badan,
        'location' => $lokasi,
        'cookie'   => $cookieBaru,
    ];
};

$tokenDari = static function (string $html): string {
    if (preg_match('/name="csrf_token"\s+value="([0-9a-f]+)"/', $html, $cocok) !== 1) {
        throw new RuntimeException('Gagal: token CSRF tidak ditemukan pada halaman.');
    }

    return $cocok[1];
};

/** Masuk dan mengembalikan cookie sesi. */
$masuk = static function (string $username) use ($permintaan, $tokenDari, $sandiUji): string {
    $halaman = $permintaan('GET', '/', null);
    $cekHalaman = $halaman['status'] === 200 && $halaman['cookie'] !== null;

    if (!$cekHalaman) {
        throw new RuntimeException('Gagal: halaman masuk tidak dapat dibuka.');
    }

    $cookie = (string) $halaman['cookie'];
    $token  = $tokenDari($halaman['body']);

    $respons = $permintaan('POST', '/login', $cookie, [
        'csrf_token' => $token,
        'username'   => $username,
        'password'   => $sandiUji,
    ]);

    if ($respons['status'] !== 302 || !str_contains($respons['location'], '/dashboard')) {
        throw new RuntimeException('Gagal: login ' . $username . ' tidak berhasil.');
    }

    return (string) ($respons['cookie'] ?? $cookie);
};

// ---------------------------------------------------------------------
// 1. Petugas: sandi salah ditolak
// ---------------------------------------------------------------------
$cookiePetugas = $masuk($usernamePetugas);
$halamanAkun   = $permintaan('GET', '/akun', $cookiePetugas);
$cookiePetugas = $halamanAkun['cookie'] ?? $cookiePetugas;
$cek($halamanAkun['status'] === 200, 'halaman Akun dapat dibuka petugas');
$tokenPetugas = $tokenDari($halamanAkun['body']);

$sandiSalah = $permintaan('POST', '/akun/ubah', $cookiePetugas, [
    'csrf_token'    => $tokenPetugas,
    'id'            => (string) $petugasId,
    'nama'          => 'Nama Tidak Boleh Tersimpan',
    'username'      => 'uji.akun.salah.' . $akhiran,
    'sandi_saat_ini' => 'sandiYangSalah',
]);
$cek($sandiSalah['status'] === 200 && str_contains($sandiSalah['body'], 'Kata sandi saat ini salah.'), 'sandi salah ditolak dengan pesan');
$cookiePetugas = $sandiSalah['cookie'] ?? $cookiePetugas;

$barisPetugas = Akun::cari($petugasId);
$cek($barisPetugas !== null && (string) $barisPetugas['nama'] === 'Petugas Uji Akun', 'nama tidak berubah saat sandi salah');
$tokenPetugas = $tokenDari($sandiSalah['body']);

// ---------------------------------------------------------------------
// 2. Petugas: perubahan sendiri dengan sandi benar
// ---------------------------------------------------------------------
$usernameBaru = 'uji.akun.baru.' . $akhiran;
$berhasil = $permintaan('POST', '/akun/ubah', $cookiePetugas, [
    'csrf_token'     => $tokenPetugas,
    'id'             => (string) $petugasId,
    'nama'           => 'Petugas Akun Baru',
    'username'       => $usernameBaru,
    'sandi_saat_ini' => $sandiUji,
]);
$cek($berhasil['status'] === 302 && str_contains($berhasil['location'], '/akun'), 'perubahan sendiri berhasil dan kembali ke Akun');
$cookiePetugas = $berhasil['cookie'] ?? $cookiePetugas;

$barisPetugas = Akun::cari($petugasId);
$cek($barisPetugas !== null && (string) $barisPetugas['nama'] === 'Petugas Akun Baru', 'nama baru tersimpan');
$cek($barisPetugas !== null && (string) $barisPetugas['username'] === $usernameBaru, 'username baru tersimpan');

$dashboard = $permintaan('GET', '/dashboard', $cookiePetugas);
$cek(str_contains($dashboard['body'], 'Petugas Akun Baru'), 'tampilan langsung memakai nama baru');

// ---------------------------------------------------------------------
// 3. Petugas tidak dapat mengubah akun lain
// ---------------------------------------------------------------------
$halamanAkun = $permintaan('GET', '/akun', $cookiePetugas);
$cookiePetugas = $halamanAkun['cookie'] ?? $cookiePetugas;
$tokenPetugas = $tokenDari($halamanAkun['body']);

$lintasAkun = $permintaan('POST', '/akun/ubah', $cookiePetugas, [
    'csrf_token' => $tokenPetugas,
    'id'         => (string) $kepalaId,
    'nama'       => 'Dibajak Petugas',
    'username'   => 'uji.akun.bajak.' . $akhiran,
]);
$cek($lintasAkun['status'] === 302 && str_contains($lintasAkun['location'], '/akun'), 'petugas ditolak saat mengubah akun lain');

$barisKepala = Akun::cari($kepalaId);
$cek($barisKepala !== null && (string) $barisKepala['nama'] === 'Kepala Uji Akun', 'akun Kepala tidak berubah oleh petugas');

$halamanTolak = $permintaan('GET', '/akun', $lintasAkun['cookie'] ?? $cookiePetugas);
$cek(str_contains($halamanTolak['body'], 'Hanya Kepala UKS yang dapat mengubah akun lain.'), 'pesan penolakan lintas akun tampil');

// ---------------------------------------------------------------------
// 4. Kepala UKS mengubah akun lain tanpa sandi
// ---------------------------------------------------------------------
$cookieKepala = $masuk($usernameKepala);
$halamanKepala = $permintaan('GET', '/akun?edit=' . $petugasId, $cookieKepala);
$cookieKepala = $halamanKepala['cookie'] ?? $cookieKepala;
$cek($halamanKepala['status'] === 200, 'Kepala membuka form edit akun lain');
$cek(str_contains($halamanKepala['body'], 'Petugas Akun Baru'), 'form edit memuat nama target');
$tokenKepala = $tokenDari($halamanKepala['body']);

$usernameKepalaUbah = 'uji.akun.kepala.' . $akhiran;
$ubahKepala = $permintaan('POST', '/akun/ubah', $cookieKepala, [
    'csrf_token' => $tokenKepala,
    'id'         => (string) $petugasId,
    'nama'       => 'Diubah Kepala UKS',
    'username'   => $usernameKepalaUbah,
]);
$cek($ubahKepala['status'] === 302 && str_contains($ubahKepala['location'], '/akun'), 'Kepala dapat mengubah akun lain');

$barisPetugas = Akun::cari($petugasId);
$cek($barisPetugas !== null && (string) $barisPetugas['nama'] === 'Diubah Kepala UKS', 'nama target berubah oleh Kepala');
$cek($barisPetugas !== null && (string) $barisPetugas['username'] === $usernameKepalaUbah, 'username target berubah oleh Kepala');

echo 'Lulus: smoke test HTTP edit nama & username (akun uji ' . $usernamePetugas . ', ' . $usernameKepala . ").\n";

$matikanServer();
