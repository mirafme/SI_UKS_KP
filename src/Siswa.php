<?php
declare(strict_types=1);

/**
 * Data dan aturan modul Siswa.
 *
 * Prinsip yang dipatuhi di sini:
 *   * Siswa TIDAK pernah dihapus, hanya diubah statusnya (aktif/lulus/pindah/
 *     nonaktif). Riwayatnya tetap utuh.
 *   * NISN adalah kunci bisnis: unik, boleh kosong untuk entri cepat. Nilai
 *     kosong ditulis NULL, bukan string kosong, supaya batasan UNIQUE tidak
 *     bentrok saat ada lebih dari satu siswa tanpa NISN.
 *   * Entri cepat (nama + kelas saja) ditandai `terverifikasi = 0` dan
 *     direkonsiliasi manual oleh Kepala UKS. Aplikasi TIDAK menggabungkan
 *     otomatis, karena nama kembar mungkin saja dua orang berbeda.
 */
final class Siswa
{
    /** Jumlah baris per halaman pada daftar siswa. */
    public const PER_HALAMAN = 20;

    /** Status keaktifan yang sah. */
    public const STATUS = ['aktif', 'lulus', 'pindah', 'nonaktif'];

    /**
     * Daftar siswa dengan pencarian, penyaringan, dan halaman.
     *
     * @param array{q?:string,kelas?:string,status?:string,verifikasi?:string} $filter
     *
     * @return array{
     *     baris: list<array<string,mixed>>,
     *     total: int,
     *     halaman: int,
     *     total_halaman: int,
     *     per_hal: int
     * }
     */
    public static function daftar(array $filter, int $halaman = 1): array
    {
        [$where, $params] = self::saringan($filter);

        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $total = self::scalar('SELECT COUNT(*) FROM siswa s' . $sqlWhere, $params);

        $perHal       = self::PER_HALAMAN;
        $totalHalaman = max(1, (int) ceil($total / $perHal));
        $halaman      = max(1, min($totalHalaman, $halaman));
        $offset       = ($halaman - 1) * $perHal;

        $sql = 'SELECT s.id, s.nisn, s.nama, s.kelas, s.status, s.terverifikasi,
                       s.created_at,
                       (SELECT COUNT(*) FROM layanan l
                         WHERE l.siswa_id = s.id AND l.void = 0) AS jumlah_layanan,
                       (SELECT MAX(l.tanggal_layanan) FROM layanan l
                         WHERE l.siswa_id = s.id AND l.void = 0) AS terakhir
                  FROM siswa s'
            . $sqlWhere
            . ' ORDER BY s.kelas ASC, s.nama ASC'
            . ' LIMIT ' . $perHal . ' OFFSET ' . $offset;

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);

