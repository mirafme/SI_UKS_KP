<?php
declare(strict_types=1);

/**
 * Autentikasi pengguna.
 *
 * Dua peran: kepala_uks dan petugas_uks. Akun tidak dihapus, hanya
 * dinonaktifkan (kolom `aktif`).
 */
final class Auth
{
    /**
     * Memverifikasi kredensial, lalu memulai sesi bila cocok.
     */
    public static function attempt(string $username, string $password): bool
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, nama, username, password_hash, role, aktif
             FROM pengguna
             WHERE username = ?
             LIMIT 1'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || (int) $user['aktif'] !== 1) {
            return false;
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            return false;
        }

        self::setUser($user);

        return true;
    }

    /**
     * @param array<string,mixed> $user
     */
    private static function setUser(array $user): void
    {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'       => (int) $user['id'],
            'nama'     => (string) $user['nama'],
            'username' => (string) $user['username'],
            'role'     => (string) $user['role'],
        ];
        $_SESSION['last_activity'] = time();
    }

    /**
     * @return array{id:int,nama:string,username:string,role:string}|null
     */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Id pengguna yang sedang masuk. Dipakai rute supaya identitas selalu
     * berasal dari sesi, bukan dari masukan form.
     *
     * @throws RuntimeException
     */
    public static function id(): int
    {
        $id = self::user()['id'] ?? null;

        if ($id === null) {
            throw new RuntimeException('Tidak ada pengguna yang masuk.');
        }

        return (int) $id;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    /**
     * Menyegarkan nama dan nama pengguna yang tersimpan di sesi.
     *
     * Dipakai setelah pemilik akun atau Kepala UKS mengubah identitas, dan
     * oleh penjaga sesi supaya perubahan dari akun lain ikut terlihat tanpa
     * perlu keluar-masuk lagi.
     */
    public static function segarkanIdentitas(string $nama, string $username): void
    {
        if (!isset($_SESSION['user'])) {
            return;
        }

        $_SESSION['user']['nama']     = $nama;
        $_SESSION['user']['username'] = $username;
    }

    /**
     * Keadaan akun yang sedang masuk, dibaca dari basis data.
     *
     * Sesi hanya menyimpan identitas. Dengan membaca status dari basis data,
     * akun yang dinonaktifkan atau direset Kepala UKS langsung terkena
     * akibatnya tanpa menunggu pengguna keluar-masuk lagi.
     *
     * @return array{aktif:bool,harus_ganti_sandi:bool,nama:string,username:string}|null
     */
    public static function status(): ?array
    {
        $user = self::user();

        if ($user === null) {
            return null;
        }

        $stmt = Database::pdo()->prepare(
            'SELECT aktif, harus_ganti_sandi, nama, username
               FROM pengguna
              WHERE id = ?
              LIMIT 1'
        );
        $stmt->execute([(int) $user['id']]);

        $baris = $stmt->fetch();

        if ($baris === false) {
            return null;
        }

        return [
            'aktif'             => (int) $baris['aktif'] === 1,
            'harus_ganti_sandi' => (int) $baris['harus_ganti_sandi'] === 1,
            'nama'              => (string) $baris['nama'],
            'username'          => (string) $baris['username'],
        ];
    }

    public static function isKepala(): bool
    {
        return (self::user()['role'] ?? null) === 'kepala_uks';
    }

    /**
     * Label peran dalam Bahasa Indonesia.
     */
    public static function roleLabel(?string $role = null): string
    {
        $role ??= self::user()['role'] ?? '';

        return match ($role) {
            'kepala_uks'  => 'Kepala UKS',
            'petugas_uks' => 'Petugas UKS',
            default       => 'Pengguna',
        };
    }

    public static function logout(): void
    {
        unset($_SESSION['user'], $_SESSION['last_activity']);
        session_regenerate_id(true);
    }
}
