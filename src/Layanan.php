<?php
declare(strict_types=1);

/**
 * Data dan aturan modul Layanan (pencatatan kunjungan UKS).
 *
 * Prinsip yang dipatuhi di sini:
 *   * 1 baris `layanan` = 1 kunjungan. Obat dan tindakan adalah relasi
 *     banyak-ke-banyak, sedangkan kategori keluhan sengaja tunggal supaya
 *     satu kunjungan tidak pernah terhitung dua kali saat direkap.
 *   * Catatan TIDAK pernah dihapus, hanya dibatalkan (`void` + alasan).
 *   * Batas hari dihitung dari `tanggal_layanan`, bukan dari waktu pencatatan
 *     (BR-03). Ada pun tidak ada "tutup hari".
 *   * Aturan koreksi: penulis boleh memperbaiki catatannya sendiri selama
 *     hari layanannya masih hari ini; selain itu hanya Kepala UKS.
 *   * Aturan void mengikuti wewenang yang sama, tetapi dibatasi lagi sebelum
 *     presensi pulang: sesudah pulang, pembatalan menjadi wewenang Kepala UKS.
 *   * Semua kueri memakai prepared statement.
 */
final class Layanan
{
    /** Status tindak lanjut yang sah. */
    public const STATUS = ['di_uks', 'di_kamar', 'dirujuk'];

    /**
     * Hasil akhir penutupan kasus. Ini BUKAN diagnosis dan tidak mengubah
     * `status`; `tuntas` berarti tertangani lalu kembali beraktivitas.
     */
    public const HASIL_AKHIR = ['tuntas', 'membaik', 'dirujuk', 'lainnya'];

    /** Jenis peristiwa kasus yang dicatat otomatis. */
    public const PERISTIWA = ['dibuat', 'status_diubah', 'selesai', 'dibuka_kembali', 'dibatalkan'];

    /** Rentang suhu tubuh yang diterima (derajat Celsius). */
    public const SUHU_MIN = 34.0;
    public const SUHU_MAX = 42.0;

    /** Jenis master yang boleh ditambah-cepat dari form. */
    public const JENIS_CEPAT = ['obat', 'tindakan', 'kategori', 'gejala'];

    // -----------------------------------------------------------------
    // Master
    // -----------------------------------------------------------------

