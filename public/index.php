<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Front controller
|--------------------------------------------------------------------------
| Semua permintaan masuk lewat sini.
*/

require __DIR__ . '/../src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim($path, '/');

// ---------------------------------------------------------------------
// POST: Masuk
// ---------------------------------------------------------------------
if ($path === '/login' && $method === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        render('auth/login', [
            'title'        => 'Masuk | ' . config('app_name'),
            'errors'       => ['password' => 'Sesi form sudah tidak berlaku. Silakan coba lagi.'],
            'old_username' => (string) ($_POST['username'] ?? ''),
        ]);
        exit;
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $errors = [];
    if ($username === '') {
        $errors['username'] = 'Nama pengguna wajib diisi.';
    }
    if ($password === '') {
        $errors['password'] = 'Kata sandi wajib diisi.';
    }

    if ($errors === [] && Auth::attempt($username, $password)) {
        $status = Auth::status();

        if (($status['harus_ganti_sandi'] ?? false) === true) {
            redirect('/akun?wajib=1');
        }

        redirect('/dashboard');
    }

    if ($errors === []) {
        // Pesan sengaja umum: jangan membocorkan nama pengguna mana yang ada.
        $errors['password'] = 'Nama pengguna atau kata sandi salah.';

        /*
         | Mitigasi tebak sandi. Aplikasi ini hanya dipakai lewat jaringan
         | lokal, jadi penundaan singkat + catatan di log sudah memadai.
         | Bila kelak diakses dari luar, ganti dengan pembatas berbasis
         | tabel (lihat catatan audit).
         */
        error_log('SI UKS: login gagal untuk pengguna "' . $username . '" dari ' . ($_SERVER['REMOTE_ADDR'] ?? '-'));
        usleep(400000);
    }

    render('auth/login', [
        'title'        => 'Masuk | ' . config('app_name'),
        'errors'       => $errors,
        'old_username' => $username,
    ]);
    exit;
}

// ---------------------------------------------------------------------
// POST: Keluar
// ---------------------------------------------------------------------
if ($path === '/logout') {
    if ($method !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
        redirect('/');
    }

    Auth::logout();
    flash('Anda telah keluar dari sistem.');
    redirect('/');
}

// ---------------------------------------------------------------------
// Penjaga sesi
//
// Sesi hanya menyimpan identitas; keadaan akun dibaca dari basis data.
// Akun yang dinonaktifkan langsung dikeluarkan. Akun yang wajib mengganti
// sandi hanya boleh membuka halaman Akun, form ganti sandi, dan keluar,
// supaya kata sandi bawaan tidak bisa dipakai untuk modul lain.
// ---------------------------------------------------------------------
if (Auth::check()) {
    $statusSesi = Auth::status();

    if ($statusSesi === null || $statusSesi['aktif'] !== true) {
        Auth::logout();
        flash('Akun Anda sudah tidak aktif. Silakan hubungi Kepala UKS.');
        redirect('/');
    }

    // Ikuti perubahan nama/username yang dilakukan pemilik akun atau
    // Kepala UKS, supaya topbar dan sidebar tidak menampilkan data lama.
    Auth::segarkanIdentitas($statusSesi['nama'], $statusSesi['username']);

    if ($statusSesi['harus_ganti_sandi'] === true) {
        $izinWajibGanti = ['/akun', '/akun/sandi', '/akun/ubah', '/logout'];

        if (!in_array($path, $izinWajibGanti, true)) {
            redirect('/akun?wajib=1');
        }
    }
}

// ---------------------------------------------------------------------
// Master obat, tindakan, dan kategori keluhan
//
// Pengelolaan adalah wewenang Kepala UKS. Petugas UKS tetap boleh membuka
// daftarnya (hanya baca) karena entri yang sama dipakai saat mencatat
// layanan; penambahan cepat tetap lewat form Catat Layanan.
// ---------------------------------------------------------------------
if (in_array($path, ['/master', '/master/tambah', '/master/ubah', '/master/status'], true)) {
    if (!Auth::check()) {
        flash('Silakan masuk terlebih dahulu.');
        redirect('/');
    }

    $kepala = Auth::isKepala();

    // Jenis datang dari form (POST) atau tautan (GET); nilai asing jatuh ke
    // obat supaya halaman tidak pernah menebak tabel dari masukan pengguna.
    $jenisMasuk = (string) ($_POST['jenis'] ?? $_GET['jenis'] ?? 'obat');
    $jenis      = Master::jenisValid($jenisMasuk) ? $jenisMasuk : 'obat';

    $tautanMaster = '/master?jenis=' . urlencode($jenis);

    /** Menampilkan halaman master, dipakai GET dan saat validasi gagal. */
    $tampilkanMaster = static function (array $galat = [], ?array $nilai = null, ?int $ubahId = null) use ($jenis, $kepala): void {
        $ubah = $ubahId !== null ? Master::cari($jenis, $ubahId) : null;

        if ($ubahId !== null && $ubah === null) {
            $galat['umum'] = 'Data yang ingin diubah tidak ditemukan.';
        }

        if ($nilai === null) {
            $nilai = $ubah === null
                ? [
                    'nama'            => '',
                    'dosis'           => '',
                    'kelompok'        => 'Lain',
                    'waspada_menular' => false,
                    'wajib_obat'      => false,
                ]
                : [
                    'nama'            => (string) $ubah['nama'],
                    'dosis'           => (string) ($ubah['dosis'] ?? ''),
                    'kelompok'        => (string) ($ubah['kelompok'] ?? 'Lain'),
                    'waspada_menular' => (int) ($ubah['waspada_menular'] ?? 0) === 1,
                    'wajib_obat'      => (int) ($ubah['wajib_obat'] ?? 0) === 1,
                ];
        }

        render_app('master/index', [
            'title'     => 'Master ' . Master::label($jenis) . ' | ' . config('app_name'),
            'user'      => Auth::user(),
            'active'    => 'master',
            'jenis'     => $jenis,
            'daftar'    => Master::daftar($jenis),
            'ringkasan' => Master::ringkasan($jenis),
            'kepala'    => $kepala,
            'galat'     => $galat,
            'nilai'     => $nilai,
            'ubah'      => $ubah,
        ]);
    };

    // --- Daftar master (semua pengguna yang sudah masuk) ---
    if ($path === '/master' && $method === 'GET') {
        $ubahId = isset($_GET['ubah']) ? (int) $_GET['ubah'] : null;
        $tampilkanMaster([], null, $ubahId);
        exit;
    }

    if ($method === 'POST') {
        // Dijaga di server, bukan hanya dengan menyembunyikan form.
        if (!$kepala) {
            flash('Hanya Kepala UKS yang dapat mengelola master.');
            redirect($tautanMaster);
        }

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect($tautanMaster);
        }

        /** Menaruh pesan validasi pada field yang paling tepat. */
        $galatDari = static function (string $pesan): array {
            if (str_starts_with($pesan, 'Dosis')) {
                return ['dosis' => $pesan];
            }

            if (str_starts_with($pesan, 'Nama')) {
                return ['nama' => $pesan];
            }

            if (str_starts_with($pesan, 'Kelompok')) {
                return ['kelompok' => $pesan];
            }

            return ['umum' => $pesan];
        };

        // --- Tambah ---
        if ($path === '/master/tambah') {
            $nilai = [
                'nama'            => (string) ($_POST['nama'] ?? ''),
                'dosis'           => (string) ($_POST['dosis'] ?? ''),
                'kelompok'        => (string) ($_POST['kelompok'] ?? 'Lain'),
                'waspada_menular' => (string) ($_POST['waspada_menular'] ?? '') === '1',
                'wajib_obat'      => (string) ($_POST['wajib_obat'] ?? '') === '1',
            ];

            try {
                Master::tambah(
                    $jenis,
                    $nilai['nama'],
                    $nilai['dosis'],
                    $nilai['kelompok'],
                    $nilai['waspada_menular'],
                    $nilai['wajib_obat']
                );
                flash(Master::label($jenis) . ' "' . trim($nilai['nama']) . '" ditambahkan.');
                redirect($tautanMaster);
            } catch (InvalidArgumentException $e) {
                $tampilkanMaster($galatDari($e->getMessage()), $nilai);
                exit;
            }
        }

        // --- Ubah nama/dosis ---
        if ($path === '/master/ubah') {
            $id    = (int) ($_POST['id'] ?? 0);
            $nilai = [
                'nama'            => (string) ($_POST['nama'] ?? ''),
                'dosis'           => (string) ($_POST['dosis'] ?? ''),
                'kelompok'        => (string) ($_POST['kelompok'] ?? 'Lain'),
                'waspada_menular' => (string) ($_POST['waspada_menular'] ?? '') === '1',
                'wajib_obat'      => (string) ($_POST['wajib_obat'] ?? '') === '1',
            ];

            try {
                Master::ubah(
                    $jenis,
                    $id,
                    $nilai['nama'],
                    $nilai['dosis'],
                    $nilai['kelompok'],
                    $nilai['waspada_menular'],
                    $nilai['wajib_obat']
                );
                flash(Master::label($jenis) . ' "' . trim($nilai['nama']) . '" diperbarui.');
                redirect($tautanMaster);
            } catch (InvalidArgumentException $e) {
                $tampilkanMaster($galatDari($e->getMessage()), $nilai, $id > 0 ? $id : null);
                exit;
            }
        }

        // --- Aktif/nonaktif ---
        if ($path === '/master/status') {
            $id    = (int) ($_POST['id'] ?? 0);
            $aktif = (string) ($_POST['aktif'] ?? '') === '1';

            try {
                $baris = Master::cari($jenis, $id);
                Master::setAktif($jenis, $id, $aktif);

                $nama = $baris !== null ? (string) $baris['nama'] : 'Data';
                flash(Master::label($jenis) . ' "' . $nama . '" ' . ($aktif ? 'diaktifkan kembali.' : 'dinonaktifkan.'));
            } catch (InvalidArgumentException $e) {
                flash($e->getMessage());
            }

            redirect($tautanMaster);
        }
    }
}

