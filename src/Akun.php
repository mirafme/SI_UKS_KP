<?php
declare(strict_types=1);

/**
 * Data dan aturan modul Akun (Kepala UKS & Petugas UKS).
 *
 * Prinsip yang dipatuhi di sini:
 *   * Akun tidak pernah dihapus, hanya dinonaktifkan (`aktif = 0`).
 *   * Kata sandi disimpan sebagai hash (`password_hash`), tidak pernah teks asli.
 *   * Akun baru dan akun yang direset wajib mengganti sandi saat masuk
 *     berikutnya (`harus_ganti_sandi = 1`).
 *   * Sandi bawaan repo (`uks12345`) ditolak sebagai sandi baru, supaya
 *     pemaksaan ganti sandi tidak berakhir pada sandi yang sama.
 *   * Nama dan nama pengguna boleh diubah. Mengubah milik sendiri mewajibkan
 *     kata sandi saat ini; Kepala UKS boleh mengubah identitas akun lain.
 *
 * Semua kueri memakai prepared statement.
 */
final class Akun
{
    /** Panjang sandi baru yang diterima. */
    public const SANDI_MIN = 8;
    public const SANDI_MAX = 72;

    /** Sandi yang tertulis di repo; tidak boleh dipakai lagi. */
    public const SANDI_BAWAAN = 'uks12345';

    /** Peran yang sah. */
    public const ROLE = ['kepala_uks', 'petugas_uks'];

    /**
     * Seluruh akun, Kepala UKS lebih dulu, lalu yang aktif, lalu nama.
     *
     * @return list<array<string,mixed>>
     */
    public static function daftar(): array
    {
        return Database::pdo()
            ->query(
                'SELECT id, nama, username, role, aktif, harus_ganti_sandi, created_at
                   FROM pengguna
                  ORDER BY role ASC, aktif DESC, nama ASC'
            )
            ->fetchAll();
    }

    /**
     * @return array{total:int,aktif:int,nonaktif:int,wajib:int}
     */
    public static function ringkasan(): array
    {
        $baris = Database::pdo()
            ->query(
                'SELECT COUNT(*) AS total,
                        COALESCE(SUM(aktif = 1), 0) AS aktif,
                        COALESCE(SUM(harus_ganti_sandi = 1), 0) AS wajib
                   FROM pengguna'
            )
            ->fetch();

        $total  = (int) ($baris['total'] ?? 0);
        $aktif  = (int) ($baris['aktif'] ?? 0);

        return [
            'total'    => $total,
            'aktif'    => $aktif,
            'nonaktif' => $total - $aktif,
            'wajib'    => (int) ($baris['wajib'] ?? 0),
        ];
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function cari(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, nama, username, role, aktif, harus_ganti_sandi, created_at
               FROM pengguna
              WHERE id = ?
              LIMIT 1'
        );
        $stmt->execute([$id]);

        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    /**
     * Mengganti sandi akun sendiri. Sandi lama wajib benar.
     *
     * @throws InvalidArgumentException
     */
    public static function ubahSandiSendiri(int $id, string $lama, string $baru, string $ulangi): void
    {
        $user = self::cariDenganHash($id);

        if ($user === null) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }

        if (!password_verify($lama, (string) $user['password_hash'])) {
            throw new InvalidArgumentException('Kata sandi saat ini salah.');
        }

        self::validasiSandi($baru, $ulangi, $lama, (string) $user['username']);
        self::simpanSandi($id, $baru, false);
    }

    /**
     * Reset sandi oleh Kepala UKS. Akun wajib mengganti sandi ini saat masuk.
     *
     * @throws InvalidArgumentException
     */
    public static function resetSandi(int $id, string $baru, string $ulangi): void
    {
        $user = self::cari($id);

        if ($user === null) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }

