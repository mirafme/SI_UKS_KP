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
 *   * Semua kueri memakai prepared statement.
 */
final class Layanan
{
    /** Status tindak lanjut yang sah. */
    public const STATUS = ['di_uks', 'di_kamar', 'dirujuk'];

    /** Rentang suhu tubuh yang diterima (derajat Celsius). */
    public const SUHU_MIN = 34.0;
    public const SUHU_MAX = 42.0;

    /** Jenis master yang boleh ditambah-cepat dari form. */
    public const JENIS_CEPAT = ['obat', 'tindakan', 'kategori'];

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
     * @return array{siswa_id:?int,tanggal_layanan:?string,keluhan:string,kategori_keluhan_id:?int,suhu:?float,suhu_input:string,status:string,keterangan:string,tindakan:list<int>,obat:array<int,?string>}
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
     *
     * @return array<string,string> pesan galat per field (kosong bila lolos)
     */
    public static function validasi(array $bersih, bool $periksaSiswa = true, ?int $kategoriMelekat = null): array
    {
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
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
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

            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();

            throw $e;
        }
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
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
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

            self::simpanRelasi($id, $bersih);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();

            throw $e;
        }
    }

    /**
     * Membatalkan (void) sebuah catatan. Catatan tetap ada supaya riwayat
     * kesehatan jujur: pernah dicatat, lalu dibatalkan, beserta alasannya.
     */
    public static function batalkan(int $id, int $oleh, string $alasan): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE layanan
                SET void = 1, alasan_void = ?, void_oleh = ?, void_pada = NOW()
              WHERE id = ? AND void = 0'
        );
        $stmt->execute([$alasan, $oleh, $id]);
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
            } else {
                // Kategori baru dari jalur cepat masuk kelompok "Lain" agar
                // input tetap cepat; Kepala UKS dapat memindahkannya nanti.
                $stmt = $pdo->prepare(
                    "INSERT INTO kategori_keluhan (nama, kelompok, waspada_menular) VALUES (?, 'Lain', 0)"
                );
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
     * Menyimpan baris relasi obat dan tindakan untuk sebuah catatan.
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