    /**
     * Daftar obat. Bawaannya hanya yang aktif, karena yang nonaktif tidak
     * boleh dipakai lagi tetapi tetap harus bisa ditampilkan pada catatan lama.
     *
     * @return list<array<string,mixed>>
     */
    public static function masterObat(bool $hanyaAktif = true): array
    {
        $sql = 'SELECT id, nama, dosis, aktif FROM obat'
            . ($hanyaAktif ? ' WHERE aktif = 1' : '')
            . ' ORDER BY nama ASC';

        return Database::pdo()->query($sql)->fetchAll();
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function masterTindakan(bool $hanyaAktif = true): array
    {
        $sql = 'SELECT id, nama, aktif, wajib_obat FROM tindakan'
            . ($hanyaAktif ? ' WHERE aktif = 1' : '')
            . ' ORDER BY nama ASC';

        return Database::pdo()->query($sql)->fetchAll();
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function masterKategori(bool $hanyaAktif = true): array
    {
        $sql = 'SELECT id, nama, aktif, kelompok, waspada_menular FROM kategori_keluhan'
            . ($hanyaAktif ? ' WHERE aktif = 1' : '')
            . ' ORDER BY nama ASC';

        return self::urutKategori(Database::pdo()->query($sql)->fetchAll());
    }

    /**
     * Kategori untuk dropdown form layanan.
     *
     * Bawaannya hanya kategori aktif. Saat memperbaiki catatan lama, kategori
     * yang sudah melekat pada catatan itu ikut disertakan walau sudah
     * nonaktif. Tanpa ini, catatan lama bisa kehilangan kategorinya hanya
     * karena master-nya dinonaktifkan, dan riwayatnya berubah diam-diam.
     *
     * @return list<array<string,mixed>>
     */
    public static function masterKategoriForm(?int $layananId = null): array
    {
        $pdo     = Database::pdo();
        $melekat = null;

        if ($layananId !== null && $layananId > 0) {
            $stmt = $pdo->prepare('SELECT kategori_keluhan_id FROM layanan WHERE id = ? LIMIT 1');
            $stmt->execute([$layananId]);
            $nilai = $stmt->fetchColumn();

            $melekat = $nilai === false || $nilai === null ? null : (int) $nilai;
        }

        $sql    = 'SELECT id, nama, aktif, kelompok, waspada_menular FROM kategori_keluhan';
        $params = [];

        if ($melekat !== null) {
            $sql      .= ' WHERE aktif = 1 OR id = ?';
            $params[]  = $melekat;
        } else {
            $sql .= ' WHERE aktif = 1';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return self::urutKategori($stmt->fetchAll());
    }

    /**
     * Daftar gejala. Bawaannya hanya yang aktif.
     *
     * @return list<array<string,mixed>>
     */
    public static function masterGejala(bool $hanyaAktif = true): array
    {
        $sql = 'SELECT id, nama, aktif FROM gejala'
            . ($hanyaAktif ? ' WHERE aktif = 1' : '')
            . ' ORDER BY nama ASC';

        return Database::pdo()->query($sql)->fetchAll();
    }

    /**
     * Gejala untuk checkbox form layanan.
     *
     * Sama seperti kategori: gejala nonaktif hanya ikut bila sudah melekat
     * pada catatan yang sedang diperbaiki, supaya edit catatan lama tidak
     * diam-diam membuang gejala yang sudah tercatat.
     *
     * @return list<array<string,mixed>>
     */
    public static function masterGejalaForm(?int $layananId = null): array
    {
        $pdo     = Database::pdo();
        $melekat = [];

        if ($layananId !== null && $layananId > 0) {
            $stmt = $pdo->prepare('SELECT gejala_id FROM layanan_gejala WHERE layanan_id = ?');
            $stmt->execute([$layananId]);
            $melekat = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        }

        $sql    = 'SELECT id, nama, aktif FROM gejala';
        $params = [];

        if ($melekat !== []) {
            $tanda   = implode(',', array_fill(0, count($melekat), '?'));
            $sql    .= " WHERE aktif = 1 OR id IN ({$tanda})";
            $params  = $melekat;
        } else {
            $sql .= ' WHERE aktif = 1';
        }

        $sql .= ' ORDER BY nama ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Mengurutkan kategori menurut kelompok tetap, lalu nama.
     *
     * @param list<array<string,mixed>> $baris
     * @return list<array<string,mixed>>
     */
    private static function urutKategori(array $baris): array
    {
        usort($baris, static function (array $a, array $b): int {
            $urutan = Master::urutanKelompok(isset($a['kelompok']) ? (string) $a['kelompok'] : null)
                <=> Master::urutanKelompok(isset($b['kelompok']) ? (string) $b['kelompok'] : null);

            return $urutan !== 0
                ? $urutan
                : strcasecmp((string) $a['nama'], (string) $b['nama']);
        });

        return $baris;
    }

    /**
     * Mencari satu baris master berdasarkan id.
     *
     * @return array<string,mixed>|null
     */
    public static function masterById(string $jenis, int $id): ?array
    {
        $tabel = self::tabelMaster($jenis);

        $stmt = Database::pdo()->prepare("SELECT * FROM `{$tabel}` WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);

        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    // -----------------------------------------------------------------
    // Baca
    // -----------------------------------------------------------------

    /**
     * Satu catatan layanan beserta identitas siswanya.
     *
     * @return array<string,mixed>|null
     */
    public static function detail(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT l.*, s.nama AS siswa_nama, s.nisn AS siswa_nisn,
                    s.kelas AS siswa_kelas, s.status AS siswa_status,
                    s.terverifikasi AS siswa_terverifikasi,
                    p.nama AS nama_pencatat, q.nama AS nama_pengubah,
                    v.nama AS nama_pembatal,
                    k.nama AS kategori
               FROM layanan l
               JOIN siswa s ON s.id = l.siswa_id
               JOIN pengguna p ON p.id = l.dicatat_oleh
          LEFT JOIN pengguna q ON q.id = l.diubah_oleh
          LEFT JOIN pengguna v ON v.id = l.void_oleh
          LEFT JOIN kategori_keluhan k ON k.id = l.kategori_keluhan_id
              WHERE l.id = ?
              LIMIT 1'
        );
        $stmt->execute([$id]);

        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    /**
     * Baris obat sebuah catatan, urut nama.
     *
     * @return list<array<string,mixed>>
     */
    public static function obatCatatan(int $layananId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT lo.obat_id, lo.dosis, o.nama
               FROM layanan_obat lo
               JOIN obat o ON o.id = lo.obat_id
              WHERE lo.layanan_id = ?
              ORDER BY o.nama ASC'
        );
        $stmt->execute([$layananId]);

        return $stmt->fetchAll();
    }

    /**
     * Baris tindakan sebuah catatan, urut nama.
     *
     * @return list<array<string,mixed>>
     */
    public static function tindakanCatatan(int $layananId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT lt.tindakan_id, t.nama
               FROM layanan_tindakan lt
               JOIN tindakan t ON t.id = lt.tindakan_id
              WHERE lt.layanan_id = ?
              ORDER BY t.nama ASC'
        );
        $stmt->execute([$layananId]);

        return $stmt->fetchAll();
    }

    /**
     * Baris gejala sebuah catatan, urut nama.
     *
     * @return list<array<string,mixed>>
     */
    public static function gejalaCatatan(int $layananId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT lg.gejala_id, g.nama, g.aktif
               FROM layanan_gejala lg
               JOIN gejala g ON g.id = lg.gejala_id
              WHERE lg.layanan_id = ?
              ORDER BY g.nama ASC'
        );
        $stmt->execute([$layananId]);

        return $stmt->fetchAll();
    }

    /**
     * Seluruh peristiwa sebuah kasus, urut waktu.
     *
     * @return list<array<string,mixed>>
     */
    public static function peristiwa(int $layananId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT p.id, p.jenis, p.dari_status, p.ke_status, p.keterangan,
                    p.terjadi_pada, p.created_at, p.dicatat_oleh,
                    u.nama AS oleh
               FROM layanan_peristiwa p
               JOIN pengguna u ON u.id = p.dicatat_oleh
              WHERE p.layanan_id = ?
              ORDER BY p.terjadi_pada ASC, p.id ASC'
        );
        $stmt->execute([$layananId]);

        return $stmt->fetchAll();
    }

    /**
     * Hasil akhir bawaan dari status tindak lanjut.
     *
     * Ini hanya usulan di form; pengguna boleh menggantinya.
     */
    public static function hasilDefault(string $status): string
    {
        return match ($status) {
            'dirujuk'  => 'dirujuk',
            'di_kamar' => 'membaik',
            default    => 'tuntas',
        };
    }

    // -----------------------------------------------------------------
    // Aturan koreksi
    // -----------------------------------------------------------------

    /**
     * Boleh atau tidak sebuah catatan diubah oleh pengguna tertentu.
     *
     * Kepala UKS selalu boleh. Selain itu hanya penulis catatan itu sendiri,
     * dan hanya selama hari layanannya masih hari ini (BR-03, FR-07).
     */
    public static function bolehUbah(array $layanan, int $penggunaId, bool $kepala): bool
    {
        if ((int) $layanan['void'] === 1) {
            return false;
        }

        if ($kepala) {
            return true;
        }

        return (int) $layanan['dicatat_oleh'] === $penggunaId
            && (string) $layanan['tanggal_layanan'] === date('Y-m-d');
    }

    /**
     * Keterangan singkat kenapa sebuah catatan tidak bisa diubah, atau null
     * bila memang boleh.
     */
    public static function alasanTidakBolehUbah(array $layanan, int $penggunaId, bool $kepala): ?string
    {
        if (self::bolehUbah($layanan, $penggunaId, $kepala)) {
            return null;
        }

        if ((int) $layanan['void'] === 1) {
            return 'Catatan ini sudah dibatalkan, jadi tidak bisa diubah lagi.';
        }

        if ((int) $layanan['dicatat_oleh'] === $penggunaId) {
            return 'Anda hanya dapat memperbaiki catatan Anda sendiri pada hari layanannya. Hari layanan sudah lewat, jadi koreksi harus dilakukan Kepala UKS.';
        }

        return 'Hanya Kepala UKS yang dapat memperbaiki catatan milik pengguna lain.';
    }

    /**
     * Boleh atau tidak sebuah catatan dibatalkan oleh pengguna tertentu.
     *
     * Kepala UKS selalu boleh, kapan saja. Petugas hanya boleh membatalkan
     * catatannya sendiri pada hari layanan, dan hanya sebelum presensi pulang
     * hari itu tercatat. Setelah itu wewenangnya beralih ke Kepala UKS.
     *
     * @param array<string,mixed> $layanan
     */
    public static function bolehVoid(
        array $layanan,
        int $penggunaId,
        bool $kepala,
        ?string $waktu = null
    ): bool {
        if ((int) ($layanan['void'] ?? 0) === 1) {
            return false;
        }

        if ($kepala) {
            return true;
        }

        return (int) ($layanan['dicatat_oleh'] ?? 0) === $penggunaId
            && (string) $layanan['tanggal_layanan'] === self::hariDariWaktu($waktu)
            && !self::sudahPulang($penggunaId, (string) $layanan['tanggal_layanan']);
    }

    /**
     * Alasan singkat kenapa sebuah catatan tidak bisa dibatalkan, atau null
     * bila memang boleh. Dipakai untuk pesan di lapis rute dan di model.
     *
     * @param array<string,mixed> $layanan
     */
    public static function alasanTidakBolehVoid(
        array $layanan,
        int $penggunaId,
        bool $kepala,
        ?string $waktu = null
    ): ?string {
        if (self::bolehVoid($layanan, $penggunaId, $kepala, $waktu)) {
            return null;
        }

        if ((int) ($layanan['void'] ?? 0) === 1) {
            return 'Catatan ini sudah dibatalkan sebelumnya.';
        }

        if ((int) ($layanan['dicatat_oleh'] ?? 0) !== $penggunaId) {
            return 'Petugas UKS hanya dapat membatalkan catatan miliknya sendiri.';
        }

        if ((string) $layanan['tanggal_layanan'] !== self::hariDariWaktu($waktu)) {
            return 'Catatan hari yang sudah lewat hanya dapat dibatalkan Kepala UKS.';
        }

        return 'Catatan ini tidak dapat dibatalkan karena presensi pulang sudah tercatat.';
    }

    /**
     * Boleh atau tidak sebuah catatan dibatalkan dilihat dari id pengguna.
     *
     * Peran dibaca dari basis data, bukan dari sesi, supaya aturan ini tetap
     * berlaku bila dipanggil dari luar rute HTTP.
     */
    public static function bolehVoidOleh(int $layananId, int $penggunaId, ?string $waktu = null): bool
    {
        $data = self::konteksVoid($layananId, $penggunaId);

        if ($data === null) {
            return false;
        }

        return self::bolehVoid(
            $data,
            $penggunaId,
            (string) $data['pengguna_role'] === 'kepala_uks',
            $waktu
        );
    }

    /**
     * Alasan penolakan void berdasarkan id pengguna, atau null bila boleh.
     */
    public static function alasanTidakBolehVoidOleh(
        int $layananId,
        int $penggunaId,
        ?string $waktu = null
    ): ?string {
        $data = self::konteksVoid($layananId, $penggunaId);

        if ($data === null) {
            return 'Catatan layanan tidak ditemukan.';
        }

        return self::alasanTidakBolehVoid(
            $data,
            $penggunaId,
            (string) $data['pengguna_role'] === 'kepala_uks',
            $waktu
        );
    }

    /**
     * Data minimum untuk memutuskan wewenang void sebuah catatan.
     *
     * @return array<string,mixed>|null
     */
    private static function konteksVoid(int $layananId, int $penggunaId): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT l.void, l.dicatat_oleh, l.tanggal_layanan, u.role AS pengguna_role
               FROM layanan l
               JOIN pengguna u ON u.id = ?
              WHERE l.id = ?
              LIMIT 1'
        );
        $stmt->execute([$penggunaId, $layananId]);
        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    /** Tanggal hari ini, atau tanggal dari waktu uji yang diberikan. */
    private static function hariDariWaktu(?string $waktu): string
    {
        if ($waktu === null) {
            return date('Y-m-d');
        }

        return tanggal_valid(substr(trim($waktu), 0, 10)) ?? date('Y-m-d');
    }

    /** Benar bila presensi pulang sudah tercatat untuk pengguna dan tanggal itu. */
    public static function sudahPulang(int $penggunaId, string $tanggal): bool
    {
        $stmt = Database::pdo()->prepare(
            'SELECT jam_pulang FROM presensi_kerja
              WHERE pengguna_id = ? AND tanggal = ?
              LIMIT 1'
        );
        $stmt->execute([$penggunaId, $tanggal]);
        $baris = $stmt->fetch();

        return $baris !== false && $baris['jam_pulang'] !== null;
    }

    // -----------------------------------------------------------------
    // Input
    // -----------------------------------------------------------------

    /**
     * Merapikan masukan mentah dari form menjadi bentuk yang siap divalidasi.
     *
     * Nama field obat memakai indeks baris (`obat[2]`, `dosis[2]`) supaya
     * menghapus satu baris di layar tidak menggeser pasangan obat-dosisnya.
     *
     * @param array<string,mixed> $input
     *
     * @return array{siswa_id:?int,tanggal_layanan:?string,keluhan:string,kategori_keluhan_id:?int,suhu:?float,suhu_input:string,status:string,keterangan:string,tindakan:list<int>,obat:array<int,?string>,gejala:list<int>}
     */
    public static function rapikan(array $input): array
    {
        $siswaId = self::idPositif($input['siswa_id'] ?? null);

        $suhuMentah = trim((string) ($input['suhu'] ?? ''));
        $suhuValid  = preg_match('/\A\d+(?:\.\d+)?\z/', $suhuMentah) === 1;

        $tindakan = [];
        foreach ((array) ($input['tindakan'] ?? []) as $nilai) {
            if ($nilai === null || $nilai === '') {
                continue;
            }

            $id = self::idPositif($nilai) ?? 0;

            if (!in_array($id, $tindakan, true)) {
                $tindakan[] = $id;
            }
        }

        // Obat dikumpulkan sebagai peta id => dosis. Bila obat yang sama
        // terpilih dua kali, yang bertahan adalah dosis yang terisi lebih
        // dulu - tabel penghubung hanya boleh punya satu baris per obat.
        $obat = [];
        foreach ((array) ($input['obat'] ?? []) as $baris => $nilai) {
            if ($nilai === null || $nilai === '') {
                continue;
            }

            $id = self::idPositif($nilai) ?? 0;

            $dosis       = trim((string) (($input['dosis'] ?? [])[$baris] ?? ''));
            $dosis       = $dosis === '' ? null : $dosis;
            $obat[$id]   = $obat[$id] ?? $dosis;
        }

        $kategoriId = self::idPositif($input['kategori_keluhan_id'] ?? null);

        // Gejala opsional dan boleh lebih dari satu. Nilai dikirim sebagai
        // checkbox `gejala[]`, jadi deduplikasi tetap dilakukan di server.
        $gejala = [];
        foreach ((array) ($input['gejala'] ?? []) as $nilai) {
            if ($nilai === null || $nilai === '') {
                continue;
            }

            $id = self::idPositif($nilai) ?? 0;

            if ($id > 0 && !in_array($id, $gejala, true)) {
                $gejala[] = $id;
            }
        }

        return [
            'siswa_id'            => $siswaId,
            'tanggal_layanan'     => tanggal_valid(trim((string) ($input['tanggal_layanan'] ?? ''))),
            'keluhan'             => trim((string) ($input['keluhan'] ?? '')),
            'kategori_keluhan_id' => $kategoriId,
            'suhu'                => $suhuValid ? (float) $suhuMentah : null,
            'suhu_input'          => $suhuMentah,
            'status'              => trim((string) ($input['status'] ?? '')),
            'keterangan'          => trim((string) ($input['keterangan'] ?? '')),
            'tindakan'            => $tindakan,
            'obat'                => $obat,
            'gejala'              => $gejala,
        ];
    }

    /**
     * Memeriksa masukan layanan.
     *
     * Field wajib: siswa, tanggal, suhu, kategori, status, dan minimal satu
     * tindakan. Keluhan dan keterangan tetap opsional.
     *
     * @param array<string,mixed> $bersih hasil rapikan()
     * @param bool $periksaSiswa false saat mengubah catatan, karena siswanya
     *                           sudah menempel dan tidak diubah dari form
     * @param int|null $kategoriMelekat id kategori yang sudah tersimpan pada
     *                           catatan yang sedang diubah. Kategori nonaktif
     *                           hanya boleh dipertahankan bila id-nya sama
     *                           dengan nilai ini; catatan baru selalu null.
     * @param list<int> $gejalaMelekat id gejala yang sudah melekat pada
     *                           catatan yang sedang diubah. Gejala nonaktif
     *                           hanya boleh dipertahankan bila id-nya ada di
     *                           daftar ini.
     *
     * @return array<string,string> pesan galat per field (kosong bila lolos)
     */
    public static function validasi(
        array $bersih,
        bool $periksaSiswa = true,
        ?int $kategoriMelekat = null,
        array $gejalaMelekat = []
    ): array {
        $galat = [];

        if ($periksaSiswa && $bersih['siswa_id'] === null) {
            $galat['siswa_id'] = 'Siswa wajib dipilih.';
        } elseif ($periksaSiswa && Siswa::detail((int) $bersih['siswa_id']) === null) {
            $galat['siswa_id'] = 'Siswa yang dipilih tidak ditemukan.';
        }

        if ($bersih['tanggal_layanan'] === null) {
            $galat['tanggal_layanan'] = 'Tanggal layanan wajib diisi dengan format yang benar.';
        } elseif ($bersih['tanggal_layanan'] > date('Y-m-d')) {
            $galat['tanggal_layanan'] = 'Tanggal layanan tidak boleh di masa depan.';
        }

        if ($bersih['status'] === '') {
            $galat['status'] = 'Status wajib dipilih.';
        } elseif (!in_array($bersih['status'], self::STATUS, true)) {
            $galat['status'] = 'Status tindak lanjut tidak dikenal.';
        }

        if ($bersih['suhu_input'] === '') {
            $galat['suhu'] = 'Suhu tubuh wajib diisi.';
        } elseif (preg_match('/\A\d+(?:\.\d+)?\z/', $bersih['suhu_input']) !== 1) {
            $galat['suhu'] = 'Suhu tubuh harus berupa angka dengan titik desimal, contoh 36.5.';
        } elseif ($bersih['suhu'] < self::SUHU_MIN || $bersih['suhu'] > self::SUHU_MAX) {
            $galat['suhu'] = 'Suhu tubuh harus antara 34.0 sampai 42.0 °C.';
        }

        if ($bersih['kategori_keluhan_id'] === null) {
            $galat['kategori_keluhan_id'] = 'Kategori keluhan wajib dipilih.';
        } else {
            $kategori = self::masterById('kategori', (int) $bersih['kategori_keluhan_id']);

            /*
             | Kategori nonaktif tetap boleh dipertahankan bila itulah kategori
             | yang sudah melekat pada catatan lama. Untuk catatan baru,
             | $kategoriMelekat selalu null sehingga hanya kategori aktif yang
             | lolos. Ini mencegah edit status pada catatan lama memaksa
             | pengguna mengganti kategori dan mengubah riwayat.
             */
            $bolehNonaktif = $kategoriMelekat !== null
                && (int) $bersih['kategori_keluhan_id'] === $kategoriMelekat;

            if ($kategori === null || ((int) $kategori['aktif'] !== 1 && !$bolehNonaktif)) {
                $galat['kategori_keluhan_id'] = 'Kategori keluhan tidak tersedia. Pilih dari daftar aktif.';
            }
        }

        if (mb_strlen($bersih['keluhan']) > 1000) {
            $galat['keluhan'] = 'Keluhan terlalu panjang (maksimal 1000 karakter).';
        }

        if (mb_strlen($bersih['keterangan']) > 1000) {
            $galat['keterangan'] = 'Keterangan terlalu panjang (maksimal 1000 karakter).';
        }

        if ($bersih['tindakan'] === []) {
            $galat['tindakan'] = 'Tindakan wajib dipilih minimal satu.';
        }

        $obatDipilihSebagaiTindakan = false;
        foreach ($bersih['tindakan'] as $id) {
            $tindakan = self::masterById('tindakan', $id);

            if ($tindakan === null || (int) $tindakan['aktif'] !== 1) {
                $galat['tindakan'] = 'Ada tindakan yang tidak tersedia. Pilih dari daftar aktif.';
            } elseif ((int) ($tindakan['wajib_obat'] ?? 0) === 1) {
                $obatDipilihSebagaiTindakan = true;
            }
        }

        foreach (array_keys($bersih['obat']) as $id) {
            $obat = self::masterById('obat', (int) $id);

            if ($obat === null || (int) $obat['aktif'] !== 1) {
                $galat['obat'] = 'Ada obat yang tidak tersedia. Pilih dari daftar aktif.';

                break;
            }
        }

        foreach ($bersih['gejala'] as $id) {
            $gejala = self::masterById('gejala', (int) $id);

            $bolehNonaktif = in_array((int) $id, $gejalaMelekat, true);

            if ($gejala === null || ((int) $gejala['aktif'] !== 1 && !$bolehNonaktif)) {
                $galat['gejala'] = 'Ada gejala yang tidak tersedia. Pilih dari daftar aktif.';

                break;
            }
        }

        if ($obatDipilihSebagaiTindakan && $bersih['obat'] === []) {
            $galat['obat'] = 'Obat wajib dipilih untuk tindakan yang mewajibkan obat.';
        }

        return $galat;
    }

    // -----------------------------------------------------------------
    // Tulis
    // -----------------------------------------------------------------

    /**
     * Menyimpan satu catatan layanan baru beserta relasinya.
     *
     * Dibungkus transaksi: catatan tidak boleh tersimpan setengah jalan
     * (mis. layanan tanpa obatnya).
     *
     * @param array<string,mixed> $bersih hasil rapikan() yang sudah lolos validasi
     */
    public static function simpan(array $bersih, int $oleh): int
    {
        return self::transaksi(static function (PDO $pdo) use ($bersih, $oleh): int {
            /*
             | `kelas_saat_itu` disalin dari kelas siswa pada saat menyimpan,
             | lewat subkueri (bukan diambil lebih dulu ke PHP) supaya nilai
             | yang tersimpan persis apa yang ada di basis data pada detik itu,
             | dan tidak ada celah antara membaca lalu menulis.
             | Subkueri ini menyentuh tabel `siswa`, bukan `layanan`, jadi
             | tidak melanggar aturan MySQL soal memilih dari tabel yang sama.
             */
            $stmt = $pdo->prepare(
                'INSERT INTO layanan
                   (siswa_id, kelas_saat_itu, tanggal_layanan, keluhan,
                    kategori_keluhan_id, suhu, status, keterangan_tindak_lanjut,
                    dicatat_oleh)
                 VALUES (?, (SELECT kelas FROM siswa WHERE id = ?), ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $bersih['siswa_id'],
                $bersih['siswa_id'],
                $bersih['tanggal_layanan'],
                $bersih['keluhan'] === '' ? null : $bersih['keluhan'],
                $bersih['kategori_keluhan_id'],
                $bersih['suhu'],
                $bersih['status'],
                $bersih['keterangan'] === '' ? null : $bersih['keterangan'],
                $oleh,
            ]);

            $id = (int) $pdo->lastInsertId();

            self::simpanRelasi($id, $bersih);
            self::catatPeristiwa($id, 'dibuat', null, (string) $bersih['status'], null, $oleh);

            /*
             | Layanan baru mengubah isi laporan harian petugas. Hook ini
             | berada di dalam transaksi yang sama dengan INSERT layanan,
             | sehingga semua jalur (form baru, halaman siswa, dan jalur
             | lain yang memakai method ini) tercakup.
             */
            LaporanHarian::setelahLayananBaru($oleh, (string) $bersih['tanggal_layanan'], $oleh);

            return $id;
        });
    }

    /**
     * Memperbarui sebuah catatan layanan.
     *
     * Relasi obat/tindakan diganti seluruhnya (bukan ditambah), supaya hasil
     * akhirnya persis seperti yang tampak di form. Baris relasi memang boleh
     * ditulis ulang karena ia hanya penghubung; yang tidak boleh hilang adalah
     * catatan `layanan`-nya sendiri.
     *
     * `kelas_saat_itu` sengaja TIDAK ikut diperbarui. Nilainya tidak bisa
     * dibaca dari form, dan memang harus tetap menggambarkan keadaan saat
     * layanan terjadi - bukan kelas siswa pada saat catatannya diperbaiki.
     *
     * @param array<string,mixed> $bersih hasil rapikan() yang sudah lolos validasi
     */
    public static function perbarui(int $id, array $bersih, int $oleh): void
    {
        self::transaksi(static function (PDO $pdo) use ($id, $bersih, $oleh): void {
            $lama = $pdo->prepare(
                'SELECT status, dicatat_oleh, tanggal_layanan FROM layanan WHERE id = ? LIMIT 1'
            );
            $lama->execute([$id]);
            $lamaData = $lama->fetch();
            $statusLama = is_array($lamaData) ? $lamaData['status'] : null;

            $stmt = $pdo->prepare(
                'UPDATE layanan
                    SET tanggal_layanan = ?, keluhan = ?, kategori_keluhan_id = ?,
                        suhu = ?, status = ?, keterangan_tindak_lanjut = ?,
                        diubah_oleh = ?
                  WHERE id = ?'
            );
            $stmt->execute([
                $bersih['tanggal_layanan'],
                $bersih['keluhan'] === '' ? null : $bersih['keluhan'],
                $bersih['kategori_keluhan_id'],
                $bersih['suhu'],
                $bersih['status'],
                $bersih['keterangan'] === '' ? null : $bersih['keterangan'],
                $oleh,
                $id,
            ]);

            $pdo->prepare('DELETE FROM layanan_obat WHERE layanan_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM layanan_tindakan WHERE layanan_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM layanan_gejala WHERE layanan_id = ?')->execute([$id]);

            self::simpanRelasi($id, $bersih);

            if ($statusLama !== null && (string) $statusLama !== (string) $bersih['status']) {
                self::catatPeristiwa(
                    $id,
                    'status_diubah',
                    (string) $statusLama,
                    (string) $bersih['status'],
                    null,
                    $oleh
                );
            }

            /*
             | Perbaikan oleh petugas pada hari layanan yang sama mengubah
             | isi laporan, jadi laporan submitted kembali ke draf. Void dan
             | tindakan Kepala UKS sengaja TIDAK memicu aturan ini.
             */
            if (is_array($lamaData)) {
                LaporanHarian::setelahLayananDiubah(
                    (int) $lamaData['dicatat_oleh'],
                    (string) $lamaData['tanggal_layanan'],
                    (string) $bersih['tanggal_layanan'],
                    $oleh
                );
            }
        });
    }

    /**
     * Membatalkan (void) sebuah catatan. Catatan tetap ada supaya riwayat
     * kesehatan jujur: pernah dicatat, lalu dibatalkan, beserta alasannya.
     *
     * Wewenang ditegakkan di sini, bukan hanya di rute: Kepala UKS kapan saja,
     * petugas hanya pada catatannya sendiri, hari ini, sebelum pulang.
     *
     * @throws InvalidArgumentException
     */
    public static function batalkan(int $id, int $oleh, string $alasan, ?string $waktu = null): void
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        }