        self::validasiSandi($baru, $ulangi, null, (string) $user['username']);
        self::simpanSandi($id, $baru, true);
    }

    /**
     * Membuat akun baru dengan sandi sementara.
     *
     * @return int id akun baru
     * @throws InvalidArgumentException
     */
    public static function tambah(string $nama, string $username, string $role, string $sandi, string $ulangi): int
    {
        $nama     = self::rapikanNama($nama);
        $username = self::rapikanUsername($username);

        if (!in_array($role, self::ROLE, true)) {
            throw new InvalidArgumentException('Peran akun tidak dikenal.');
        }

        self::pastikanUsernameBelumAda($username);
        self::validasiSandi($sandi, $ulangi, null, $username);

        $pdo = Database::pdo();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO pengguna (nama, username, password_hash, role, aktif, harus_ganti_sandi)
                 VALUES (?, ?, ?, ?, 1, 1)'
            );
            $stmt->execute([
                $nama,
                $username,
                password_hash($sandi, PASSWORD_DEFAULT),
                $role,
            ]);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new InvalidArgumentException('Nama pengguna "' . $username . '" sudah dipakai.');
            }

            throw $e;
        }

        return (int) $pdo->lastInsertId();
    }

    /**
     * Mengubah nama dan nama pengguna akun sendiri. Kata sandi saat ini
     * wajib benar, karena nama pengguna adalah identitas masuk.
     *
     * @throws InvalidArgumentException
     */
    public static function ubahIdentitasSendiri(int $id, string $nama, string $username, string $sandiSaatIni): void
    {
        $user = self::cariDenganHash($id);

        if ($user === null) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }

        if (!password_verify($sandiSaatIni, (string) $user['password_hash'])) {
            throw new InvalidArgumentException('Kata sandi saat ini salah.');
        }

        self::simpanIdentitas($id, $nama, $username);
    }

    /**
     * Mengubah nama dan nama pengguna akun lain. Hanya dipanggil untuk
     * Kepala UKS; hak aksesnya diperiksa di pengendali rute.
     *
     * @throws InvalidArgumentException
     */
    public static function ubahIdentitas(int $id, string $nama, string $username): void
    {
        if (self::cari($id) === null) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }

        self::simpanIdentitas($id, $nama, $username);
    }

    /**
     * Mengaktifkan atau menonaktifkan akun. Akun sendiri tidak boleh
     * dinonaktifkan supaya Kepala UKS tidak mengunci dirinya keluar.
     *
     * @throws InvalidArgumentException
     */
    public static function setAktif(int $id, bool $aktif, int $olehId): void
    {
        $user = self::cari($id);

        if ($user === null) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }

        if ($id === $olehId && !$aktif) {
            throw new InvalidArgumentException('Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $stmt = Database::pdo()->prepare('UPDATE pengguna SET aktif = ? WHERE id = ?');
        $stmt->execute([$aktif ? 1 : 0, $id]);
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function cariDenganHash(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, username, password_hash, aktif
               FROM pengguna
              WHERE id = ?
              LIMIT 1'
        );
        $stmt->execute([$id]);

        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function simpanSandi(int $id, string $sandi, bool $wajibGanti): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE pengguna
                SET password_hash = ?, harus_ganti_sandi = ?
              WHERE id = ?'
        );
        $stmt->execute([
            password_hash($sandi, PASSWORD_DEFAULT),
            $wajibGanti ? 1 : 0,
            $id,
        ]);
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function simpanIdentitas(int $id, string $nama, string $username): void
    {
        $nama     = self::rapikanNama($nama);
        $username = self::rapikanUsername($username);

        self::pastikanUsernameBelumAda($username, $id);

        try {
            $stmt = Database::pdo()->prepare(
                'UPDATE pengguna
                    SET nama = ?, username = ?
                  WHERE id = ?'
            );
            $stmt->execute([$nama, $username, $id]);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new InvalidArgumentException('Nama pengguna "' . $username . '" sudah dipakai.');
            }

            throw $e;
        }
    }

    /**
     * Aturan sandi baru. Pesan diawali kata kunci supaya pengendali dapat
     * menaruhnya pada field yang tepat.
     *
     * @throws InvalidArgumentException
     */
    private static function validasiSandi(string $sandi, string $ulangi, ?string $lama, string $username): void
    {
        if ($sandi === '') {
            throw new InvalidArgumentException('Kata sandi baru wajib diisi.');
        }

        if (mb_strlen($sandi) < self::SANDI_MIN) {
            throw new InvalidArgumentException('Kata sandi baru minimal ' . self::SANDI_MIN . ' karakter.');
        }

        if (strlen($sandi) > self::SANDI_MAX) {
            throw new InvalidArgumentException('Kata sandi baru terlalu panjang (maksimal ' . self::SANDI_MAX . ' karakter).');
        }

        if ($sandi !== $ulangi) {
            throw new InvalidArgumentException('Ulangi kata sandi baru tidak cocok.');
        }

        if ($lama !== null && $sandi === $lama) {
            throw new InvalidArgumentException('Kata sandi baru tidak boleh sama dengan kata sandi saat ini.');
        }

        if (strcasecmp($sandi, self::SANDI_BAWAAN) === 0) {
            throw new InvalidArgumentException('Kata sandi baru tidak boleh memakai kata sandi bawaan.');
        }

        if (strcasecmp($sandi, $username) === 0) {
            throw new InvalidArgumentException('Kata sandi baru tidak boleh sama dengan nama pengguna.');
        }
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function rapikanNama(string $nama): string
    {
        $nama = (string) preg_replace('/\s+/u', ' ', trim($nama));

        if ($nama === '') {
            throw new InvalidArgumentException('Nama wajib diisi.');
        }

        if (mb_strlen($nama) > 100) {
            throw new InvalidArgumentException('Nama terlalu panjang (maksimal 100 karakter).');
        }

        return $nama;
    }

    /**
     * Nama pengguna disimpan huruf kecil supaya tidak ada dua akun yang
     * hanya berbeda kapital.
     *
     * @throws InvalidArgumentException
     */
    private static function rapikanUsername(string $username): string
    {
        $username = strtolower(trim($username));

        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            throw new InvalidArgumentException(
                'Nama pengguna 3-50 karakter: huruf kecil, angka, titik, garis bawah, atau tanda hubung.'
            );
        }

        return $username;
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function pastikanUsernameBelumAda(string $username, ?int $kecualiId = null): void
    {
        $sql = 'SELECT id FROM pengguna WHERE LOWER(username) = LOWER(?)';

        if ($kecualiId !== null) {
            $sql .= ' AND id <> ?';
        }

        $sql .= ' LIMIT 1';

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($kecualiId !== null ? [$username, $kecualiId] : [$username]);

        if ($stmt->fetch() !== false) {
            throw new InvalidArgumentException('Nama pengguna "' . $username . '" sudah dipakai.');
        }
    }
}
