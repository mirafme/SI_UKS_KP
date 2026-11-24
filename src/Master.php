<?php
declare(strict_types=1);

/**
 * Data dan aturan modul Master (obat, tindakan, kategori keluhan, gejala).
 *
 * Prinsip yang dipatuhi di sini:
 *   * Master TIDAK pernah dihapus. Catatan layanan lama masih menunjuk ke
 *     baris master, jadi baris hanya dinonaktifkan (`aktif = 0`) lalu bisa
 *     diaktifkan kembali.
 *   * Nama master unik tanpa membedakan huruf besar/kecil, mengikuti
 *     collation utf8mb4_unicode_ci pada skema. Pemeriksaan dilakukan lebih
 *     dulu supaya pengguna mendapat pesan yang jelas, bukan galat SQL.
 *   * Tambah cepat dari form layanan tetap menjadi jalur Petugas UKS;
 *     modul ini adalah jalur pengelolaan untuk Kepala UKS.
 *
 * Semua kueri memakai prepared statement, kecuali nama tabel yang berasal
 * dari daftar putih `JENIS`.
 */
final class Master
{
    /** Jenis master yang dikenal. */
    public const JENIS = ['obat', 'tindakan', 'kategori', 'gejala'];

    /**
     * Kelompok kategori keluhan yang dikenal.
     *
     * Urutan di sini juga dipakai untuk menyusun optgroup di form layanan.
     * Nilai disimpan sebagai teks, bukan tabel master terpisah, supaya
     * perubahan taksonomi tidak membutuhkan join tambahan.
     */
    public const KELOMPOK = [
        'Demam',
        'Pernapasan',
        'Pencernaan',
        'Neurologis/umum',
        'Kulit',
        'Cedera',
        'Mata & telinga',
        'Gigi',
        'Lain',
    ];

    /** Pemetaan jenis ke nama tabel yang sebenarnya. */
    private const TABEL = [
        'obat'     => 'obat',
        'tindakan' => 'tindakan',
        'kategori' => 'kategori_keluhan',
        'gejala'   => 'gejala',
    ];

    /** Label untuk tampilan. */
    private const LABEL = [
        'obat'     => ['judul' => 'Obat',             'tunggal' => 'obat'],
        'tindakan' => ['judul' => 'Tindakan',         'tunggal' => 'tindakan'],
        'kategori' => ['judul' => 'Kategori Keluhan', 'tunggal' => 'kategori keluhan'],
        'gejala'   => ['judul' => 'Gejala',           'tunggal' => 'gejala'],
    ];

    public static function jenisValid(string $jenis): bool
    {
        return in_array($jenis, self::JENIS, true);
    }

    /** Label jamak untuk judul bagian. */
    public static function label(string $jenis): string
    {
        return self::LABEL[$jenis]['judul'] ?? 'Master';
    }

    /** Label tunggal untuk kalimat ("satu obat", "satu tindakan"). */
    public static function labelTunggal(string $jenis): string
    {
        return self::LABEL[$jenis]['tunggal'] ?? 'data';
    }

    /**
     * Posisi kelompok untuk pengurutan. Nilai asing ditaruh paling akhir.
     */
    public static function urutanKelompok(?string $kelompok): int
    {
        $posisi = array_search((string) $kelompok, self::KELOMPOK, true);

        return $posisi === false ? count(self::KELOMPOK) : (int) $posisi;
    }

    /** Hanya obat yang punya kolom dosis. */
    public static function punyaDosis(string $jenis): bool
    {
        return $jenis === 'obat';
    }

    /**
     * Seluruh baris master, aktif lebih dulu lalu urut nama.
     *
     * @return list<array<string,mixed>>
     */
    public static function daftar(string $jenis): array
    {
        $tabel = self::tabel($jenis);
        $kolom = 'id, nama, aktif, created_at';

        if (self::punyaDosis($jenis)) {
            $kolom .= ', dosis';
        }

        if ($jenis === 'tindakan') {
            $kolom .= ', wajib_obat';
        }

        if ($jenis === 'kategori') {
            $kolom .= ', kelompok, waspada_menular';
        }

        return Database::pdo()
            ->query("SELECT {$kolom} FROM `{$tabel}` ORDER BY aktif DESC, nama ASC")
            ->fetchAll();
    }