// ---------------------------------------------------------------------
// Akun & kata sandi
//
// Petugas UKS hanya mengurus sandi dan identitasnya sendiri. Kepala UKS
// juga dapat membuat akun, mengubah identitas akun lain, mereset sandi,
// serta mengaktifkan/menonaktifkan akun. Akun tidak pernah dihapus.
// ---------------------------------------------------------------------
if (in_array($path, ['/akun', '/akun/sandi', '/akun/ubah', '/akun/tambah', '/akun/reset', '/akun/status'], true)) {
    if (!Auth::check()) {
        flash('Silakan masuk terlebih dahulu.');
        redirect('/');
    }

    $kepala = Auth::isKepala();

    /** Menaruh pesan galat pada field form akun. */
    $petakanGalatAkun = static function (string $pesan): string {
        if (str_starts_with($pesan, 'Nama pengguna')) {
            return 'username';
        }

        if (str_starts_with($pesan, 'Peran')) {
            return 'role';
        }

        if (str_starts_with($pesan, 'Nama')) {
            return 'nama';
        }

        if (str_starts_with($pesan, 'Ulangi')) {
            return 'sandi_ulangi';
        }

        if (str_starts_with($pesan, 'Kata sandi')) {
            return 'sandi';
        }

        return 'umum';
    };

    /** Menaruh pesan galat pada field form ganti sandi sendiri. */
    $petakanGalatSandi = static function (string $pesan): string {
        if (str_starts_with($pesan, 'Kata sandi saat ini')) {
            return 'sandi_lama';
        }

        if (str_starts_with($pesan, 'Ulangi')) {
            return 'sandi_ulangi';
        }

        if (str_starts_with($pesan, 'Kata sandi baru')) {
            return 'sandi_baru';
        }

        return 'umum';
    };

    /** Menaruh pesan galat pada field form ubah nama & nama pengguna. */
    $petakanGalatIdentitas = static function (string $pesan): string {
        if (str_starts_with($pesan, 'Nama pengguna')) {
            return 'username';
        }

        if (str_starts_with($pesan, 'Kata sandi saat ini')) {
            return 'sandi_saat_ini';
        }

        if (str_starts_with($pesan, 'Nama')) {
            return 'nama';
        }

        return 'umum';
    };

    /** Menampilkan halaman akun, dipakai GET dan saat validasi gagal. */
    $tampilkanAkun = static function (
        array $galatSandi = [],
        array $galatTambah = [],
        ?array $nilaiTambah = null,
        ?int $resetId = null,
        array $galatReset = [],
        ?int $editId = null,
        array $galatIdentitas = [],
        ?array $nilaiIdentitas = null
    ) use ($kepala): void {
        $status = Auth::status();
        $reset  = ($kepala && $resetId !== null) ? Akun::cari($resetId) : null;

        if ($nilaiTambah === null) {
            $nilaiTambah = ['nama' => '', 'username' => '', 'role' => 'petugas_uks'];
        }

        $sendiri = Auth::user() ?? ['id' => 0, 'nama' => '', 'username' => ''];

        // Tanpa ?edit=, form identitas mengarah ke akun sendiri. Kepala UKS
        // dapat membuka akun lain lewat ?edit=ID.
        $identitas = ($kepala && $editId !== null) ? Akun::cari($editId) : null;

        if ($identitas === null) {
            $identitas = [
                'id'       => (int) ($sendiri['id'] ?? 0),
                'nama'     => (string) ($sendiri['nama'] ?? ''),
                'username' => (string) ($sendiri['username'] ?? ''),
            ];
        }

        if ($nilaiIdentitas !== null) {
            $identitas['nama']     = (string) ($nilaiIdentitas['nama'] ?? $identitas['nama']);
            $identitas['username'] = (string) ($nilaiIdentitas['username'] ?? $identitas['username']);
        }

        $identitasSendiri = (int) $identitas['id'] === (int) ($sendiri['id'] ?? 0);

        render_app('akun/index', [
            'title'       => ($kepala ? 'Kelola Akun' : 'Akun Saya') . ' | ' . config('app_name'),
            'user'        => Auth::user(),
            'active'      => 'akun',
            'kepala'      => $kepala,
            'wajib_ganti' => (bool) ($status['harus_ganti_sandi'] ?? false),
            'daftar'      => $kepala ? Akun::daftar() : [],
            'ringkasan'   => $kepala ? Akun::ringkasan() : null,
            'galat_sandi' => $galatSandi,
            'galat_tambah' => $galatTambah,
            'nilai_tambah' => $nilaiTambah,
            'reset'       => $reset,
            'galat_reset' => $galatReset,
            'identitas'   => $identitas,
            'identitas_sendiri' => $identitasSendiri,
            'galat_identitas'   => $galatIdentitas,
        ]);
        exit;
    };

    // --- Halaman akun ---
    if ($path === '/akun' && $method === 'GET') {
        $resetId = isset($_GET['reset']) ? (int) $_GET['reset'] : null;
        $resetId = ($resetId !== null && $resetId > 0) ? $resetId : null;

        if ($resetId !== null && ($kepala === false || Akun::cari($resetId) === null)) {
            flash('Akun yang ingin direset tidak ditemukan.');
            redirect('/akun');
        }

        $editId = isset($_GET['edit']) ? (int) $_GET['edit'] : null;
        $editId = ($editId !== null && $editId > 0) ? $editId : null;

        if ($editId !== null && ($kepala === false || Akun::cari($editId) === null)) {
            flash('Akun yang ingin diubah tidak ditemukan.');
            redirect('/akun');
        }

        $tampilkanAkun([], [], null, $resetId, [], $editId);
    }

    if ($method === 'POST') {
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect('/akun');
        }

        // --- Ganti sandi sendiri (semua peran) ---
        if ($path === '/akun/sandi') {
            $id   = (int) (Auth::user()['id'] ?? 0);
            $lama = (string) ($_POST['sandi_lama'] ?? '');
            $baru = (string) ($_POST['sandi_baru'] ?? '');
            $ulang = (string) ($_POST['sandi_ulangi'] ?? '');

            try {
                Akun::ubahSandiSendiri($id, $lama, $baru, $ulang);
                flash('Kata sandi berhasil diganti.');
                redirect('/akun');
            } catch (InvalidArgumentException $e) {
                $pesan = $e->getMessage();
                $tampilkanAkun([$petakanGalatSandi($pesan) => $pesan]);
            }
        }

        // Perubahan data akun hanya untuk Kepala UKS, dijaga di server.
        if (in_array($path, ['/akun/tambah', '/akun/reset', '/akun/status'], true) && !$kepala) {
            flash('Hanya Kepala UKS yang dapat mengelola akun.');
            redirect('/akun');
        }

        // --- Ubah nama & nama pengguna ---
        if ($path === '/akun/ubah') {
            $id        = (int) ($_POST['id'] ?? 0);
            $nama      = (string) ($_POST['nama'] ?? '');
            $username  = (string) ($_POST['username'] ?? '');
            $sendiriId = (int) (Auth::user()['id'] ?? 0);
            $target    = Akun::cari($id);

            if ($target === null) {
                flash('Akun yang ingin diubah tidak ditemukan.');
                redirect('/akun');
            }

            // Akun sendiri boleh diubah semua peran (dengan sandi saat ini);
            // akun lain hanya oleh Kepala UKS.
            if ($id !== $sendiriId && !$kepala) {
                flash('Hanya Kepala UKS yang dapat mengubah akun lain.');
                redirect('/akun');
            }

            $nilai = ['id' => $id, 'nama' => $nama, 'username' => $username];

            try {
                if ($id === $sendiriId) {
                    Akun::ubahIdentitasSendiri(
                        $id,
                        $nama,
                        $username,
                        (string) ($_POST['sandi_saat_ini'] ?? '')
                    );
                } else {
                    Akun::ubahIdentitas($id, $nama, $username);
                }

                $baru = Akun::cari($id);

                if ($id === $sendiriId && $baru !== null) {
                    Auth::segarkanIdentitas((string) $baru['nama'], (string) $baru['username']);
                }

                $namaAkun = $baru !== null ? (string) $baru['username'] : trim($username);
                flash('Nama dan nama pengguna akun "' . $namaAkun . '" diperbarui.');
                redirect('/akun');
            } catch (InvalidArgumentException $e) {
                $pesan = $e->getMessage();

                $tampilkanAkun(
                    [],
                    [],
                    null,
                    null,
                    [],
                    $id === $sendiriId ? null : $id,
                    [$petakanGalatIdentitas($pesan) => $pesan],
                    $nilai
                );
            }
        }

        // --- Tambah akun ---
        if ($path === '/akun/tambah') {
            $nilai = [
                'nama'     => (string) ($_POST['nama'] ?? ''),
                'username' => (string) ($_POST['username'] ?? ''),
                'role'     => (string) ($_POST['role'] ?? 'petugas_uks'),
            ];

            try {
                Akun::tambah(
                    $nilai['nama'],
                    $nilai['username'],
                    $nilai['role'],
                    (string) ($_POST['sandi'] ?? ''),
                    (string) ($_POST['sandi_ulangi'] ?? '')
                );

                flash('Akun "' . trim($nilai['username']) . '" dibuat. Pemiliknya wajib mengganti kata sandi saat pertama masuk.');
                redirect('/akun');
            } catch (InvalidArgumentException $e) {
                $pesan = $e->getMessage();
                $tampilkanAkun([], [$petakanGalatAkun($pesan) => $pesan], $nilai);
            }
        }

        // --- Reset sandi akun lain ---
        if ($path === '/akun/reset') {
            $id     = (int) ($_POST['id'] ?? 0);
            $target = Akun::cari($id);

            try {
                Akun::resetSandi($id, (string) ($_POST['sandi'] ?? ''), (string) ($_POST['sandi_ulangi'] ?? ''));

                $namaAkun = $target !== null ? (string) $target['username'] : 'akun';
                flash('Kata sandi akun "' . $namaAkun . '" direset. Pemiliknya wajib mengganti saat masuk.');
                redirect('/akun');
            } catch (InvalidArgumentException $e) {
                $pesan = $e->getMessage();

                if ($id <= 0 || $target === null) {
                    flash($pesan);
                    redirect('/akun');
                }

                $field = $petakanGalatAkun($pesan);
                $tampilkanAkun([], [], null, $id, [$field => $pesan]);
            }
        }

        // --- Aktifkan / nonaktifkan akun ---
        if ($path === '/akun/status') {
            $id    = (int) ($_POST['id'] ?? 0);
            $aktif = (string) ($_POST['aktif'] ?? '') === '1';

            try {
                $target = Akun::cari($id);
                Akun::setAktif($id, $aktif, (int) (Auth::user()['id'] ?? 0));

                $namaAkun = $target !== null ? (string) $target['username'] : 'Akun';
                flash('Akun "' . $namaAkun . '" ' . ($aktif ? 'diaktifkan kembali.' : 'dinonaktifkan.'));
            } catch (InvalidArgumentException $e) {
                flash($e->getMessage());
            }

            redirect('/akun');
        }
    }
}

