<?php
declare(strict_types=1);

/**
 * Smoke test HTTP untuk Presensi Kerja UKS.
 *
 * Menjalankan `php -S` sesungguhnya lalu mengirim permintaan masuk, datang,
 * submit laporan, dan pulang. Tiga kasus yang diwajibkan:
 *   1. POST /presensi/pulang tanpa laporan submitted ditolak;
 *   2. POST /presensi/pulang sesudah submit berhasil;
 *   3. pegawai A tidak dapat submit atas nama B walaupun form mengirim
 *      `pengguna_id` milik B.
 *
 * Setiap kali dijalankan skrip ini membuat akun petugas uji baru di
 * `uks_uji_kp`, lalu menonaktifkannya di akhir. Akun kedua dipakai untuk
 * memeriksa tombol void di riwayat dan penutupan kasus langsung dari
 * Dashboard lewat HTTP. Baris presensi/laporan yang dihasilkan sengaja
 * dibiarkan sebagai jejak uji: tidak ada reset dan tidak ada hard delete.
 * Basis data `uks_kp`, `uks`, dan `uks_uji` tidak pernah disentuh oleh skrip ini.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

$pdo    = Database::pdo();
$namaDb = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

if ($namaDb !== 'uks_uji_kp') {
    fwrite(
        STDERR,
        'Dilewati: smoke test HTTP hanya boleh dijalankan pada basis data uks_uji_kp '
        . '(sekarang: ' . $namaDb . ").\n"
    );
    exit(0);
}

$cek = static function (bool $benar, string $kasus): void {
    if (!$benar) {
        throw new RuntimeException('Gagal: ' . $kasus);
    }
};

$sandiUji = getenv('UKS_UJI_PASSWORD') ?: 'uks12345';
$usernameUji = 'uji_http_' . bin2hex(random_bytes(4));
$usernameVoidUji = 'uji_http_' . bin2hex(random_bytes(4));

$pdo->prepare(
    "INSERT INTO pengguna (nama, username, password_hash, role, aktif, harus_ganti_sandi)
     VALUES (?, ?, ?, 'petugas_uks', 1, 0)"
)->execute([
    'Petugas Uji HTTP ' . $usernameUji,
    $usernameUji,
    password_hash($sandiUji, PASSWORD_DEFAULT),
]);
$petugasId = (int) $pdo->lastInsertId();
$cek($petugasId > 0, 'akun petugas uji berhasil dibuat');

$pdo->prepare(
    "INSERT INTO pengguna (nama, username, password_hash, role, aktif, harus_ganti_sandi)
     VALUES (?, ?, ?, 'petugas_uks', 1, 0)"
)->execute([
    'Petugas Uji Void HTTP ' . $usernameVoidUji,
    $usernameVoidUji,
    password_hash($sandiUji, PASSWORD_DEFAULT),
]);
$petugasVoidId = (int) $pdo->lastInsertId();
$cek($petugasVoidId > 0, 'akun petugas uji void berhasil dibuat');

$stmtTarget = $pdo->prepare('SELECT id FROM pengguna WHERE id NOT IN (?, ?) ORDER BY id LIMIT 1');
$stmtTarget->execute([$petugasId, $petugasVoidId]);
$targetId = (int) $stmtTarget->fetchColumn();
$cek($targetId > 0, 'ada pengguna lain sebagai sasaran submit atas nama orang lain');

$tanggalUji = date('Y-m-d');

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

/*
 * Di Windows, proc_terminate() tidak selalu mematikan php -S yang dipicu lewat
 * proc_open: proses anak bisa yatim dan proc_close() lalu menunggu selamanya.
 * Karena itu matikan pohon proses memakai taskkill, dengan shutdown function
 * sebagai pengaman bila skrip berhenti lebih awal.
 */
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

    for ($percobaanMatikan = 0; $percobaanMatikan < 20; $percobaanMatikan++) {
        $statusAkhir = proc_get_status($proses);
        if (!(bool) ($statusAkhir['running'] ?? false)) {
            proc_close($proses);
            break;
        }
        usleep(50000);
    }

    $proses = null;
};