        if (mb_strlen($alasan) > 255) {
            throw new InvalidArgumentException('Alasan pembatalan terlalu panjang (maksimal 255 karakter).');
        }

        self::transaksi(static function (PDO $pdo) use ($id, $oleh, $alasan, $waktu): void {
            $cari = $pdo->prepare(
                'SELECT status, void, dicatat_oleh, tanggal_layanan
                   FROM layanan
                  WHERE id = ?
                  LIMIT 1'
            );
            $cari->execute([$id]);
            $baris = $cari->fetch();

            if ($baris === false) {
                throw new InvalidArgumentException('Catatan layanan tidak ditemukan.');
            }

            if ((int) $baris['void'] === 1) {
                return;
            }

            $peran = $pdo->prepare('SELECT role FROM pengguna WHERE id = ? LIMIT 1');
            $peran->execute([$oleh]);
            $role = $peran->fetchColumn();
            $kepala = is_string($role) && $role === 'kepala_uks';

            if (!self::bolehVoid($baris, $oleh, $kepala, $waktu)) {
                throw new InvalidArgumentException(
                    self::alasanTidakBolehVoid($baris, $oleh, $kepala, $waktu)
                    ?? 'Catatan ini tidak dapat dibatalkan.'
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE layanan
                    SET void = 1, alasan_void = ?, void_oleh = ?, void_pada = NOW()
                  WHERE id = ? AND void = 0'
            );
            $stmt->execute([$alasan, $oleh, $id]);

            if ($stmt->rowCount() > 0) {
                self::catatPeristiwa(
                    $id,
                    'dibatalkan',
                    (string) $baris['status'],
                    null,
                    $alasan,
                    $oleh
                );

                /*
                 * Void oleh petugas sebelum pulang mengubah isi laporan yang
                 * baru saja disubmit, jadi laporannya kembali ke draf. Hook
                 * ini sendiri yang memeriksa kembali wewenang dan pulang;
                 * void Kepala sengaja tidak memicu draf.
                 */
                LaporanHarian::setelahLayananDibatalkan(
                    (int) $baris['dicatat_oleh'],
                    (string) $baris['tanggal_layanan'],
                    $oleh,
                    $alasan
                );
            }
        });
    }