// ---------------------------------------------------------------------
// Verifikasi: siswa yang belum terverifikasi.
//
// Tidak ada layar tersendiri. Daftarnya memakai halaman Siswa dengan
// saringan `verifikasi=belum`, supaya tidak ada dua daftar yang harus
// dijaga tetap sama. Rute ini hanya menjembatani menu sidebar.
// ---------------------------------------------------------------------
if ($path === '/verifikasi') {
    if (!Auth::check()) {
        flash('Silakan masuk terlebih dahulu.');
        redirect('/');
    }

    redirect('/siswa?verifikasi=belum');
}

// ---------------------------------------------------------------------
// Siswa
// ---------------------------------------------------------------------
if (str_starts_with($path, '/siswa')) {
    if (!Auth::check()) {
        flash('Silakan masuk terlebih dahulu.');
        redirect('/');
    }

    $kepala = Auth::isKepala();

    /** Menampilkan halaman detail siswa (dipakai beberapa kali). */
    $tampilkanSiswa = static function (int $id, array $galatSiswa = []): void {
        $siswa = Siswa::detail($id);

        if ($siswa === null) {
            http_response_code(404);
            render_app('errors/tidak-ditemukan', [
                'title'   => 'Siswa tidak ditemukan | ' . config('app_name'),
                'user'    => Auth::user(),
                'active'  => 'siswa',
                'judul'   => 'Siswa tidak ditemukan',
                'catatan' => 'Data siswa yang Anda cari tidak ada atau sudah dipindahkan.',
            ]);
            return;
        }

        $riwayat    = Siswa::riwayat($id);
        $penggunaId = (int) (Auth::user()['id'] ?? 0);

        // Flag tampilan memakai helper yang sama dengan pembatalan di server,
        // supaya tombol tidak muncul pada catatan yang akan ditolak.
        foreach ($riwayat as &$barisRiwayat) {
            $barisRiwayat['boleh_void'] = Layanan::bolehVoidOleh((int) $barisRiwayat['id'], $penggunaId);
        }
        unset($barisRiwayat);

        render_app('siswa/detail', [
            'title'         => (string) $siswa['nama'] . ' | ' . config('app_name'),
            'user'          => Auth::user(),
            'active'        => 'siswa',
            'siswa'         => $siswa,
            'riwayat'       => $riwayat,
            'galat'         => $galatSiswa,
            'boleh_koreksi' => Auth::isKepala(),
            'pengguna_id'   => $penggunaId,
            'kepala'        => Auth::isKepala(),
        ]);
    };

    // --- Daftar & pencarian siswa ---
    if ($path === '/siswa') {
        $verifikasi     = (string) ($_GET['verifikasi'] ?? '');
        $modeVerifikasi = in_array($verifikasi, ['belum', 'sudah'], true);

        /*
         | Bawaan saringan Status adalah "aktif" (FR-04), KECUALI di mode
         | Verifikasi. Di sana bawaannya "semua status": angka antrean di
         | halaman harus sama dengan isi tabelnya, dan siswa nonaktif yang
         | belum pernah dicocokkan tetap perlu diverifikasi.
         */
        $statusBawaan = $modeVerifikasi ? '' : 'aktif';

        $filter = [
            'q'          => (string) ($_GET['q'] ?? ''),
            'kelas'      => (string) ($_GET['kelas'] ?? ''),
            // Tanpa parameter `status`, bawaannya seperti di atas.
            'status'     => array_key_exists('status', $_GET) ? (string) $_GET['status'] : $statusBawaan,
            'verifikasi' => $verifikasi,
        ];

        $halaman = max(1, (int) ($_GET['halaman'] ?? 1));

        render_app('siswa/index', [
            'title'     => ($modeVerifikasi ? 'Verifikasi Siswa' : 'Daftar Siswa') . ' | ' . config('app_name'),
            'user'      => Auth::user(),
            // Kedua scope Verifikasi datang dari menu Verifikasi, jadi menu
            // itulah yang disorot - bukan "Daftar Siswa".
            'active'    => $modeVerifikasi ? 'verifikasi' : 'siswa',
            'hasil'     => Siswa::daftar($filter, $halaman),
            'filter'    => $filter,
            'ringkasan' => Siswa::ringkasan(),
            'kelas'     => Siswa::kelasTersedia(),
            // Hanya Kepala UKS yang boleh merekonsiliasi (FR-14). Dikirim ke
            // tampilan supaya tombol aksinya jujur, bukan janji kosong.
            'boleh_koreksi' => $kepala,
            // Hanya Kepala UKS yang boleh merekonsiliasi (FR-14). Dikirim ke
            // tampilan supaya tombol aksinya jujur, bukan janji kosong.
            'boleh_koreksi' => $kepala,
        ]);
        exit;
    }

    /**
     * Menampilkan form tambah siswa.
     *
     * Bila siswa ditambahkan dari alur Catat Layanan (ada penanda `lanjut`),
     * yang ditampilkan adalah halaman pilih siswa yang ringkas, supaya
     * pengguna tidak terlempar keluar dari alur pencatatan.
     */
    $tampilkanBaruSiswa = static function (array $galat, array $nilai, array $duplikat) use ($kepala): void {
        if (($_POST['lanjut'] ?? '') === 'layanan') {
            $filter = ['q' => '', 'kelas' => '', 'status' => 'aktif', 'verifikasi' => ''];

            render_app('layanan/pilih', [
                'title'         => 'Catat Layanan | ' . config('app_name'),
                'user'          => Auth::user(),
                'active'        => 'layanan',
                'hasil'         => Siswa::daftar($filter, 1),
                'filter'        => $filter,
                'kelas'         => Siswa::kelasTersedia(),
                'galat'         => $galat,
                'nilai'         => $nilai,
                'duplikat'      => $duplikat,
                'boleh_lengkap' => $kepala,
            ]);

            return;
        }

        render_app('siswa/baru', [
            'title'         => 'Tambah Siswa | ' . config('app_name'),
            'user'          => Auth::user(),
            'active'        => 'siswa',
            'galat'         => $galat,
            'nilai'         => $nilai,
            'duplikat'      => $duplikat,
            'kelas'         => Siswa::kelasTersedia(),
            'boleh_lengkap' => $kepala,
        ]);
    };

    // --- Form tambah siswa ---
    if ($path === '/siswa/baru' && $method === 'GET') {
        $tampilkanBaruSiswa([], ['nama' => '', 'kelas' => '', 'nisn' => ''], []);
        exit;
    }

    // --- Simpan siswa baru ---
    if ($path === '/siswa/baru' && $method === 'POST') {
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect('/siswa/baru');
        }

        $bersih = Siswa::rapikan($_POST);

        // Entri cepat oleh petugas hanya nama + kelas. NISN diisi saat
        // rekonsiliasi oleh Kepala UKS, jadi di sini diabaikan bila bukan
        // Kepala UKS - supaya server sejalan dengan tampilan.
        if (!$kepala) {
            $bersih['nisn'] = null;
        }

        $galat  = Siswa::validasi($bersih);

        // Peringatan nama sama, bukan penggabungan otomatis (BR-06).
        $duplikat = $bersih['nama'] !== '' ? Siswa::kandidatDuplikat($bersih['nama']) : [];

        // Kalau ada nama yang sama, jangan langsung simpan: tampilkan
        // peringatan lebih dulu dan minta pengguna memastikan. Tanpa langkah
        // ini, peringatan tidak pernah terbaca karena penyimpanan berhasil
        // dan halaman langsung berpindah.
        $dikonfirmasi = ($_POST['konfirmasi_duplikat'] ?? '') === '1';

        if ($galat === [] && $duplikat !== [] && !$dikonfirmasi) {
            $tampilkanBaruSiswa([], $bersih, $duplikat);
            exit;
        }

        if ($galat === []) {
            $idBaru = Siswa::tambah([
                'nama'           => $bersih['nama'],
                'kelas'          => $bersih['kelas'],
                'nisn'           => $bersih['nisn'],
                'status'         => 'aktif',
                // Yang diisi Kepala UKS langsung dianggap sah; entri cepat
                // oleh petugas ditandai belum terverifikasi.
                'terverifikasi'  => $kepala,
            ]);

            flash('Siswa "' . $bersih['nama'] . '" ditambahkan.');

            // Siswa yang baru ditambahkan di daftar resmi Kepala UKS langsung
            // sah; dari alur Catat Layanan kita lanjutkan ke pencatatannya.
            if (($_POST['lanjut'] ?? '') === 'layanan') {
                redirect('/layanan/baru?siswa=' . $idBaru);
            }

            redirect('/siswa/' . $idBaru);
        }

        $tampilkanBaruSiswa($galat, $bersih, $duplikat);
        exit;
    }

    // --- Rekonsiliasi: tandai terverifikasi (Kepala UKS) ---
    if (preg_match('#^/siswa/(\d+)/verifikasi$#', $path, $cocok) === 1 && $method === 'POST') {
        $idSiswa = (int) $cocok[1];

        if (!$kepala) {
            flash('Hanya Kepala UKS yang dapat memverifikasi data siswa.');
            redirect('/siswa/' . $idSiswa);
        }

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect('/siswa/' . $idSiswa);
        }

        $nisnMasuk = trim((string) ($_POST['nisn'] ?? ''));
        $nisn      = $nisnMasuk === '' ? null : $nisnMasuk;
        $galatNisn = Siswa::galatNisn($nisn, $idSiswa);

        if ($galatNisn !== null) {
            $tampilkanSiswa($idSiswa, ['nisn' => $galatNisn]);
            exit;
        }

        Siswa::verifikasi($idSiswa, $nisn);
        flash('Data siswa ditandai terverifikasi.');
        redirect('/siswa/' . $idSiswa);
    }

    // --- Perbaiki data siswa (Kepala UKS) ---
    if (preg_match('#^/siswa/(\d+)/ubah$#', $path, $cocok) === 1 && $method === 'POST') {
        $idSiswa = (int) $cocok[1];

        if (!$kepala) {
            flash('Hanya Kepala UKS yang dapat mengubah data siswa.');
            redirect('/siswa/' . $idSiswa);
        }

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect('/siswa/' . $idSiswa);
        }

        $bersih = Siswa::rapikan($_POST);
        $status = (string) ($_POST['status'] ?? 'aktif');

        // NISN tidak diubah dari form ini (BR-05). Field-nya sengaja tidak ada
        // di form; nilai dari POST diabaikan sepenuhnya, bukan sekadar tidak
        // dipakai, supaya tidak bisa dititipkan lewat permintaan buatan.
        $bersih['nisn'] = null;

        $galat  = Siswa::validasi($bersih, $idSiswa);

        if (!in_array($status, Siswa::STATUS, true)) {
            $galat['status'] = 'Status siswa tidak dikenal.';
        }

        if ($galat === []) {
            Siswa::perbarui($idSiswa, [
                'nama'   => $bersih['nama'],
                'kelas'  => $bersih['kelas'],
                'status' => $status,
            ]);

            flash('Data siswa diperbarui.');
            redirect('/siswa/' . $idSiswa);
        }

        $tampilkanSiswa($idSiswa, $galat);
        exit;
    }

    // --- Detail siswa + riwayat ---
    if (preg_match('#^/siswa/(\d+)$#', $path, $cocok) === 1 && $method === 'GET') {
        $tampilkanSiswa((int) $cocok[1]);
        exit;
    }
}