register_shutdown_function(static function () use ($matikanServer, $pdo, $petugasId, $petugasVoidId): void {
    // Nonaktifkan akun uji; jangan pernah menghapus barisnya.
    foreach ([$petugasId, $petugasVoidId] as $idUji) {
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
 * Permintaan HTTP tanpa mengikuti redirect, supaya status 302 dan pesan
 * sesi (cookie) dapat diperiksa satu per satu.
 *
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

// ---------------------------------------------------------------------
// 1. Masuk sebagai petugas A
// ---------------------------------------------------------------------
// Form masuk tersedia di `/`; GET /login sengaja mengalihkan ke `/`.
$halamanMasuk = $permintaan('GET', '/', null);
$cek($halamanMasuk['status'] === 200, 'halaman masuk dapat dibuka');
$cookie = $halamanMasuk['cookie'];
$cek($cookie !== null, 'cookie sesi diterima');
$token = $tokenDari($halamanMasuk['body']);

$masuk = $permintaan('POST', '/login', $cookie, [
    'csrf_token' => $token,
    'username'   => $usernameUji,
    'password'   => $sandiUji,
]);
$cek($masuk['status'] === 302 && str_contains($masuk['location'], '/dashboard'), 'login petugas uji berhasil');
$cookie = $masuk['cookie'] ?? $cookie;

$halamanPresensi = $permintaan('GET', '/presensi', $cookie);
$cek($halamanPresensi['status'] === 200, 'halaman presensi dapat dibuka setelah masuk');
$cookie = $halamanPresensi['cookie'] ?? $cookie;
$token = $tokenDari($halamanPresensi['body']);

$datang = $permintaan('POST', '/presensi/datang', $cookie, ['csrf_token' => $token]);
$cek($datang['status'] === 302 && str_contains($datang['location'], '/presensi'), 'presensi datang tercatat lewat HTTP');
$cookie = $datang['cookie'] ?? $cookie;

// ---------------------------------------------------------------------
// 2. Pulang tanpa laporan submitted ditolak
// ---------------------------------------------------------------------
$pulangDitolak = $permintaan('POST', '/presensi/pulang', $cookie, [
    'csrf_token'         => $token,
    'alasan_pulang_awal' => '',
]);
$cek($pulangDitolak['status'] === 302, 'pulang tanpa laporan mengalihkan dengan pesan galat');
$cookie = $pulangDitolak['cookie'] ?? $cookie;

$halamanSesudahDitolak = $permintaan('GET', '/presensi', $cookie);
$cek(
    str_contains($halamanSesudahDitolak['body'], 'Selesaikan dan submit laporan harian dulu.'),
    'pesan penolakan tampil pada halaman presensi'
);

$dataSebelum = Presensi::data($petugasId, $tanggalUji);
$cek($dataSebelum !== null && $dataSebelum['jam_datang'] !== null, 'datang tersimpan sebelum uji pulang');
$cek($dataSebelum !== null && $dataSebelum['jam_pulang'] === null, 'pulang belum tersimpan saat ditolak');

// ---------------------------------------------------------------------
// 3. Submit A tidak pernah menulis atas nama B
// ---------------------------------------------------------------------
$submit = $permintaan('POST', '/laporan/submit', $cookie, [
    'csrf_token'  => $token,
    'tanggal'     => $tanggalUji,
    'nihil'       => '1',
    'catatan'     => 'Submit lewat smoke test HTTP',
    'pengguna_id' => (string) $targetId,
]);
$cek($submit['status'] === 302 && str_contains($submit['location'], '/laporan'), 'submit laporan berhasil lewat HTTP');
$cookie = $submit['cookie'] ?? $cookie;

$laporanA = LaporanHarian::data($petugasId, $tanggalUji);
$cek($laporanA !== null && (string) $laporanA['status'] === 'submitted', 'laporan A berstatus submitted');
$cek(LaporanHarian::data($targetId, $tanggalUji) === null, 'laporan B tidak dibuat oleh submit A');

// ---------------------------------------------------------------------
// 4. Pulang sesudah submit berhasil
// ---------------------------------------------------------------------
$pulangBerhasil = $permintaan('POST', '/presensi/pulang', $cookie, [
    'csrf_token'         => $token,
    'alasan_pulang_awal' => '',
]);
$cek($pulangBerhasil['status'] === 302 && str_contains($pulangBerhasil['location'], '/presensi'), 'pulang sesudah submit berhasil lewat HTTP');

$dataSesudah = Presensi::data($petugasId, $tanggalUji);
$cek($dataSesudah !== null && $dataSesudah['jam_pulang'] !== null, 'jam pulang tersimpan di basis data');
$cek(Presensi::data($targetId, $tanggalUji) === null, 'presensi B tidak dibuat oleh aksi A');

$statusAkhir = Presensi::statusHari($petugasId, $tanggalUji);
$cek($statusAkhir['laporan_submitted'] && $statusAkhir['aksi'] === 'selesai', 'keadaan akhir presensi A lengkap');

// ---------------------------------------------------------------------
// 5. Void dari riwayat dan tutup kasus dari Dashboard lewat HTTP
// ---------------------------------------------------------------------
$siswaUjiId = (int) $pdo->query("SELECT id FROM siswa WHERE status = 'aktif' ORDER BY id LIMIT 1")->fetchColumn();
$idKategoriUji = (int) $pdo->query('SELECT id FROM kategori_keluhan WHERE aktif = 1 ORDER BY id LIMIT 1')->fetchColumn();
$tindakanUji = $pdo->query('SELECT id, wajib_obat FROM tindakan WHERE aktif = 1 ORDER BY wajib_obat ASC, id ASC LIMIT 1')->fetch();
$cek($siswaUjiId > 0 && $idKategoriUji > 0 && is_array($tindakanUji), 'data pendukung catatan uji void tersedia');

$obatUji = [];
if ((int) $tindakanUji['wajib_obat'] === 1) {
    $idObatUji = (int) $pdo->query('SELECT id FROM obat WHERE aktif = 1 ORDER BY id LIMIT 1')->fetchColumn();
    $cek($idObatUji > 0, 'obat aktif tersedia untuk tindakan wajib obat');
    $obatUji = [$idObatUji];
}

$buatCatatanUji = static function () use ($petugasVoidId, $siswaUjiId, $idKategoriUji, $tindakanUji, $obatUji): int {
    $bersih = Layanan::rapikan([
        'siswa_id'            => $siswaUjiId,
        'tanggal_layanan'     => date('Y-m-d'),
        'keluhan'             => 'Keluhan uji void HTTP',
        'kategori_keluhan_id' => $idKategoriUji,
        'suhu'                => '36.8',
        'status'              => 'di_uks',
        'keterangan'          => '',
        'tindakan'            => [(int) $tindakanUji['id']],
        'obat'                => $obatUji,
        'gejala'              => [],
    ]);

    $galat = Layanan::validasi($bersih);
    if ($galat !== []) {
        throw new RuntimeException('Gagal: catatan uji void tidak lolos validasi: ' . json_encode($galat));
    }

    return Layanan::simpan($bersih, $petugasVoidId);
};

$catatanVoidA = $buatCatatanUji();
$catatanVoidB = $buatCatatanUji();
$catatanVoidC = $buatCatatanUji();

// Masuk sebagai petugas pemilik catatan.
$halamanMasukVoid = $permintaan('GET', '/', null);
$cookieVoid = $halamanMasukVoid['cookie'];
$cek($cookieVoid !== null, 'cookie sesi petugas void diterima');
$tokenVoid = $tokenDari($halamanMasukVoid['body']);

$masukVoid = $permintaan('POST', '/login', $cookieVoid, [
    'csrf_token' => $tokenVoid,
    'username'   => $usernameVoidUji,
    'password'   => $sandiUji,
]);
$cek($masukVoid['status'] === 302 && str_contains($masukVoid['location'], '/dashboard'), 'login petugas void berhasil');
$cookieVoid = $masukVoid['cookie'] ?? $cookieVoid;

$halamanRiwayat = $permintaan('GET', '/siswa/' . $siswaUjiId, $cookieVoid);
$cookieVoid = $halamanRiwayat['cookie'] ?? $cookieVoid;
$cek(str_contains($halamanRiwayat['body'], 'Batalkan catatan'), 'tombol void terlihat di riwayat');
$cek(
    str_contains($halamanRiwayat['body'], '/layanan/' . $catatanVoidA . '/void'),
    'form void mengarah ke catatan yang benar'
);
$tokenVoid = $tokenDari($halamanRiwayat['body']);

$voidHttp = $permintaan('POST', '/layanan/' . $catatanVoidA . '/void', $cookieVoid, [
    'csrf_token'  => $tokenVoid,
    'alasan_void' => 'Salah pilih siswa (uji HTTP)',
]);
$cek(
    $voidHttp['status'] === 302 && str_contains($voidHttp['location'], '/siswa/' . $siswaUjiId),
    'void lewat HTTP berhasil dan kembali ke riwayat'
);
$cookieVoid = $voidHttp['cookie'] ?? $cookieVoid;

$barisVoidA = Layanan::detail($catatanVoidA);
$cek((int) $barisVoidA['void'] === 1, 'catatan A tersimpan sebagai void');
$cek((int) $barisVoidA['void_oleh'] === $petugasVoidId, 'petugas pemilik tercatat sebagai pembatal');
$cek((string) $barisVoidA['alasan_void'] === 'Salah pilih siswa (uji HTTP)', 'alasan void tersimpan');

$voidKosong = $permintaan('POST', '/layanan/' . $catatanVoidB . '/void', $cookieVoid, [
    'csrf_token'  => $tokenVoid,
    'alasan_void' => '',
]);
$cek($voidKosong['status'] === 302, 'void tanpa alasan ditolak dengan redirect');
$cookieVoid = $voidKosong['cookie'] ?? $cookieVoid;

$halamanVoidKosong = $permintaan('GET', '/siswa/' . $siswaUjiId, $cookieVoid);
$cek(
    str_contains($halamanVoidKosong['body'], 'Alasan pembatalan wajib diisi.'),
    'pesan alasan wajib tampil setelah penolakan'
);
$cek((int) Layanan::detail($catatanVoidB)['void'] === 0, 'catatan B tetap sah setelah alasan kosong');

$voidCsrf = $permintaan('POST', '/layanan/' . $catatanVoidC . '/void', $cookieVoid, [
    'csrf_token'  => str_repeat('0', 32),
    'alasan_void' => 'Uji CSRF',
]);
$cek($voidCsrf['status'] === 302, 'void dengan CSRF salah ditolak dengan redirect');
$cookieVoid = $voidCsrf['cookie'] ?? $cookieVoid;

$halamanVoidCsrf = $permintaan('GET', '/siswa/' . $siswaUjiId, $cookieVoid);
$cek(
    str_contains($halamanVoidCsrf['body'], 'Sesi form sudah tidak berlaku.'),
    'pesan CSRF tampil setelah penolakan'
);
$cek((int) Layanan::detail($catatanVoidC)['void'] === 0, 'catatan C tetap sah setelah CSRF salah');

// Tutup langsung dari Dashboard.
$halamanDashboard = $permintaan('GET', '/dashboard', $cookieVoid);
$cookieVoid = $halamanDashboard['cookie'] ?? $cookieVoid;
$cek(str_contains($halamanDashboard['body'], 'Kasus belum ditutup'), 'antrean kasus tampil di Dashboard');
$cek(
    str_contains($halamanDashboard['body'], '/layanan/' . $catatanVoidB . '/selesai'),
    'form tutup kasus tersedia langsung di Dashboard'
);
$cek(
    str_contains($halamanDashboard['body'], 'name="kembali" value="dashboard"'),
    'form tutup kasus membawa penanda kembali ke Dashboard'
);
$tokenDashboard = $tokenDari($halamanDashboard['body']);

$tutupHttp = $permintaan('POST', '/layanan/' . $catatanVoidB . '/selesai', $cookieVoid, [
    'csrf_token'  => $tokenDashboard,
    'hasil_akhir' => 'tuntas',
    'kembali'     => 'dashboard',
]);
$cek($tutupHttp['status'] === 302 && $tutupHttp['location'] === '/', 'tutup dari Dashboard kembali ke Dashboard');

$detailTutup = Layanan::detail($catatanVoidB);
$cek($detailTutup['selesai_pada'] !== null, 'kasus tersimpan sebagai ditutup');
$cek((string) $detailTutup['hasil_akhir'] === 'tuntas', 'hasil akhir pilihan Dashboard tersimpan');
$cek((string) $detailTutup['status'] === 'di_uks', 'menutup dari Dashboard tidak mengubah status tindak lanjut');

echo 'Lulus: smoke test HTTP presensi, laporan harian, void, dan tutup dari Dashboard (akun uji '
    . $usernameUji . ', tanggal ' . $tanggalUji . "). \n";

// Matikan server sebelum skrip selesai; shutdown function hanya pengaman.
$matikanServer();