    /**
     * Menutup kasus tanpa mengubah `status` maupun `tanggal_layanan`.
     *
     * Boleh dilakukan semua pengguna yang sudah masuk. `$hasilAkhir` kosong
     * berarti memakai usulan dari status saat ini. Menutup kasus yang sudah
     * ditutup atau sudah dibatalkan ditolak supaya tidak ada dua penutupan.
     *
     * @throws InvalidArgumentException
     */
    public static function tutup(int $id, int $oleh, string $hasilAkhir = '', string $keterangan = ''): void
    {
        $hasilAkhir = trim($hasilAkhir);
        $keterangan = trim($keterangan);

        if (mb_strlen($keterangan) > 255) {
            throw new InvalidArgumentException('Keterangan penutupan terlalu panjang (maksimal 255 karakter).');
        }

        self::transaksi(static function (PDO $pdo) use ($id, $oleh, $hasilAkhir, $keterangan): void {
            $cari = $pdo->prepare('SELECT status, void, selesai_pada FROM layanan WHERE id = ? LIMIT 1');
            $cari->execute([$id]);
            $baris = $cari->fetch();

            if ($baris === false) {
                throw new InvalidArgumentException('Catatan layanan tidak ditemukan.');
            }

            if ((int) $baris['void'] === 1) {
                throw new InvalidArgumentException('Catatan yang sudah dibatalkan tidak dapat ditutup.');
            }

            if ($baris['selesai_pada'] !== null) {
                throw new InvalidArgumentException('Kasus ini sudah ditutup sebelumnya.');
            }

            $hasil = $hasilAkhir === '' ? self::hasilDefault((string) $baris['status']) : $hasilAkhir;

            if (!in_array($hasil, self::HASIL_AKHIR, true)) {
                throw new InvalidArgumentException('Hasil akhir tidak dikenal.');
            }

            $stmt = $pdo->prepare(
                'UPDATE layanan
                    SET hasil_akhir = ?, selesai_pada = NOW(), ditutup_oleh = ?
                  WHERE id = ? AND void = 0 AND selesai_pada IS NULL'
            );
            $stmt->execute([$hasil, $oleh, $id]);

            if ($stmt->rowCount() === 0) {
                throw new InvalidArgumentException('Kasus ini sudah ditutup sebelumnya.');
            }

            $pesan = 'Hasil akhir: ' . $hasil;

            if ($keterangan !== '') {
                $pesan .= ' - ' . $keterangan;
            }

            self::catatPeristiwa(
                $id,
                'selesai',
                (string) $baris['status'],
                (string) $baris['status'],
                $pesan,
                $oleh
            );
        });
    }