// ---------------------------------------------------------------------
// Layanan (catat kunjungan)
//
// Dua langkah: pilih siswa lebih dulu, baru isi catatannya. Siswa sengaja
// ditampilkan besar-besar di form supaya salah tempel catatan bisa dicegah
// sebelum terjadi.
// ---------------------------------------------------------------------
if (str_starts_with($path, '/layanan')) {
    if (!Auth::check()) {
        flash('Silakan masuk terlebih dahulu.');
        redirect('/');
    }

    $pengguna = Auth::user();
    $kepala   = Auth::isKepala();

    $bolehUbahCatatan = static function (array $layanan) use ($pengguna, $kepala): bool {
        return Layanan::bolehUbah($layanan, (int) $pengguna['id'], $kepala);
    };

    /** Nilai form untuk catatan baru, tanggal bawaannya hari ini. */
    $nilaiKosong = static fn (): array => [
        'tanggal_layanan'     => date('Y-m-d'),
        'keluhan'             => '',
        'kategori_keluhan_id' => null,
        'suhu'                => '',
        'status'              => '',
        'keterangan'          => '',
        'tindakan'            => [],
        'obat'                => [],
        'gejala'              => [],
    ];

    /** Mengembalikan isian pengguna ke bentuk nilai form (setelah galat). */
    $nilaiDariBersih = static function (array $bersih): array {
        $obat = [];

        foreach ($bersih['obat'] as $id => $dosis) {
            $obat[] = ['id' => (int) $id, 'dosis' => (string) ($dosis ?? '')];
        }

        return [
            'tanggal_layanan'     => (string) ($bersih['tanggal_layanan'] ?? date('Y-m-d')),
            'keluhan'             => (string) $bersih['keluhan'],
            'kategori_keluhan_id' => $bersih['kategori_keluhan_id'],
            'suhu'                => (string) $bersih['suhu_input'],
            'status'              => (string) $bersih['status'],
            'keterangan'          => (string) $bersih['keterangan'],
            'tindakan'            => $bersih['tindakan'],
            'obat'                => $obat,
            'gejala'              => $bersih['gejala'],
        ];
    };

    /** Nilai form dari catatan yang tersimpan. */
    $nilaiDariDb = static function (array $l, array $obat, array $tindakan, array $gejala): array {
        return [
            'tanggal_layanan'     => (string) $l['tanggal_layanan'],
            'keluhan'             => (string) ($l['keluhan'] ?? ''),
            'kategori_keluhan_id' => $l['kategori_keluhan_id'] !== null ? (int) $l['kategori_keluhan_id'] : null,
            'suhu'                => $l['suhu'] === null ? '' : str_replace(',', '.', format_suhu($l['suhu'], '')),
            'status'              => (string) $l['status'],
            'keterangan'          => (string) ($l['keterangan_tindak_lanjut'] ?? ''),
            'tindakan'            => array_map(static fn (array $t): int => (int) $t['tindakan_id'], $tindakan),
            'obat'                => array_map(
                static fn (array $o): array => ['id' => (int) $o['obat_id'], 'dosis' => (string) ($o['dosis'] ?? '')],
                $obat
            ),
            'gejala'              => array_map(static fn (array $g): int => (int) $g['gejala_id'], $gejala),
        ];
    };

    /** Menampilkan form catat/perbaiki layanan. */
    $tampilkanForm = static function (
        array $siswa,
        array $nilai,
        array $galat,
        string $aksi,
        string $mode,
        int $layananId = 0
    ): void {
        render_app('layanan/form', [
            'title'          => ($mode === 'ubah' ? 'Perbaiki layanan' : 'Catat layanan') . ' | ' . config('app_name'),
            'user'           => Auth::user(),
            'active'         => 'layanan',
            'siswa'          => $siswa,
            'nilai'          => $nilai,
            'galat'          => $galat,
            'aksi'           => $aksi,
            'mode'           => $mode,
            'obatMaster'     => Layanan::masterObat(),
            'tindakanMaster' => Layanan::masterTindakan(),
            // Kategori nonaktif yang sudah melekat pada catatan lama ikut
            // ditampilkan agar riwayatnya tidak berubah saat diedit.
            'kategoriMaster' => Layanan::masterKategoriForm($layananId > 0 ? $layananId : null),
            // Gejala nonaktif yang sudah melekat juga dipertahankan.
            'gejalaMaster'   => Layanan::masterGejalaForm($layananId > 0 ? $layananId : null),
            'layananId'      => $layananId,
        ]);
    };

    /** Halaman "tidak ditemukan" khusus layanan. */
    $layananHilang = static function (): void {
        http_response_code(404);
        render_app('errors/tidak-ditemukan', [
            'title'   => 'Catatan tidak ditemukan | ' . config('app_name'),
            'user'    => Auth::user(),
            'active'  => 'layanan',
            'judul'   => 'Catatan tidak ditemukan',
            'catatan' => 'Catatan layanan yang Anda cari tidak ada.',
        ]);
    };

    // --- Tambah cepat master (dipakai skrip form, jawabannya JSON) ---
    if ($path === '/layanan/cepat' && $method === 'POST') {
        $jawab = static function (array $data, int $kode = 200): never {
            http_response_code($kode);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($data, JSON_UNESCAPED_UNICODE);
            exit;
        };

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            $jawab(['ok' => false, 'pesan' => 'Sesi form sudah tidak berlaku. Muat ulang halaman.'], 419);
        }

        $jenis = (string) ($_POST['jenis'] ?? '');

        if (!in_array($jenis, Layanan::JENIS_CEPAT, true)) {
            $jawab(['ok' => false, 'pesan' => 'Jenis master tidak dikenal.'], 422);
        }

        try {
            $hasil = Layanan::tambahCepat(
                $jenis,
                (string) ($_POST['nama'] ?? ''),
                isset($_POST['dosis']) ? (string) $_POST['dosis'] : null
            );
        } catch (InvalidArgumentException $e) {
            $jawab(['ok' => false, 'pesan' => $e->getMessage()], 422);
        }

        $jawab(['ok' => true] + $hasil);
    }

    // --- Langkah 1: pilih siswa ---
    if ($path === '/layanan/baru' && $method === 'GET') {
        $idSiswa = (int) ($_GET['siswa'] ?? 0);

        if ($idSiswa > 0) {
            $siswa = Siswa::detail($idSiswa);

            if ($siswa === null) {
                flash('Siswa tidak ditemukan. Silakan pilih siswa lain.');
                redirect('/layanan/baru');
            }

            $tampilkanForm($siswa, $nilaiKosong(), [], base_url('layanan/baru'), 'baru');
            exit;
        }

        $filter = [
            'q'          => (string) ($_GET['q'] ?? ''),
            'kelas'      => (string) ($_GET['kelas'] ?? ''),
            // Hanya siswa aktif yang bisa dilayani.
            'status'     => 'aktif',
            'verifikasi' => '',
        ];

        render_app('layanan/pilih', [
            'title'         => 'Catat Layanan | ' . config('app_name'),
            'user'          => Auth::user(),
            'active'        => 'layanan',
            'hasil'         => Siswa::daftar($filter, max(1, (int) ($_GET['halaman'] ?? 1))),
            'filter'        => $filter,
            'kelas'         => Siswa::kelasTersedia(),
            'galat'         => [],
            'nilai'         => ['nama' => '', 'kelas' => '', 'nisn' => ''],
            'duplikat'      => [],
            'boleh_lengkap' => $kepala,
        ]);
        exit;
    }

    // --- Simpan catatan baru ---
    if ($path === '/layanan/baru' && $method === 'POST') {
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect('/layanan/baru');
        }

        $bersih = Layanan::rapikan($_POST);
        $galat  = Layanan::validasi($bersih);

        if ($galat === []) {
            Layanan::simpan($bersih, (int) $pengguna['id']);

            flash('Catatan layanan tersimpan.');
            redirect('/siswa/' . (int) $bersih['siswa_id']);
        }

        $siswa = $bersih['siswa_id'] !== null ? Siswa::detail((int) $bersih['siswa_id']) : null;

        if ($siswa === null) {
            flash($galat['siswa_id'] ?? 'Siswa tidak ditemukan. Silakan pilih siswa lain.');
            redirect('/layanan/baru');
        }

        $tampilkanForm($siswa, $nilaiDariBersih($bersih), $galat, base_url('layanan/baru'), 'baru');
        exit;
    }

    // --- Perbaiki catatan ---
    if (preg_match('#^/layanan/(\d+)/ubah$#', $path, $cocok) === 1) {
        $idLayanan = (int) $cocok[1];
        $layanan    = Layanan::detail($idLayanan);

        if ($layanan === null) {
            $layananHilang();
            exit;
        }

        if (!$bolehUbahCatatan($layanan)) {
            flash((string) Layanan::alasanTidakBolehUbah($layanan, (int) $pengguna['id'], $kepala));
            redirect('/siswa/' . (int) $layanan['siswa_id']);
        }

        if ($method === 'GET') {
            $tampilkanForm(
                Siswa::detail((int) $layanan['siswa_id']) ?? [],
                $nilaiDariDb(
                    $layanan,
                    Layanan::obatCatatan($idLayanan),
                    Layanan::tindakanCatatan($idLayanan),
                    Layanan::gejalaCatatan($idLayanan)
                ),
                [],
                base_url('layanan/' . $idLayanan . '/ubah'),
                'ubah',
                $idLayanan
            );
            exit;
        }

        if ($method === 'POST') {
            if (!csrf_verify($_POST['csrf_token'] ?? null)) {
                flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
                redirect('/layanan/' . $idLayanan . '/ubah');
            }

            // Siswa tidak diubah dari form perbaikan, jadi tidak diperiksa lagi.
            // Kategori dan gejala yang sudah melekat dioper supaya yang nonaktif
            // boleh dipertahankan tanpa memaksa mengganti riwayat.
            $bersih = Layanan::rapikan($_POST);
            $gejalaMelekat = array_map(
                static fn (array $g): int => (int) $g['gejala_id'],
                Layanan::gejalaCatatan($idLayanan)
            );
            $galat  = Layanan::validasi(
                $bersih,
                false,
                $layanan['kategori_keluhan_id'] !== null ? (int) $layanan['kategori_keluhan_id'] : null,
                $gejalaMelekat
            );

            if ($galat === []) {
                Layanan::perbarui($idLayanan, $bersih, (int) $pengguna['id']);

                flash('Catatan layanan diperbarui.');
                redirect('/siswa/' . (int) $layanan['siswa_id']);
            }

            $tampilkanForm(
                Siswa::detail((int) $layanan['siswa_id']) ?? [],
                $nilaiDariBersih($bersih),
                $galat,
                base_url('layanan/' . $idLayanan . '/ubah'),
                'ubah',
                $idLayanan
            );
            exit;
        }
    }

    // --- Tutup kasus (semua pengguna yang sudah masuk) ---
    if (preg_match('#^/layanan/(\d+)/selesai$#', $path, $cocok) === 1 && $method === 'POST') {
        $idLayanan = (int) $cocok[1];
        $layanan    = Layanan::detail($idLayanan);

        if ($layanan === null) {
            $layananHilang();
            exit;
        }

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect((string) ($_POST['kembali'] ?? '') === 'dashboard'
                ? '/'
                : '/siswa/' . (int) $layanan['siswa_id']);
        }

        try {
            Layanan::tutup(
                $idLayanan,
                (int) $pengguna['id'],
                (string) ($_POST['hasil_akhir'] ?? ''),
                (string) ($_POST['keterangan_selesai'] ?? '')
            );

            flash('Kasus ditutup. Status tindak lanjut tidak diubah.');
        } catch (InvalidArgumentException $e) {
            flash($e->getMessage());
        }

        // Form Dashboard mengirim penanda tetap; URL tidak pernah diambil
        // dari POST supaya tidak menjadi open redirect.
        $kembaliDashboard = (string) ($_POST['kembali'] ?? '') === 'dashboard';
        redirect($kembaliDashboard ? '/' : '/siswa/' . (int) $layanan['siswa_id']);
    }

    // --- Buka kembali kasus (Kepala UKS) ---
    if (preg_match('#^/layanan/(\d+)/buka$#', $path, $cocok) === 1 && $method === 'POST') {
        $idLayanan = (int) $cocok[1];
        $layanan    = Layanan::detail($idLayanan);

        if ($layanan === null) {
            $layananHilang();
            exit;
        }

        if (!$kepala) {
            flash('Hanya Kepala UKS yang dapat membuka kembali kasus.');
            redirect('/siswa/' . (int) $layanan['siswa_id']);
        }

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect('/siswa/' . (int) $layanan['siswa_id']);
        }

        try {
            Layanan::buka($idLayanan, (int) $pengguna['id']);
            flash('Kasus dibuka kembali.');
        } catch (InvalidArgumentException $e) {
            flash($e->getMessage());
        }

        redirect('/siswa/' . (int) $layanan['siswa_id']);
    }

    // --- Batalkan catatan (petugas sebelum pulang; Kepala kapan saja) ---
    if (preg_match('#^/layanan/(\d+)/void$#', $path, $cocok) === 1 && $method === 'POST') {
        $idLayanan = (int) $cocok[1];
        $layanan    = Layanan::detail($idLayanan);

        if ($layanan === null) {
            $layananHilang();
            exit;
        }

        /*
         * Keputusan ada di model. Pemeriksaan di sini hanya supaya pesannya
         * enak dibaca; permintaan buatan tetap ditolak oleh batalkan().
         */
        if (!Layanan::bolehVoidOleh($idLayanan, (int) $pengguna['id'])) {
            flash(
                Layanan::alasanTidakBolehVoidOleh($idLayanan, (int) $pengguna['id'])
                ?? 'Catatan ini tidak dapat dibatalkan.'
            );
            redirect('/siswa/' . (int) $layanan['siswa_id']);
        }

        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect('/siswa/' . (int) $layanan['siswa_id']);
        }

        $alasan = trim((string) ($_POST['alasan_void'] ?? ''));

        if ($alasan === '') {
            flash('Alasan pembatalan wajib diisi.');
            redirect('/siswa/' . (int) $layanan['siswa_id']);
        }

        try {
            Layanan::batalkan($idLayanan, (int) $pengguna['id'], $alasan);
            flash('Catatan layanan dibatalkan.');
        } catch (InvalidArgumentException $e) {
            flash($e->getMessage());
        }

        redirect('/siswa/' . (int) $layanan['siswa_id']);
    }
}

