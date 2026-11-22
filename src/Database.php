<?php
declare(strict_types=1);

/**
 * Koneksi basis data (PDO) - pola singleton sederhana.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        /** @var array{host:string,port:int,database:string,username:string,password:string,charset:string} $cfg */
        $cfg = config('db');

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            (int) $cfg['port'],
            $cfg['database'],
            $cfg['charset'],
        );

        self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            /*
             | Zona waktu sesi basis data disamakan dengan PHP (Asia/Jakarta).
             | Tanpa ini, CURRENT_TIMESTAMP/NOW() mengikuti zona waktu server
             | dan bisa berbeda satu jam dari tanggal yang dihitung PHP.
             | Memakai offset (+07:00), bukan nama zona, karena tabel zona
             | waktu MariaDB di XAMPP belum tentu dimuat. Charset tetap
             | diatur lewat DSN (`charset`), jadi tidak perlu SET NAMES.
             */
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'",
        ]);

        return self::$pdo;
    }
}
