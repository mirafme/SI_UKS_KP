<?php
declare(strict_types=1);

/**
 * Pengujian Fase 1: master keluhan (kelompok, waspada_menular, wajib_obat)
 * dan regresi kategori nonaktif pada catatan lama.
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
        'Dilewati: pengujian master keluhan hanya boleh dijalankan pada basis data uks_uji_kp '
        . '(sekarang: ' . $namaDb . ").\n"
    );
    exit(0);
}

$cek = static function (bool $benar, string $kasus): void {
    if (!$benar) {
        throw new RuntimeException('Gagal: ' . $kasus);
    }
};

$pdo->beginTransaction();

try {
    // -----------------------------------------------------------------
    // 1. Daftar kelompok tetap
    // -----------------------------------------------------------------
    $cek(
        Master::KELOMPOK === [
            'Demam',
            'Pernapasan',
            'Pencernaan',
            'Neurologis/umum',
            'Kulit',
            'Cedera',
            'Mata & telinga',
            'Gigi',
            'Lain',
        ],
        'sembilan kelompok keluhan tersedia dan berurutan'
    );

    $cek(
        Master::urutanKelompok('Demam') === 0
            && Master::urutanKelompok('Lain') === count(Master::KELOMPOK) - 1
            && Master::urutanKelompok('Tidak Dikenal') === count(Master::KELOMPOK),
        'urutan kelompok menaruh nilai asing di akhir'
    );

    // -----------------------------------------------------------------
    // 2. Tambah dan ubah kategori
    // -----------------------------------------------------------------
    $idKategori = Master::tambah('kategori', 'Uji Kategori Fase Satu', null, 'Pencernaan', true);
    $baris      = Master::cari('kategori', $idKategori);

    $cek($baris !== null, 'kategori baru tersimpan');
    $cek((string) $baris['kelompok'] === 'Pencernaan', 'kelompok kategori baru tersimpan');
    $cek((int) $baris['waspada_menular'] === 1, 'penanda waspada menular tersimpan');
    $cek((int) $baris['aktif'] === 1, 'kategori baru langsung aktif');

    Master::ubah('kategori', $idKategori, 'Uji Kategori Fase Satu', null, 'Kulit', false);
    $baris = Master::cari('kategori', $idKategori);

    $cek((string) $baris['kelompok'] === 'Kulit', 'kelompok kategori dapat diubah');
    $cek((int) $baris['waspada_menular'] === 0, 'penanda waspada menular dapat dimatikan');

    $idTanpaKelompok = Master::tambah('kategori', 'Uji Kategori Tanpa Kelompok');
    $baris           = Master::cari('kategori', $idTanpaKelompok);

    $cek((string) $baris['kelompok'] === 'Lain', 'kategori tanpa kelompok jatuh ke Lain');

    $ditolak = false;
    try {
        Master::tambah('kategori', 'Uji Kelompok Salah', null, 'Kelompok Tidak Ada');
    } catch (InvalidArgumentException $e) {
        $ditolak = str_contains($e->getMessage(), 'Kelompok');
    }
    $cek($ditolak, 'kelompok di luar daftar ditolak dengan pesan jelas');

    // -----------------------------------------------------------------
    // 3. Tambah tindakan dan penanda wajib_obat
    // -----------------------------------------------------------------
    $idTindakanWajib = Master::tambah('tindakan', 'Uji Tindakan Wajib Obat', null, null, false, true);
    $idTindakanBiasa = Master::tambah('tindakan', 'Uji Tindakan Biasa', null, null, false, false);

    $baris = Master::cari('tindakan', $idTindakanWajib);
    $cek((int) $baris['wajib_obat'] === 1, 'tindakan wajib obat tersimpan');

    $baris = Master::cari('tindakan', $idTindakanBiasa);
    $cek((int) $baris['wajib_obat'] === 0, 'tindakan biasa tidak mewajibkan obat');

    // Mengganti nama tindakan tidak boleh menghilangkan penanda wajib obat.
    Master::ubah('tindakan', $idTindakanWajib, 'Uji Tindakan Wajib Obat Baru', null, null, false, true);
    $baris = Master::cari('tindakan', $idTindakanWajib);
    $cek((string) $baris['nama'] === 'Uji Tindakan Wajib Obat Baru', 'nama tindakan dapat diubah');
    $cek((int) $baris['wajib_obat'] === 1, 'penanda wajib obat bertahan setelah nama diubah');

    $masterTindakan = Layanan::masterTindakan();
    $cek($masterTindakan !== [], 'master tindakan dapat dibaca');
    $cek(array_key_exists('wajib_obat', $masterTindakan[0]), 'master tindakan memuat wajib_obat');

    $masterKategori = Master::daftar('kategori');
    $cek($masterKategori !== [], 'master kategori dapat dibaca');
    $cek(
        array_key_exists('kelompok', $masterKategori[0])
            && array_key_exists('waspada_menular', $masterKategori[0]),
        'master kategori memuat kelompok dan waspada_menular'
    );

    // -----------------------------------------------------------------
    // 4. Validasi form layanan memakai wajib_obat, bukan nama "Obat"
    // -----------------------------------------------------------------
    $idObat = (int) $pdo->query('SELECT id FROM obat WHERE aktif = 1 ORDER BY id LIMIT 1')->fetchColumn();
    $cek($idObat > 0, 'ada obat aktif untuk pengujian');

    $buat = static function (int $kategoriId, array $tindakan, array $obat): array {
        return Layanan::rapikan([
            'tanggal_layanan'     => date('Y-m-d'),
            'keluhan'             => '',
            'kategori_keluhan_id' => $kategoriId,
            'suhu'                => '36.5',
            'status'              => 'di_uks',
            'keterangan'          => '',
            'tindakan'            => $tindakan,
            'obat'                => $obat,
        ]);
    };

    $bersih = $buat($idKategori, [$idTindakanWajib], []);
    $galat  = Layanan::validasi($bersih, false);
    $cek(
        isset($galat['obat']) && str_contains($galat['obat'], 'mewajibkan obat'),
        'tindakan wajib_obat tanpa obat ditolak'
    );

    $bersih = $buat($idKategori, [$idTindakanWajib], [1 => $idObat]);
    $galat  = Layanan::validasi($bersih, false);
    $cek($galat === [], 'tindakan wajib_obat dengan obat lolos');

    $bersih = $buat($idKategori, [$idTindakanBiasa], []);
    $galat  = Layanan::validasi($bersih, false);
    $cek($galat === [], 'tindakan biasa tanpa obat lolos');

    // -----------------------------------------------------------------
    // 5. Regresi: kategori nonaktif yang sudah melekat
    // -----------------------------------------------------------------
    Master::setAktif('kategori', $idKategori, false);

    $bersih = $buat($idKategori, [$idTindakanBiasa], []);

    $galat = Layanan::validasi($bersih, false, null);
    $cek(
        isset($galat['kategori_keluhan_id']),
        'kategori nonaktif ditolak untuk catatan baru'
    );

    $galat = Layanan::validasi($bersih, false, $idKategori);
    $cek(
        !isset($galat['kategori_keluhan_id']),
        'kategori nonaktif boleh dipertahankan bila sudah melekat'
    );

    $galat = Layanan::validasi($bersih, false, $idTanpaKelompok);
    $cek(
        isset($galat['kategori_keluhan_id']),
        'kategori nonaktif lain tetap ditolak saat mengubah catatan'
    );

    // Dropdown form: kategori nonaktif hanya ikut bila melekat pada catatan.
    $siswaId    = (int) $pdo->query('SELECT id FROM siswa ORDER BY id LIMIT 1')->fetchColumn();
    $penggunaId = (int) $pdo->query('SELECT id FROM pengguna ORDER BY id LIMIT 1')->fetchColumn();
    $cek($siswaId > 0 && $penggunaId > 0, 'ada siswa dan pengguna untuk pengujian form');

    $pdo->prepare(
        'INSERT INTO layanan
            (siswa_id, tanggal_layanan, kelas_saat_itu, kategori_keluhan_id,
             suhu, status, dicatat_oleh)
         VALUES (?, CURDATE(), ?, ?, 36.5, ?, ?)'
    )->execute([$siswaId, 'Uji', $idKategori, 'di_uks', $penggunaId]);
    $layananId = (int) $pdo->lastInsertId();

    $idAktif = array_map(
        static fn (array $baris): int => (int) $baris['id'],
        Layanan::masterKategoriForm(null)
    );
    $idMelekat = array_map(
        static fn (array $baris): int => (int) $baris['id'],
        Layanan::masterKategoriForm($layananId)
    );

    $cek(!in_array($idKategori, $idAktif, true), 'kategori nonaktif tidak muncul untuk catatan baru');
    $cek(in_array($idKategori, $idMelekat, true), 'kategori nonaktif muncul saat mengubah catatan yang memakainya');

    $pdo->rollBack();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $e;
}

echo "Lulus: pengujian master keluhan, wajib_obat, dan regresi kategori nonaktif.\n";