// ---------------------------------------------------------------------
// Presensi Kerja UKS & submit laporan harian (petugas)
//
// Identitas pegawai selalu diambil dari sesi. Nilai `pengguna_id` yang
// dikirim form sengaja diabaikan, sehingga pegawai tidak bisa bertindak
// atas nama pegawai lain. Aturan penguncian ada di kelas Presensi dan
// LaporanHarian, bukan di tombol tampilan.
// ---------------------------------------------------------------------
if (in_array($path, ['/presensi/datang', '/presensi/pulang', '/laporan/submit'], true)) {
    if (!Auth::check()) {
        flash('Silakan masuk terlebih dahulu.');
        redirect('/');
    }

    if ($method !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
        redirect($path === '/laporan/submit' ? '/laporan' : '/presensi');
    }

    $tanggalBalik = tanggal_valid(trim((string) ($_POST['tanggal'] ?? ''))) ?? date('Y-m-d');

    try {
        if ($path === '/presensi/datang') {
            Presensi::datang(Auth::id(), date('Y-m-d'));
            flash('Presensi datang tercatat.');
            redirect('/presensi');
        }

        if ($path === '/presensi/pulang') {
            Presensi::pulang(
                Auth::id(),
                date('Y-m-d'),
                (string) ($_POST['alasan_pulang_awal'] ?? '')
            );
            flash('Presensi pulang tercatat.');
            redirect('/presensi');
        }

        $tanggal = tanggal_valid(trim((string) ($_POST['tanggal'] ?? '')));

        if ($tanggal === null) {
            throw new InvalidArgumentException('Tanggal laporan tidak valid.');
        }

        LaporanHarian::submit(
            Auth::id(),
            $tanggal,
            isset($_POST['nihil']) && (string) $_POST['nihil'] === '1',
            (string) ($_POST['catatan'] ?? '')
        );

        flash('Laporan harian berhasil disubmit. Presensi pulang sekarang terbuka.');
        redirect('/laporan?periode=' . urlencode($tanggal));
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage());
        redirect($path === '/laporan/submit'
            ? '/laporan?periode=' . urlencode($tanggalBalik)
            : '/presensi');
    }
}