        return [
            'baris'         => $stmt->fetchAll(),
            'total'         => $total,
            'halaman'       => $halaman,
            'total_halaman' => $totalHalaman,
            'per_hal'       => $perHal,
        ];
    }

    /**
     * Satu siswa, atau null bila tidak ada.
     *
     * @return array<string,mixed>|null
     */
    public static function detail(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT s.id, s.nisn, s.nama, s.kelas, s.status, s.terverifikasi,
                    s.created_at, s.updated_at,
                    (SELECT COUNT(*) FROM layanan l
                      WHERE l.siswa_id = s.id AND l.void = 0) AS jumlah_layanan,
                    (SELECT MAX(l.tanggal_layanan) FROM layanan l
                      WHERE l.siswa_id = s.id AND l.void = 0) AS terakhir
               FROM siswa s
              WHERE s.id = ?
              LIMIT 1'
        );
        $stmt->execute([$id]);

        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    /**
     * Riwayat layanan seorang siswa, urut kronologis terbaru lebih dahulu.
     *
     * Layanan yang dibatalkan (void) tetap ditampilkan dengan penanda, karena
     * riwayat kesehatan harus jujur: pernah dicatat, lalu dibatalkan, dan
     * alasannya tersimpan.
     *
     * @return list<array<string,mixed>>
     */
    public static function riwayat(int $siswaId): array
    {
        $pdo  = Database::pdo();
        $stmt = $pdo->prepare(
            'SELECT l.id, l.tanggal_layanan, l.keluhan, l.suhu, l.status,
                    l.hasil_akhir, l.selesai_pada,
                    l.keterangan_tindak_lanjut, l.void, l.alasan_void,
                    l.created_at, l.dicatat_oleh AS pencatat_id,
                    p.nama AS dicatat_oleh,
                    q.nama AS diubah_oleh,
                    r.nama AS ditutup_oleh,
                    k.nama AS kategori,
                    (SELECT GROUP_CONCAT(o.nama ORDER BY o.nama SEPARATOR ", ")
                       FROM layanan_obat lo
                       JOIN obat o ON o.id = lo.obat_id
                      WHERE lo.layanan_id = l.id) AS obat,
                    (SELECT GROUP_CONCAT(t.nama ORDER BY t.nama SEPARATOR ", ")
                       FROM layanan_tindakan lt
                       JOIN tindakan t ON t.id = lt.tindakan_id
                      WHERE lt.layanan_id = l.id) AS tindakan,
                    (SELECT GROUP_CONCAT(g.nama ORDER BY g.nama SEPARATOR ", ")
                       FROM layanan_gejala lg
                       JOIN gejala g ON g.id = lg.gejala_id
                      WHERE lg.layanan_id = l.id) AS gejala
               FROM layanan l
               JOIN pengguna p ON p.id = l.dicatat_oleh
          LEFT JOIN pengguna q ON q.id = l.diubah_oleh
          LEFT JOIN pengguna r ON r.id = l.ditutup_oleh
          LEFT JOIN kategori_keluhan k ON k.id = l.kategori_keluhan_id
              WHERE l.siswa_id = ?
              ORDER BY l.tanggal_layanan DESC, l.created_at DESC, l.id DESC'
        );
        $stmt->execute([$siswaId]);

        $baris = $stmt->fetchAll();

        if ($baris === []) {
            return [];
        }

        // Peristiwa diambil sekali untuk semua baris, bukan satu kueri per
        // baris, supaya riwayat tetap ringan saat catatannya banyak.
        $ids  = array_map(static fn (array $r): int => (int) $r['id'], $baris);
        $tanda = implode(',', array_fill(0, count($ids), '?'));
        $stmtPeristiwa = $pdo->prepare(
            "SELECT p.layanan_id, p.jenis, p.dari_status, p.ke_status,
                    p.keterangan, p.terjadi_pada, u.nama AS oleh
               FROM layanan_peristiwa p
               JOIN pengguna u ON u.id = p.dicatat_oleh
              WHERE p.layanan_id IN ({$tanda})
              ORDER BY p.terjadi_pada ASC, p.id ASC"
        );
        $stmtPeristiwa->execute($ids);

        $peristiwa = [];
        foreach ($stmtPeristiwa->fetchAll() as $p) {
            $peristiwa[(int) $p['layanan_id']][] = $p;
        }

        foreach ($baris as &$r) {
            $r['peristiwa'] = $peristiwa[(int) $r['id']] ?? [];
        }
        unset($r);

        return $baris;
    }

    /**
     * Daftar kelas yang benar-benar ada, untuk pilihan penyaringan.
     *
     * @return list<string>
     */
    public static function kelasTersedia(): array
    {
        $stmt = Database::pdo()->query('SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC');

        return array_map(static fn (array $r): string => (string) $r['kelas'], $stmt->fetchAll());
    }

    /**
     * Hitungan ringkas untuk kartu di atas daftar.
     *
     * `sudah` dan `belum` dihitung dari SELURUH siswa (tanpa melihat status
     * keaktifan), karena itu memang ukuran pekerjaan rekonsiliasi: seorang
     * siswa nonaktif yang belum diverifikasi tetap perlu dicocokkan.
     *
     * @return array{total:int,aktif:int,belum:int,sudah:int,nonaktif:int}
     */
    public static function ringkasan(): array
    {
        return [
            'total'    => self::scalar('SELECT COUNT(*) FROM siswa'),
            'aktif'    => self::scalar('SELECT COUNT(*) FROM siswa WHERE status = ?', ['aktif']),
            'belum'    => self::scalar('SELECT COUNT(*) FROM siswa WHERE terverifikasi = 0'),
            'sudah'    => self::scalar('SELECT COUNT(*) FROM siswa WHERE terverifikasi = 1'),
            'nonaktif' => self::scalar(
                'SELECT COUNT(*) FROM siswa WHERE status IN (?, ?, ?)',
                ['lulus', 'pindah', 'nonaktif']
            ),
        ];
    }

    /**
     * Menambahkan siswa baru.
     *
     * Dipakai baik oleh entri cepat (nama + kelas, tanpa NISN, belum
     * terverifikasi) maupun oleh Kepala UKS yang mengisi data lengkap.
     *
     * @param array{nama:string,kelas:string,nisn:?string,status?:string,terverifikasi?:bool} $data
     */
    public static function tambah(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO siswa (nisn, nama, kelas, status, terverifikasi)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['nisn'],
            $data['nama'],
            $data['kelas'],
            $data['status'] ?? 'aktif',
            !empty($data['terverifikasi']) ? 1 : 0,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    /**
     * Memperbarui data pokok siswa.
     *
     * `nisn` sengaja TIDAK ikut diperbarui di sini. NISN adalah kunci bisnis
     * (BR-05): sekali terisi, nilainya tidak boleh berubah diam-diam. Sebelum
     * ini form "Perbaiki data siswa" tidak mengirim field NISN sama sekali,
     * sehingga setiap penyimpanan mengosongkan NISN yang sudah ada - satu
     * NISN nyata sempat hilang karena itu.
     *
     * Jalur terkontrol untuk mengisi/mengoreksi NISN tetap ada, yaitu
     * `verifikasi()` (rekonsiliasi oleh Kepala UKS) dan jalur impor daftar
     * resmi. Jadi di sini cukup nama, kelas, dan status.
     *
     * @param array{nama:string,kelas:string,status:string} $data
     */
    public static function perbarui(int $id, array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE siswa SET nama = ?, kelas = ?, status = ? WHERE id = ?'
        );
        $stmt->execute([$data['nama'], $data['kelas'], $data['status'], $id]);
    }

    /**
     * Menandai siswa terverifikasi sekaligus (opsional) mengisi NISN-nya.
     *
     * Inilah langkah rekonsiliasi: entri cepat dicocokkan manual oleh Kepala
     * UKS dengan daftar resmi, lalu ditandai sah.
     */
    public static function verifikasi(int $id, ?string $nisn): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE siswa SET terverifikasi = 1, nisn = COALESCE(?, nisn) WHERE id = ?'
        );
        $stmt->execute([$nisn, $id]);
    }

    /** Mengubah status keaktifan siswa. */
    public static function ubahStatus(int $id, string $status): void
    {
        if (!in_array($status, self::STATUS, true)) {
            throw new InvalidArgumentException('Status siswa tidak dikenal: ' . $status);
        }

        $stmt = Database::pdo()->prepare('UPDATE siswa SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
    }

    /**
     * Merapikan masukan mentah dari form.
     *
     * NISN yang kosong diubah menjadi NULL (bukan ""), karena banyak nilai
     * NULL diizinkan pada kolom UNIQUE, sedangkan "" hanya boleh satu.
     *
     * @param array<string,mixed> $input
     *
     * @return array{nama:string,kelas:string,nisn:?string}
     */
    public static function rapikan(array $input): array
    {
        $nama  = trim((string) ($input['nama'] ?? ''));
        $kelas = strtoupper(trim((string) ($input['kelas'] ?? '')));
        $nisn  = trim((string) ($input['nisn'] ?? ''));

        return [
            'nama'  => (string) preg_replace('/\s+/u', ' ', $nama),
            'kelas' => (string) preg_replace('/\s+/u', '', $kelas),
            'nisn'  => $nisn === '' ? null : $nisn,
        ];
    }

    /**
     * Memeriksa masukan siswa.
     *
     * @param array{nama:string,kelas:string,nisn:?string} $bersih
     * @param int|null $idKecuali Abaikan siswa ini saat memeriksa keunikan NISN
     *
     * @return array<string,string> pesan galat per field (kosong bila lolos)
     */
    public static function validasi(array $bersih, ?int $idKecuali = null): array
    {
        $galat = [];

        if ($bersih['nama'] === '') {
            $galat['nama'] = 'Nama siswa wajib diisi.';
        } elseif (mb_strlen($bersih['nama']) < 3) {
            $galat['nama'] = 'Nama siswa terlalu pendek.';
        } elseif (mb_strlen($bersih['nama']) > 120) {
            $galat['nama'] = 'Nama siswa terlalu panjang (maksimal 120 karakter).';
        }

        if ($bersih['kelas'] === '') {
            $galat['kelas'] = 'Kelas wajib diisi.';
        } elseif (preg_match('/^[0-9]{1,2}[A-Z]?$/', $bersih['kelas']) !== 1) {
            $galat['kelas'] = 'Kelas ditulis seperti 7A, 7B, atau 8 (angka, boleh diikuti satu huruf).';
        }

        if ($bersih['nisn'] !== null) {
            $galatNisn = self::galatNisn($bersih['nisn'], $idKecuali);

            if ($galatNisn !== null) {
                $galat['nisn'] = $galatNisn;
            }
        }

        return $galat;
    }

    /**
     * Memeriksa NISN saja (dipakai saat rekonsiliasi, karena field lain tidak
     * ikut dikirim).
     *
     * @return string|null pesan galat, atau null bila lolos
     */
    public static function galatNisn(?string $nisn, ?int $idKecuali = null): ?string
    {
        if ($nisn === null) {
            return null;
        }

        if (preg_match('/^[0-9]{4,30}$/', $nisn) !== 1) {
            return 'NISN hanya berisi angka (4 sampai 30 digit).';
        }

        $lain = self::nisnDipakaiOleh($nisn, $idKecuali);

        if ($lain !== null) {
            return 'NISN ini sudah dipakai oleh ' . (string) $lain['nama'] . ' (' . (string) $lain['kelas'] . ').';
        }

        return null;
    }

    /**
     * Mencari siswa yang memakai NISN tertentu.
     *
     * @return array<string,mixed>|null
     */
    public static function nisnDipakaiOleh(string $nisn, ?int $idKecuali = null): ?array
    {
        $sql    = 'SELECT id, nama, kelas FROM siswa WHERE nisn = ?';
        $params = [$nisn];

        if ($idKecuali !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $idKecuali;
        }

        $stmt = Database::pdo()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    /**
     * Siswa lain yang namanya sama persis (tanpa membedakan huruf besar/kecil).
     *
     * Hanya sebagai PERINGATAN, bukan penggabungan otomatis: dua anak boleh
     * punya nama yang sama. Kepala UKS yang memutuskan.
     *
     * @return list<array<string,mixed>>
     */
    public static function kandidatDuplikat(string $nama, ?int $idKecuali = null): array
    {
        if (trim($nama) === '') {
            return [];
        }

        $sql    = 'SELECT id, nisn, nama, kelas, status, terverifikasi FROM siswa WHERE nama = ?';
        $params = [$nama];

        if ($idKecuali !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $idKecuali;
        }

        $stmt = Database::pdo()->prepare($sql . ' ORDER BY kelas ASC LIMIT 5');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** Label status keaktifan siswa. */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'aktif'    => 'Aktif',
            'lulus'    => 'Lulus',
            'pindah'   => 'Pindah',
            'nonaktif' => 'Nonaktif',
            default    => $status,
        };
    }

    /**
     * Menyusun klausa WHERE dari filter. Dipakai bersama oleh hitungan dan
     * pengambilan baris supaya keduanya tidak mungkin berbeda.
     *
     * @param array<string,mixed> $filter
     *
     * @return array{0:list<string>,1:list<mixed>}
     */
    private static function saringan(array $filter): array
    {
        $cari   = trim((string) ($filter['q'] ?? ''));
        $kelas  = trim((string) ($filter['kelas'] ?? ''));
        $status = (string) ($filter['status'] ?? 'aktif');
        $verif  = (string) ($filter['verifikasi'] ?? '');

        $where  = [];
        $params = [];

        if ($cari !== '') {
            $where[]  = '(s.nama LIKE ? OR s.nisn LIKE ?)';
            $params[] = '%' . $cari . '%';
            $params[] = '%' . $cari . '%';
        }

        if ($kelas !== '') {
            $where[]  = 's.kelas = ?';
            $params[] = $kelas;
        }

        // Status kosong berarti "semua status".
        if ($status !== '' && in_array($status, self::STATUS, true)) {
            $where[]  = 's.status = ?';
            $params[] = $status;
        }

        if ($verif === 'belum') {
            $where[] = 's.terverifikasi = 0';
        } elseif ($verif === 'sudah') {
            $where[] = 's.terverifikasi = 1';
        }

        return [$where, $params];
    }

    /**
     * Menjalankan kueri yang mengembalikan satu bilangan bulat.
     *
     * @param list<mixed> $params
     */
    private static function scalar(string $sql, array $params = []): int
    {
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }
}