    /**
     * Membuka kembali kasus yang sudah ditutup. Wewenang Kepala UKS dijaga
     * di lapis rute; method ini hanya memastikan keadaannya masuk akal.
     *
     * @throws InvalidArgumentException
     */
    public static function buka(int $id, int $oleh): void
    {
        self::transaksi(static function (PDO $pdo) use ($id, $oleh): void {
            $cari = $pdo->prepare('SELECT status, void, selesai_pada FROM layanan WHERE id = ? LIMIT 1');
            $cari->execute([$id]);
            $baris = $cari->fetch();

            if ($baris === false) {
                throw new InvalidArgumentException('Catatan layanan tidak ditemukan.');
            }

            if ((int) $baris['void'] === 1) {
                throw new InvalidArgumentException('Catatan yang sudah dibatalkan tidak dapat dibuka kembali.');
            }

            if ($baris['selesai_pada'] === null) {
                throw new InvalidArgumentException('Kasus ini memang belum ditutup.');
            }

            $stmt = $pdo->prepare(
                'UPDATE layanan
                    SET hasil_akhir = NULL, selesai_pada = NULL, ditutup_oleh = NULL
                  WHERE id = ? AND void = 0 AND selesai_pada IS NOT NULL'
            );
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                throw new InvalidArgumentException('Kasus ini memang belum ditutup.');
            }

            self::catatPeristiwa(
                $id,
                'dibuka_kembali',
                (string) $baris['status'],
                (string) $baris['status'],
                'Kasus dibuka kembali',
                $oleh
            );
        });
    }

    // -----------------------------------------------------------------
    // Tambah cepat master (dipakai dari form layanan)
    // -----------------------------------------------------------------

    /**
     * Menambahkan satu entri master dengan cepat, atau mengembalikan yang
     * sudah ada bila namanya sama (tanpa membedakan huruf besar/kecil).
     *
     * Nama master bersifat UNIQUE, jadi pencarian lebih dulu mencegah entri
     * kembar seperti "Paracetamol" dan "paracetamol".
     *
     * @return array{
     *     id:int,
     *     nama:string,
     *     dosis:?string,
     *     wajib_obat:int,
     *     kelompok:string,
     *     waspada_menular:int,
     *     baru:bool
     * }
     */
    public static function tambahCepat(string $jenis, string $nama, ?string $dosis = null): array
    {
        $nama = (string) preg_replace('/\s+/u', ' ', trim($nama));

        if ($nama === '') {
            throw new InvalidArgumentException('Nama tidak boleh kosong.');
        }

        if (mb_strlen($nama) > 120) {
            throw new InvalidArgumentException('Nama terlalu panjang (maksimal 120 karakter).');
        }

        $pdo   = Database::pdo();
        $tabel = self::tabelMaster($jenis);

        $cari = $pdo->prepare("SELECT * FROM `{$tabel}` WHERE LOWER(nama) = LOWER(?) LIMIT 1");
        $cari->execute([$nama]);
        $ada = $cari->fetch();

        if ($ada !== false) {
            // Bila sebelumnya nonaktif, hidupkan lagi supaya bisa dipakai.
            if ((int) $ada['aktif'] !== 1) {
                $pdo->prepare("UPDATE `{$tabel}` SET aktif = 1 WHERE id = ?")->execute([(int) $ada['id']]);
            }

            return self::hasilCepat($ada, false);
        }

        $dosis      = $jenis === 'obat' && $dosis !== null && trim($dosis) !== '' ? trim($dosis) : null;
        $wajibObat  = 0;
        $kelompok   = 'Lain';
        $waspada    = 0;

        try {
            if ($jenis === 'obat') {
                $stmt = $pdo->prepare('INSERT INTO obat (nama, dosis) VALUES (?, ?)');
                $stmt->execute([$nama, $dosis]);
            } elseif ($jenis === 'tindakan') {
                // Tindakan baru tidak otomatis mewajibkan obat; Kepala UKS
                // dapat mengubahnya lewat halaman Master.
                $stmt = $pdo->prepare('INSERT INTO tindakan (nama, wajib_obat) VALUES (?, 0)');
                $stmt->execute([$nama]);
            } elseif ($jenis === 'kategori') {
                // Kategori baru dari jalur cepat masuk kelompok "Lain" agar
                // input tetap cepat; Kepala UKS dapat memindahkannya nanti.
                $stmt = $pdo->prepare(
                    "INSERT INTO kategori_keluhan (nama, kelompok, waspada_menular) VALUES (?, 'Lain', 0)"
                );
                $stmt->execute([$nama]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO gejala (nama) VALUES (?)');
                $stmt->execute([$nama]);
            }

            $id = (int) $pdo->lastInsertId();
        } catch (PDOException $e) {
            // Bisa saja ada yang menyisipkan nama yang sama di antara
            // pemeriksaan dan penyimpanan. Ambil saja baris yang sudah ada.
            if ((string) $e->getCode() !== '23000') {
                throw $e;
            }

            $cari->execute([$nama]);
            $ada = $cari->fetch();

            if ($ada === false) {
                throw $e;
            }

            return self::hasilCepat($ada, false);
        }

        return [
            'id'              => $id,
            'nama'            => $nama,
            'dosis'           => $dosis,
            'wajib_obat'      => $wajibObat,
            'kelompok'        => $kelompok,
            'waspada_menular' => $waspada,
            'baru'            => true,
        ];
    }

    /**
     * Bentuk jawaban tambah-cepat dari satu baris master.
     *
     * @param array<string,mixed> $baris
     * @return array{
     *     id:int,
     *     nama:string,
     *     dosis:?string,
     *     wajib_obat:int,
     *     kelompok:string,
     *     waspada_menular:int,
     *     baru:bool
     * }
     */
    private static function hasilCepat(array $baris, bool $baru): array
    {
        return [
            'id'              => (int) $baris['id'],
            'nama'            => (string) $baris['nama'],
            'dosis'           => isset($baris['dosis']) && $baris['dosis'] !== null ? (string) $baris['dosis'] : null,
            'wajib_obat'      => (int) ($baris['wajib_obat'] ?? 0),
            'kelompok'        => (string) ($baris['kelompok'] ?? 'Lain'),
            'waspada_menular' => (int) ($baris['waspada_menular'] ?? 0),
            'baru'            => $baru,
        ];
    }

    // -----------------------------------------------------------------
    // Dalaman
    // -----------------------------------------------------------------

    /**
     * Menjalankan pekerjaan tulis dalam transaksi.
     *
     * Bila pemanggil sudah membuka transaksi (mis. pengujian), transaksi
     * milik pemanggil dipakai apa adanya; method ini tidak melakukan commit
     * atau rollback di tengahnya. Di aplikasi biasa, method ini yang membuka
     * dan menutup transaksi.
     *
     * @template T
     * @param callable(PDO):T $kerja
     * @return T
     */
    private static function transaksi(callable $kerja): mixed
    {
        $pdo   = Database::pdo();
        $milik = !$pdo->inTransaction();

        if ($milik) {
            $pdo->beginTransaction();
        }

        try {
            $hasil = $kerja($pdo);

            if ($milik) {
                $pdo->commit();
            }

            return $hasil;
        } catch (Throwable $e) {
            if ($milik && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Mencatat satu peristiwa kasus. Append-only: tidak ada update/hapus.
     */
    private static function catatPeristiwa(
        int $layananId,
        string $jenis,
        ?string $dariStatus,
        ?string $keStatus,
        ?string $keterangan,
        int $oleh
    ): void {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO layanan_peristiwa
                (layanan_id, jenis, dari_status, ke_status, keterangan, dicatat_oleh, terjadi_pada)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$layananId, $jenis, $dariStatus, $keStatus, $keterangan, $oleh]);
    }

    /**
     * Menyimpan baris relasi obat, tindakan, dan gejala untuk sebuah catatan.
     *
     * @param array<string,mixed> $bersih
     */
    private static function simpanRelasi(int $layananId, array $bersih): void
    {
        $pdo = Database::pdo();

        if ($bersih['obat'] !== []) {
            $stmt = $pdo->prepare(
                'INSERT INTO layanan_obat (layanan_id, obat_id, dosis) VALUES (?, ?, ?)'
            );

            foreach ($bersih['obat'] as $obatId => $dosis) {
                $stmt->execute([$layananId, (int) $obatId, $dosis]);
            }
        }

        if ($bersih['tindakan'] !== []) {
            $stmt = $pdo->prepare(
                'INSERT INTO layanan_tindakan (layanan_id, tindakan_id) VALUES (?, ?)'
            );

            foreach ($bersih['tindakan'] as $tindakanId) {
                $stmt->execute([$layananId, $tindakanId]);
            }
        }

        if (($bersih['gejala'] ?? []) !== []) {
            $stmt = $pdo->prepare(
                'INSERT INTO layanan_gejala (layanan_id, gejala_id) VALUES (?, ?)'
            );

            foreach ($bersih['gejala'] as $gejalaId) {
                $stmt->execute([$layananId, (int) $gejalaId]);
            }
        }
    }

    /** Nama tabel master yang sah untuk `tambahCepat()`. */
    private static function tabelMaster(string $jenis): string
    {
        if (!in_array($jenis, self::JENIS_CEPAT, true)) {
            throw new InvalidArgumentException('Jenis master tidak dikenal: ' . $jenis);
        }

        return $jenis === 'kategori' ? 'kategori_keluhan' : $jenis;
    }

    private static function idPositif(mixed $nilai): ?int
    {
        if (!is_int($nilai) && !is_string($nilai)) {
            return null;
        }

        $teks = trim((string) $nilai);

        if (preg_match('/\A\d+\z/', $teks) !== 1) {
            return null;
        }

        $id = (int) $teks;

        return $id > 0 ? $id : null;
    }
}