// ---------------------------------------------------------------------
// Kepatuhan Presensi Kerja UKS (khusus Kepala UKS)
//
// Setiap akses dan setiap penulisan diperiksa di server. Tampilan hanya
// menyembunyikan tombol yang memang tidak relevan.
// ---------------------------------------------------------------------
if (str_starts_with($path, '/kepatuhan')) {
    if (!Auth::check()) {
        flash('Silakan masuk terlebih dahulu.');
        redirect('/');
    }

    if (!Auth::isKepala()) {
        flash('Hanya Kepala UKS yang dapat membuka halaman kepatuhan.');
        redirect('/dashboard');
    }

    $tanggalKepatuhan = tanggal_valid(trim((string) ($_GET['tanggal'] ?? $_POST['tanggal'] ?? '')))
        ?? date('Y-m-d');
    $suffiksKepatuhan = '?tanggal=' . urlencode($tanggalKepatuhan);

    if ($path === '/kepatuhan' && $method === 'GET') {
        render_app('kepatuhan/index', [
            'title'    => 'Kepatuhan Presensi | ' . config('app_name'),
            'user'     => Auth::user(),
            'active'   => 'kepatuhan',
            'tanggal'  => $tanggalKepatuhan,
            'daftar'   => Presensi::daftarKepatuhan($tanggalKepatuhan),
        ]);
        exit;
    }

    $aksiKepatuhan = [
        '/kepatuhan/shift',
        '/kepatuhan/tidak-bertugas',
        '/kepatuhan/bertugas-kembali',
        '/kepatuhan/buka-kunci',
        '/kepatuhan/buka-laporan',
    ];

    if (in_array($path, $aksiKepatuhan, true)) {
        if ($method !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
            flash('Sesi form sudah tidak berlaku. Silakan coba lagi.');
            redirect('/kepatuhan' . $suffiksKepatuhan);
        }

        try {
            $kepalaId = Auth::id();

            if ($path === '/kepatuhan/shift') {
                Presensi::aturShift(
                    (int) ($_POST['pengguna_id'] ?? 0),
                    trim((string) ($_POST['shift_mulai'] ?? '')),
                    trim((string) ($_POST['shift_selesai'] ?? '')),
                    $kepalaId
                );
                flash('Shift pegawai berhasil disimpan.');
            } elseif ($path === '/kepatuhan/tidak-bertugas') {
                $presensi = Presensi::ambilAtauBuat((int) ($_POST['pengguna_id'] ?? 0), $tanggalKepatuhan);
                Presensi::tandaiTidakBertugas(
                    (int) $presensi['id'],
                    $kepalaId,
                    (string) ($_POST['keterangan'] ?? '')
                );
                flash('Tanggal ditandai tidak bertugas.');
            } elseif ($path === '/kepatuhan/bertugas-kembali') {
                Presensi::tandaiBertugasKembali(
                    (int) ($_POST['presensi_id'] ?? 0),
                    $kepalaId,
                    (string) ($_POST['alasan'] ?? '')
                );
                flash('Penanda bertugas kembali berhasil disimpan.');
            } elseif ($path === '/kepatuhan/buka-kunci') {
                $presensi = Presensi::ambilAtauBuat((int) ($_POST['pengguna_id'] ?? 0), $tanggalKepatuhan);
                Presensi::bukaKunci(
                    (int) $presensi['id'],
                    $kepalaId,
                    (string) ($_POST['alasan'] ?? '')
                );
                flash('Kunci presensi pulang dibuka untuk satu pemakaian.');
            } else {
                LaporanHarian::bukaKembali(
                    (int) ($_POST['laporan_id'] ?? 0),
                    $kepalaId,
                    (string) ($_POST['alasan'] ?? '')
                );
                flash('Laporan berhasil dibuka kembali. Alasan tercatat.');
            }
        } catch (InvalidArgumentException $e) {
            flash($e->getMessage());
        }

        redirect('/kepatuhan' . $suffiksKepatuhan);
    }
}