    /**
     * @return array{total:int,aktif:int,nonaktif:int}
     */
    public static function ringkasan(string $jenis): array
    {
        $tabel = self::tabel($jenis);

        $baris = Database::pdo()
            ->query("SELECT COUNT(*) AS total, COALESCE(SUM(aktif = 1), 0) AS aktif FROM `{$tabel}`")
            ->fetch();

        $total = (int) ($baris['total'] ?? 0);
        $aktif = (int) ($baris['aktif'] ?? 0);

        return [
            'total'    => $total,
            'aktif'    => $aktif,
            'nonaktif' => $total - $aktif,
        ];
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function cari(string $jenis, int $id): ?array
    {
        $tabel = self::tabel($jenis);

        $stmt = Database::pdo()->prepare("SELECT * FROM `{$tabel}` WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);

        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    /**
     * Menambah satu baris master.
     *
     * @return int id baris baru
     * @throws InvalidArgumentException bila nama kosong, terlalu panjang,
     *         atau sudah dipakai.
     */
    public static function tambah(
        string $jenis,
        string $nama,
        ?string $dosis = null,
        ?string $kelompok = null,
        bool $waspadaMenular = false,
        bool $wajibObat = false
    ): int {
        $nama  = self::rapikanNama($nama);
        $tabel = self::tabel($jenis);

        self::pastikanBelumAda($jenis, $nama);
        $dosis    = self::rapikanDosis($jenis, $dosis);
        $kelompok = self::rapikanKelompok($jenis, $kelompok);
        $waspada  = $jenis === 'kategori' && $waspadaMenular ? 1 : 0;
        $wajib    = $jenis === 'tindakan' && $wajibObat ? 1 : 0;

        $pdo = Database::pdo();

        try {
            if (self::punyaDosis($jenis)) {
                $stmt = $pdo->prepare("INSERT INTO `{$tabel}` (nama, dosis) VALUES (?, ?)");
                $stmt->execute([$nama, $dosis]);
            } elseif ($jenis === 'tindakan') {
                $stmt = $pdo->prepare("INSERT INTO `{$tabel}` (nama, wajib_obat) VALUES (?, ?)");
                $stmt->execute([$nama, $wajib]);
            } elseif ($jenis === 'kategori') {
                $stmt = $pdo->prepare("INSERT INTO `{$tabel}` (nama, kelompok, waspada_menular) VALUES (?, ?, ?)");
                $stmt->execute([$nama, $kelompok, $waspada]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO `{$tabel}` (nama) VALUES (?)");
                $stmt->execute([$nama]);
            }
        } catch (PDOException $e) {
            // Bisa saja ada yang menyisipkan nama yang sama di antara
            // pemeriksaan dan penyimpanan. Jangan tampilkan galat SQL mentah.
            if ((string) $e->getCode() === '23000') {
                throw new InvalidArgumentException(self::pesanDuplikat($jenis, $nama));
            }

            throw $e;
        }

        return (int) $pdo->lastInsertId();
    }

    /**
     * Mengubah nama (dan dosis, khusus obat) satu baris master.
     *
     * @throws InvalidArgumentException
     */
    public static function ubah(
        string $jenis,
        int $id,
        string $nama,
        ?string $dosis = null,
        ?string $kelompok = null,
        bool $waspadaMenular = false,
        bool $wajibObat = false
    ): void {
        if (self::cari($jenis, $id) === null) {
            throw new InvalidArgumentException('Data yang ingin diubah tidak ditemukan.');
        }

        $nama  = self::rapikanNama($nama);
        $tabel = self::tabel($jenis);

        self::pastikanBelumAda($jenis, $nama, $id);
        $dosis    = self::rapikanDosis($jenis, $dosis);
        $kelompok = self::rapikanKelompok($jenis, $kelompok);
        $waspada  = $jenis === 'kategori' && $waspadaMenular ? 1 : 0;
        $wajib    = $jenis === 'tindakan' && $wajibObat ? 1 : 0;

        try {
            if (self::punyaDosis($jenis)) {
                $stmt = Database::pdo()->prepare("UPDATE `{$tabel}` SET nama = ?, dosis = ? WHERE id = ?");
                $stmt->execute([$nama, $dosis, $id]);
            } elseif ($jenis === 'tindakan') {
                $stmt = Database::pdo()->prepare("UPDATE `{$tabel}` SET nama = ?, wajib_obat = ? WHERE id = ?");
                $stmt->execute([$nama, $wajib, $id]);
            } elseif ($jenis === 'kategori') {
                $stmt = Database::pdo()->prepare(
                    "UPDATE `{$tabel}` SET nama = ?, kelompok = ?, waspada_menular = ? WHERE id = ?"
                );
                $stmt->execute([$nama, $kelompok, $waspada, $id]);
            } else {
                $stmt = Database::pdo()->prepare("UPDATE `{$tabel}` SET nama = ? WHERE id = ?");
                $stmt->execute([$nama, $id]);
            }
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new InvalidArgumentException(self::pesanDuplikat($jenis, $nama));
            }

            throw $e;
        }
    }

    /**
     * Mengaktifkan atau menonaktifkan satu baris master.
     *
     * @throws InvalidArgumentException
     */
    public static function setAktif(string $jenis, int $id, bool $aktif): void
    {
        if (self::cari($jenis, $id) === null) {
            throw new InvalidArgumentException('Data yang ingin diubah tidak ditemukan.');
        }

        $tabel = self::tabel($jenis);
        $stmt  = Database::pdo()->prepare("UPDATE `{$tabel}` SET aktif = ? WHERE id = ?");
        $stmt->execute([$aktif ? 1 : 0, $id]);
    }

    /**
     * Merapikan nama: spasi berlebih dibuang, lalu divalidasi.
     *
     * @throws InvalidArgumentException
     */
    private static function rapikanNama(string $nama): string
    {
        $nama = (string) preg_replace('/\s+/u', ' ', trim($nama));

        if ($nama === '') {
            throw new InvalidArgumentException('Nama wajib diisi.');
        }

        if (mb_strlen($nama) > 120) {
            throw new InvalidArgumentException('Nama terlalu panjang (maksimal 120 karakter).');
        }

        return $nama;
    }

    /**
     * Dosis hanya bermakna untuk obat. Selain itu selalu null.
     *
     * @throws InvalidArgumentException
     */
    private static function rapikanDosis(string $jenis, ?string $dosis): ?string
    {
        if (!self::punyaDosis($jenis)) {
            return null;
        }

        $dosis = (string) preg_replace('/\s+/u', ' ', trim((string) $dosis));

        if ($dosis === '') {
            return null;
        }

        if (mb_strlen($dosis) > 100) {
            throw new InvalidArgumentException('Dosis terlalu panjang (maksimal 100 karakter).');
        }

        return $dosis;
    }

    /**
     * Kelompok hanya bermakna untuk kategori. Nilai kosong jatuh ke "Lain";
     * nilai di luar daftar ditolak supaya ejaan tidak bercabang.
     *
     * @throws InvalidArgumentException
     */
    private static function rapikanKelompok(string $jenis, ?string $kelompok): ?string
    {
        if ($jenis !== 'kategori') {
            return null;
        }

        $kelompok = (string) preg_replace('/\s+/u', ' ', trim((string) $kelompok));

        if ($kelompok === '') {
            return 'Lain';
        }

        if (!in_array($kelompok, self::KELOMPOK, true)) {
            throw new InvalidArgumentException('Kelompok keluhan tidak dikenal. Pilih dari daftar yang tersedia.');
        }

        return $kelompok;
    }

    /**
     * Memastikan nama belum dipakai baris lain.
     *
     * @throws InvalidArgumentException
     */
    private static function pastikanBelumAda(string $jenis, string $nama, ?int $kecualiId = null): void
    {
        $tabel = self::tabel($jenis);
        $sql   = "SELECT id, aktif FROM `{$tabel}` WHERE LOWER(nama) = LOWER(?)";
        $isi   = [$nama];

        if ($kecualiId !== null) {
            $sql  .= ' AND id <> ?';
            $isi[] = $kecualiId;
        }

        $sql .= ' LIMIT 1';

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($isi);

        $ada = $stmt->fetch();

        if ($ada === false) {
            return;
        }

        $pesan = self::pesanDuplikat($jenis, $nama);

        // Baris nonaktif bukan jalan buntu: pengguna bisa mengaktifkannya
        // kembali dari tabel, jadi sebutkan langkah itu.
        if ((int) $ada['aktif'] !== 1) {
            $pesan .= ' Baris itu sedang nonaktif; aktifkan kembali lewat tombol di tabel.';
        }

        throw new InvalidArgumentException($pesan);
    }

    private static function pesanDuplikat(string $jenis, string $nama): string
    {
        return 'Nama "' . $nama . '" sudah ada di daftar ' . self::label($jenis)
            . '. Gunakan entri yang sudah ada.';
    }

    /** Nama tabel yang sah untuk jenis master. */
    private static function tabel(string $jenis): string
    {
        if (!self::jenisValid($jenis)) {
            throw new InvalidArgumentException('Jenis master tidak dikenal: ' . $jenis);
        }

        return self::TABEL[$jenis];
    }
}
