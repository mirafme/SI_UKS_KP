<?php
declare(strict_types=1);

/**
 * Pengujian modul Akun: perubahan nama & nama pengguna.
 *
 * HANYA boleh dijalankan pada basis data salinan `uks_uji_kp`. Berkas ini
 * menulis lalu membatalkan (rollback) seluruh perubahan, tetapi pengaman
 * nama basis data tetap dipasang supaya tidak pernah menyentuh `uks_kp`,
 * `uks`, maupun `uks_uji`.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

$pdo    = Database::pdo();
$namaDb = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

if ($namaDb !== 'uks_uji_kp') {
    fwrite(
        STDERR,
        'Dilewati: pengujian akun hanya boleh dijalankan pada basis data uks_uji_kp '
        . '(sekarang: ' . $namaDb . ").\n"
    );
    exit(0);
}

$cek = static function (bool $benar, string $kasus): void {
    if (!$benar) {
        throw new RuntimeException('Gagal: ' . $kasus);
    }
};

/** Menjalankan aksi dan memastikan ia melempar InvalidArgumentException. */
$tolak = static function (callable $aksi, string $kataKunci, string $kasus): void {
    try {
        $aksi();
    } catch (InvalidArgumentException $e) {
        if (str_contains($e->getMessage(), $kataKunci)) {
            return;
        }

        throw new RuntimeException('Gagal: ' . $kasus . ' (pesan: ' . $e->getMessage() . ')');
    }

    throw new RuntimeException('Gagal: ' . $kasus . ' (tidak ditolak)');
};

$pdo->beginTransaction();

try {
    $akhiran = bin2hex(random_bytes(3));
    $sandi   = 'ujiSandi123';

    $idA = Akun::tambah('Uji Akun A', 'uji.akun.a.' . $akhiran, 'petugas_uks', $sandi, $sandi);
    $idB = Akun::tambah('Uji Akun B', 'uji.akun.b.' . $akhiran, 'petugas_uks', $sandi, $sandi);

    $akunA = Akun::cari($idA);
    $cek($akunA !== null && (string) $akunA['username'] === 'uji.akun.a.' . $akhiran, 'akun uji A tersimpan');

    // -----------------------------------------------------------------
    // 1. Mengubah nama dan username akun sendiri
    // -----------------------------------------------------------------
    Akun::ubahIdentitasSendiri($idA, 'Nama A Baru', 'uji.akun.a.baru.' . $akhiran, $sandi);

    $akunA = Akun::cari($idA);
    $cek((string) $akunA['nama'] === 'Nama A Baru', 'nama sendiri dapat diubah');
    $cek((string) $akunA['username'] === 'uji.akun.a.baru.' . $akhiran, 'username sendiri dapat diubah');

    // Sandi tidak ikut berubah: hash lama masih cocok.
    $hash = (string) $pdo->query('SELECT password_hash FROM pengguna WHERE id = ' . $idA)->fetchColumn();
    $cek(password_verify($sandi, $hash), 'kata sandi tidak berubah setelah identitas diubah');

    // Username sendiri yang sama (beda kapital) tidak dianggap duplikat.
    Akun::ubahIdentitas($idA, 'Nama A Baru', 'UJI.AKUN.A.BARU.' . $akhiran);
    $akunA = Akun::cari($idA);
    $cek((string) $akunA['username'] === 'uji.akun.a.baru.' . $akhiran, 'username dinormalisasi ke huruf kecil');

    // -----------------------------------------------------------------
    // 2. Sandi saat ini wajib benar untuk perubahan sendiri
    // -----------------------------------------------------------------
    $tolak(
        static function () use ($idA, $sandi): void {
            Akun::ubahIdentitasSendiri($idA, 'Nama Lain', 'uji.akun.a.lain', 'sandiYangSalah');
        },
        'Kata sandi saat ini salah',
        'perubahan sendiri dengan sandi salah ditolak'
    );

    $akunA = Akun::cari($idA);
    $cek((string) $akunA['nama'] === 'Nama A Baru', 'identitas tidak berubah saat sandi salah');

    // -----------------------------------------------------------------
    // 3. Username tetap unik lintas akun
    // -----------------------------------------------------------------
    $tolak(
        static function () use ($idA, $idB): void {
            Akun::ubahIdentitas($idA, 'Nama A Baru', (string) Akun::cari($idB)['username']);
        },
        'sudah dipakai',
        'username milik akun lain ditolak'
    );

    // -----------------------------------------------------------------
    // 4. Validasi bentuk nama dan username
    // -----------------------------------------------------------------
    $tolak(
        static function () use ($idA): void {
            Akun::ubahIdentitas($idA, 'Nama A Baru', 'Huruf Besar & Spasi');
        },
        'Nama pengguna',
        'username dengan karakter terlarang ditolak'
    );

    $tolak(
        static function () use ($idA): void {
            Akun::ubahIdentitas($idA, '   ', 'uji.akun.a.baru');
        },
        'Nama wajib diisi',
        'nama kosong ditolak'
    );

    // -----------------------------------------------------------------
    // 5. Kepala UKS mengubah identitas akun lain tanpa sandi
    // -----------------------------------------------------------------
    Akun::ubahIdentitas($idB, 'Nama B Baru', 'uji.akun.b.baru.' . $akhiran);

    $akunB = Akun::cari($idB);
    $cek((string) $akunB['nama'] === 'Nama B Baru', 'Kepala UKS dapat mengubah nama akun lain');
    $cek((string) $akunB['username'] === 'uji.akun.b.baru.' . $akhiran, 'Kepala UKS dapat mengubah username akun lain');
    $cek((string) $akunB['role'] === 'petugas_uks', 'peran tidak berubah saat identitas diubah');

    $pdo->rollBack();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $e;
}

echo "Lulus: pengujian perubahan nama & username akun.\n";