// ---------------------------------------------------------------------
// Laporan per periode (dilihat semua pengguna, diunduh hanya Kepala UKS)
//
// Satu parameter `periode` menangani tiga bentuk: 2026 (setahun),
// 2026-10 (sebulan), 2026-10-15 (sehari).
// ---------------------------------------------------------------------
if ($path === '/laporan') {
    if (!Auth::check()) {
        flash('Silakan masuk terlebih dahulu.');
        redirect('/');
    }

    $periode = periode_parse($_GET['periode'] ?? null);

    // Rekap kategori dipakai di semua mode: inilah inti analisisnya.
    $kategori = Laporan::rekapKategori($periode['awal'], $periode['akhir']);

    // Mode tahunan tidak menampilkan daftar rinci, jadi angkanya dihitung di
    // basis data saja - tidak perlu memuat ribuan baris ke halaman.
    if ($periode['mode'] === 'tahunan') {
        $rinci   = null;
        $ringkas = Laporan::ringkasPeriode($periode['awal'], $periode['akhir']);
        $rekap   = Laporan::rekapBulanan($periode['awal'], $periode['akhir']);
    } else {
        $rinci   = Laporan::periode($periode['awal'], $periode['akhir']);
        $ringkas = $rinci['ringkas'];
        $rekap   = [];
    }

    render_app('laporan/index', [
        'title'       => 'Laporan | ' . config('app_name'),
        'user'        => Auth::user(),
        'active'      => 'laporan',
        'periode'     => $periode,
        'ringkas'     => $ringkas,
        'rekap'       => $rekap,
        'kategori'    => $kategori,
        'rinci'       => $rinci,
        /*
         | Ringkasan kerja harian untuk mode harian. Tidak ada tombol salin
         | ke kanal lain: laporan wajib disubmit di aplikasi supaya datanya
         | benar-benar tersimpan dan bisa dipertanggungjawabkan.
         */
        'tanggal_laporan' => $periode['mode'] === 'harian' ? $periode['nilai'] : null,
        'laporan_harian'  => $periode['mode'] === 'harian' && !Auth::isKepala()
            ? LaporanHarian::ringkasan(Auth::id(), $periode['nilai'])
            : null,
        'tahun'       => Laporan::tahunTersedia(),
        'boleh_unduh' => Auth::isKepala(),
    ]);
    exit;
}

if (in_array($path, ['/laporan/excel', '/laporan/csv', '/laporan/csv-star'], true)) {
    if (!Auth::check()) {
        flash('Silakan masuk terlebih dahulu.');
        redirect('/');
    }

    $periode = periode_parse($_GET['periode'] ?? null);

    // Berkas hanya untuk Kepala UKS. Diperiksa di server, bukan sekadar
    // menyembunyikan tombol di halaman.
    if (!Auth::isKepala()) {
        flash('Hanya Kepala UKS yang dapat mengunduh berkas laporan.');
        redirect('/laporan?periode=' . urlencode($periode['nilai']));
    }

    $data = Laporan::periode($periode['awal'], $periode['akhir']);

    if ($path === '/laporan/excel') {
        Ekspor::kirim(
            nama_berkas_unduhan($periode['awalan_berkas'], $periode['label_berkas'], 'xls'),
            Ekspor::excelPeriode($data, $periode),
            Ekspor::tipeExcel()
        );
    }

    if ($path === '/laporan/csv-star') {
        Ekspor::kirim(
            nama_berkas_unduhan('star-schema', $periode['label_berkas'], 'zip'),
            Ekspor::zipStarSchema($data, $periode),
            Ekspor::tipeZip()
        );
    }

    Ekspor::kirim(
        nama_berkas_unduhan('analitik', $periode['label_berkas'], 'zip'),
        Ekspor::zipAnalitik($data, $periode),
        Ekspor::tipeZip()
    );
}

// ---------------------------------------------------------------------
// GET
// ---------------------------------------------------------------------
switch ($path) {
    case '/':
        if (Auth::check()) {
            redirect('/dashboard');
        }
        render('auth/login', ['title' => 'Masuk | ' . config('app_name')]);
        break;

    case '/login':
        redirect('/');

    case '/presensi':
        if (!Auth::check()) {
            flash('Silakan masuk terlebih dahulu.');
            redirect('/');
        }

        if (Auth::isKepala()) {
            redirect('/kepatuhan');
        }

        $tanggalPresensi = tanggal_valid(trim((string) ($_GET['tanggal'] ?? ''))) ?? date('Y-m-d');

        render_app('presensi/index', [
            'title'     => 'Presensi Kerja UKS | ' . config('app_name'),
            'user'      => Auth::user(),
            'active'    => 'presensi',
            'tanggal'   => $tanggalPresensi,
            'status'    => Presensi::statusHari(Auth::id(), $tanggalPresensi),
            'ringkasan' => LaporanHarian::ringkasan(Auth::id(), $tanggalPresensi),
            'shift'     => Presensi::shift(Auth::id()),
        ]);
        break;

    case '/dashboard':
        if (!Auth::check()) {
            flash('Silakan masuk terlebih dahulu.');
            redirect('/');
        }
        render_app('dashboard/index', [
            'title'     => 'Dashboard | ' . config('app_name'),
            'user'      => Auth::user(),
            'active'    => 'dashboard',
            'ringkasan' => Dashboard::all(),
            /*
             | Kartu "Hari ini" hanya untuk petugas. Kepala UKS dikecualikan
             | dari presensi, jadi mendapat tautan ke halaman kepatuhan.
             */
            'hari_ini'  => Auth::isKepala()
                ? null
                : Presensi::statusHari(Auth::id(), date('Y-m-d')),
        ]);
        break;

    case '/dashboard/analitik':
        if (!Auth::check()) {
            flash('Silakan masuk terlebih dahulu.');
            redirect('/');
        }
        render_app('analitik/index', [
            'title'  => 'Analitik | ' . config('app_name'),
            'user'   => Auth::user(),
            'active' => 'analitik',
            'data'   => Analitik::all(
                $_GET['jenis'] ?? null,
                $_GET['nilai'] ?? null,
                [
                    'kategori' => $_GET['kategori'] ?? '',
                    'kelas'    => $_GET['kelas'] ?? '',
                    'status'   => $_GET['status'] ?? '',
                ]
            ),
        ]);
        break;

    default:
        http_response_code(404);
        render('errors/404', ['title' => 'Halaman tidak ditemukan | ' . config('app_name')]);
        break;
}
