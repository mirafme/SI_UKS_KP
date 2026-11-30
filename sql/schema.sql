-- =====================================================================
-- SI UKS - Skema Basis Data
-- MySQL 8.0 / MariaDB 10.4+  .  InnoDB  .  utf8mb4
--
-- Prinsip:
--   * TIDAK ADA hard delete pada data pelayanan. Semua FK ON DELETE RESTRICT.
--   * Master (obat, tindakan, kategori_keluhan, gejala) dinonaktifkan lewat
--     kolom `aktif`, bukan dihapus.
--   * Siswa dinonaktifkan lewat kolom `status` (aktif/lulus/pindah/nonaktif).
--   * Layanan dibatalkan lewat `void` + `alasan_void` (bukan dihapus).
--   * Penutupan kasus disimpan di `hasil_akhir`/`selesai_pada`; `status`
--     tetap berarti tindak lanjut saat layanan dicatat.
--   * `layanan_peristiwa` append-only dan ditulis otomatis oleh aplikasi.
--   * `presensi_kerja` adalah Presensi Kerja UKS (mekanisme kontrol
--     pelaporan), BUKAN absensi kepegawaian. Satu baris per pegawai per
--     tanggal. Presensi pulang hanya terbuka bila laporan harian hari itu
--     sudah `submitted`.
--   * `laporan_harian` bersifat draf -> submitted. Isinya ringkasan otomatis
--     dari `layanan`; `jumlah_layanan` adalah salinan saat submit, bukan
--     angka yang dihitung ulang otomatis.
--   * `laporan_harian_peristiwa` dan `presensi_kerja_peristiwa` append-only.
--     Pembukaan kunci dan pembukaan kembali laporan tidak pernah dihapus.
--   * Shift pada `pengguna` boleh NULL (= belum diatur). Selama belum diatur,
--     penanda terlambat/pulang awal tidak dihitung.
--   * `tanggal_layanan` (kapan layanan terjadi) terpisah dari `created_at`
--     (kapan dicatat).
--   * NISN adalah kunci bisnis: UNIQUE, boleh NULL untuk entri cepat
--     (belum terverifikasi). MySQL mengizinkan banyak nilai NULL pada UNIQUE.
--     Disimpan sebagai VARCHAR karena banyak NISN berawalan nol.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `presensi_kerja_peristiwa`;
DROP TABLE IF EXISTS `laporan_harian_peristiwa`;
DROP TABLE IF EXISTS `presensi_kerja`;
DROP TABLE IF EXISTS `laporan_harian`;
DROP TABLE IF EXISTS `layanan_gejala`;
DROP TABLE IF EXISTS `layanan_peristiwa`;
DROP TABLE IF EXISTS `layanan_obat`;
DROP TABLE IF EXISTS `layanan_tindakan`;
DROP TABLE IF EXISTS `layanan`;
DROP TABLE IF EXISTS `gejala`;
DROP TABLE IF EXISTS `obat`;
DROP TABLE IF EXISTS `tindakan`;
DROP TABLE IF EXISTS `kategori_keluhan`;
DROP TABLE IF EXISTS `siswa`;
DROP TABLE IF EXISTS `pengguna`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Pengguna aplikasi (Kepala UKS & Petugas UKS)
-- ---------------------------------------------------------------------
CREATE TABLE `pengguna` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`          VARCHAR(100) NOT NULL,
  `username`      VARCHAR(50)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('kepala_uks','petugas_uks') NOT NULL DEFAULT 'petugas_uks',
  `aktif`         TINYINT(1)   NOT NULL DEFAULT 1,
  `harus_ganti_sandi` TINYINT(1) NOT NULL DEFAULT 1,
  -- Jadwal shift. NULL = belum diatur (penanda waktu tidak dihitung).
  `shift_mulai`   TIME         DEFAULT NULL,
  `shift_selesai` TIME         DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengguna_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Siswa
-- ---------------------------------------------------------------------
CREATE TABLE `siswa` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nisn`           VARCHAR(30)  DEFAULT NULL,
  `nama`           VARCHAR(120) NOT NULL,
  `kelas`          VARCHAR(30)  NOT NULL,
  `status`         ENUM('aktif','lulus','pindah','nonaktif') NOT NULL DEFAULT 'aktif',
  `terverifikasi`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_siswa_nisn` (`nisn`),
  KEY `idx_siswa_nama` (`nama`),
  KEY `idx_siswa_kelas` (`kelas`),
  KEY `idx_siswa_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Master tindakan
-- ---------------------------------------------------------------------
CREATE TABLE `tindakan` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(120) NOT NULL,
  `aktif`      TINYINT(1)   NOT NULL DEFAULT 1,
  -- Penanda bahwa tindakan ini mewajibkan pemilihan obat. Menggantikan
  -- pencocokan nama "Obat" di kode aplikasi.
  `wajib_obat` TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tindakan_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Master obat
-- ---------------------------------------------------------------------
CREATE TABLE `obat` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(120) NOT NULL,
  `dosis`      VARCHAR(100) DEFAULT NULL,
  `aktif`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_obat_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Master kategori keluhan
--
-- Kunci pengelompokan untuk analisis trend. Teks asli keluhan tetap
-- disimpan di `layanan.keluhan`; kolom ini hanya menambah kunci yang
-- konsisten, supaya "Sakit perut", "Nyeri perut", dan "Mual" bisa
-- dihitung sebagai satu kelompok.
-- ---------------------------------------------------------------------
CREATE TABLE `kategori_keluhan` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(120) NOT NULL,
  -- Kelompok analitik (Demam, Pernapasan, Pencernaan, ...). Nullable agar
  -- baris lama tetap utuh; migrasi 002 mengisi kategori yang sudah ada.
  `kelompok`   VARCHAR(60)  DEFAULT NULL,
  -- "Layak dipantau bila muncul berkelompok", bukan klaim diagnosis menular.
  `waspada_menular` TINYINT(1) NOT NULL DEFAULT 0,
  `aktif`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kategori_keluhan_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Master gejala
--
-- Kategori keluhan tetap tunggal untuk rekap. Gejala boleh lebih dari satu
-- dan dipakai sebagai data mentah yang lebih rinci untuk analisis.
-- ---------------------------------------------------------------------
CREATE TABLE `gejala` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(120) NOT NULL,
  `aktif`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gejala_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Layanan (satu baris = satu kunjungan/layanan)
--
-- `kategori_keluhan_id` = kategori utama yang diwajibkan aplikasi untuk
-- catatan baru/perbaikan. Kolom tetap nullable agar data lama yang belum
-- lengkap dapat dipertahankan sampai dilengkapi.
--
-- `kelas_saat_itu` = salinan kelas siswa pada saat layanan dicatat. Ini
-- SENGAJA diduplikasi dari `siswa.kelas` supaya rekap per kelas tetap benar
-- setelah siswa naik kelas. Kelas pada tabel siswa selalu kelas terkini,
-- jadi tanpanya laporan tahun lalu akan menampilkan kelas tahun ini.
--
-- `suhu` = suhu tubuh yang diwajibkan aplikasi untuk catatan baru/perbaikan.
-- Kolom tetap nullable agar data lama yang belum lengkap dapat dipertahankan.
--
-- `hasil_akhir`/`selesai_pada`/`ditutup_oleh` = penutupan kasus. Menutup
-- kasus TIDAK mengubah `status` maupun `tanggal_layanan`; `status` tetap
-- berarti tindak lanjut saat layanan dicatat. `hasil_akhir` bukan diagnosis.
-- ---------------------------------------------------------------------
CREATE TABLE `layanan` (
  `id`                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `siswa_id`                  INT UNSIGNED NOT NULL,
  `tanggal_layanan`           DATE         NOT NULL,
  `kelas_saat_itu`            VARCHAR(30)  DEFAULT NULL,
  `keluhan`                   TEXT         DEFAULT NULL,
  `kategori_keluhan_id`       INT UNSIGNED DEFAULT NULL,
  `suhu`                      DECIMAL(4,1) DEFAULT NULL,
  `status`                    ENUM('di_uks','di_kamar','dirujuk') NOT NULL DEFAULT 'di_uks',
  `keterangan_tindak_lanjut`  TEXT         DEFAULT NULL,
  `hasil_akhir`               ENUM('tuntas','membaik','dirujuk','lainnya') DEFAULT NULL,
  `selesai_pada`              DATETIME     DEFAULT NULL,
  `ditutup_oleh`              INT UNSIGNED DEFAULT NULL,
  `dicatat_oleh`              INT UNSIGNED NOT NULL,
  `diubah_oleh`               INT UNSIGNED DEFAULT NULL,
  `void`                      TINYINT(1)   NOT NULL DEFAULT 0,
  `alasan_void`               TEXT         DEFAULT NULL,
  `void_oleh`                 INT UNSIGNED DEFAULT NULL,
  `void_pada`                 DATETIME     DEFAULT NULL,
  `created_at`                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_layanan_tanggal` (`tanggal_layanan`),
  KEY `idx_layanan_siswa` (`siswa_id`),
  KEY `idx_layanan_kategori_keluhan` (`kategori_keluhan_id`),
  KEY `idx_layanan_dicatat_oleh` (`dicatat_oleh`),
  KEY `idx_layanan_diubah_oleh` (`diubah_oleh`),
  KEY `idx_layanan_void_oleh` (`void_oleh`),
  KEY `idx_layanan_selesai_pada` (`selesai_pada`),
  KEY `idx_layanan_ditutup_oleh` (`ditutup_oleh`),
  CONSTRAINT `fk_layanan_siswa`             FOREIGN KEY (`siswa_id`)            REFERENCES `siswa` (`id`)             ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_layanan_kategori_keluhan`  FOREIGN KEY (`kategori_keluhan_id`) REFERENCES `kategori_keluhan` (`id`)   ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_layanan_dicatat`           FOREIGN KEY (`dicatat_oleh`)        REFERENCES `pengguna` (`id`)          ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_layanan_diubah`            FOREIGN KEY (`diubah_oleh`)         REFERENCES `pengguna` (`id`)          ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_layanan_void_oleh`         FOREIGN KEY (`void_oleh`)           REFERENCES `pengguna` (`id`)          ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_layanan_ditutup_oleh`      FOREIGN KEY (`ditutup_oleh`)        REFERENCES `pengguna` (`id`)          ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Relasi layanan <-> tindakan
-- ---------------------------------------------------------------------
CREATE TABLE `layanan_tindakan` (
  `layanan_id`  INT UNSIGNED NOT NULL,
  `tindakan_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`layanan_id`, `tindakan_id`),
  KEY `idx_lt_tindakan` (`tindakan_id`),
  CONSTRAINT `fk_lt_layanan`  FOREIGN KEY (`layanan_id`)  REFERENCES `layanan` (`id`)  ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lt_tindakan` FOREIGN KEY (`tindakan_id`) REFERENCES `tindakan` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Relasi layanan <-> obat (dosis boleh diisi khusus untuk layanan ini)
-- ---------------------------------------------------------------------
CREATE TABLE `layanan_obat` (
  `layanan_id` INT UNSIGNED NOT NULL,
  `obat_id`    INT UNSIGNED NOT NULL,
  `dosis`      VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (`layanan_id`, `obat_id`),
  KEY `idx_lo_obat` (`obat_id`),
  CONSTRAINT `fk_lo_layanan` FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lo_obat`    FOREIGN KEY (`obat_id`)    REFERENCES `obat` (`id`)    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Relasi layanan <-> gejala (opsional, boleh lebih dari satu)
-- ---------------------------------------------------------------------
CREATE TABLE `layanan_gejala` (
  `layanan_id` INT UNSIGNED NOT NULL,
  `gejala_id`  INT UNSIGNED NOT NULL,
  PRIMARY KEY (`layanan_id`, `gejala_id`),
  KEY `idx_lg_gejala` (`gejala_id`),
  CONSTRAINT `fk_lg_layanan` FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lg_gejala`  FOREIGN KEY (`gejala_id`)  REFERENCES `gejala` (`id`)  ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Peristiwa kasus (append-only)
--
-- Ditulis otomatis oleh aplikasi saat catatan dibuat, statusnya berubah,
-- ditutup, dibuka kembali, atau dibatalkan. Tidak ada input manual dan
-- tidak ada data lama yang di-backfill.
-- ---------------------------------------------------------------------
CREATE TABLE `layanan_peristiwa` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `layanan_id`   INT UNSIGNED NOT NULL,
  `jenis`        ENUM('dibuat','status_diubah','selesai','dibuka_kembali','dibatalkan') NOT NULL,
  `dari_status`  ENUM('di_uks','di_kamar','dirujuk') DEFAULT NULL,
  `ke_status`    ENUM('di_uks','di_kamar','dirujuk') DEFAULT NULL,
  `keterangan`   VARCHAR(255) DEFAULT NULL,
  `dicatat_oleh` INT UNSIGNED NOT NULL,
  `terjadi_pada` DATETIME NOT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_peristiwa_layanan` (`layanan_id`, `terjadi_pada`),
  KEY `idx_peristiwa_jenis` (`jenis`),
  KEY `idx_peristiwa_dicatat_oleh` (`dicatat_oleh`),
  CONSTRAINT `fk_peristiwa_layanan`  FOREIGN KEY (`layanan_id`)   REFERENCES `layanan` (`id`)  ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_peristiwa_pengguna` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Presensi Kerja UKS (satu baris per pegawai per tanggal)
--
-- `jam_datang` bebas dicatat kapan saja. `jam_pulang` hanya terbuka bila
-- laporan harian tanggal yang sama sudah `submitted`, kecuali Kepala UKS
-- membuka kuncinya. `kunci_digunakan_pada` menandai pemakaian kunci yang
-- berlaku sekali; jejak pembukanya tetap permanen di tabel peristiwa.
-- ---------------------------------------------------------------------
CREATE TABLE `presensi_kerja` (
  `id`                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pengguna_id`               INT UNSIGNED NOT NULL,
  `tanggal`                   DATE NOT NULL,
  `status_hari`               ENUM('bertugas','tidak_bertugas') NOT NULL DEFAULT 'bertugas',
  `keterangan_tidak_bertugas` VARCHAR(255) DEFAULT NULL,
  `jam_datang`                DATETIME DEFAULT NULL,
  `jam_pulang`                DATETIME DEFAULT NULL,
  -- Penanda informasi, bukan penghalang. Hanya dihitung bila shift diatur.
  `terlambat`                 TINYINT(1) NOT NULL DEFAULT 0,
  `pulang_awal`               TINYINT(1) NOT NULL DEFAULT 0,
  `alasan_pulang_awal`        VARCHAR(255) DEFAULT NULL,
  `kunci_dibuka_oleh`         INT UNSIGNED DEFAULT NULL,
  `kunci_dibuka_pada`         DATETIME DEFAULT NULL,
  `alasan_buka_kunci`         VARCHAR(255) DEFAULT NULL,
  `kunci_digunakan_pada`      DATETIME DEFAULT NULL,
  `created_at`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_presensi_kerja_pengguna_tanggal` (`pengguna_id`, `tanggal`),
  KEY `idx_presensi_kerja_tanggal` (`tanggal`),
  KEY `idx_presensi_kerja_kunci_oleh` (`kunci_dibuka_oleh`),
  CONSTRAINT `fk_presensi_kerja_pengguna`
    FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_presensi_kerja_kunci_oleh`
    FOREIGN KEY (`kunci_dibuka_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Laporan harian (satu baris per pegawai per tanggal)
--
-- `jumlah_layanan` adalah salinan saat submit. Layanan/perbaikan baru pada
-- hari yang sama mengembalikan status ke `draf` (lihat aturan bisnis);
-- void oleh Kepala UKS tidak memicu penghitungan ulang otomatis.
-- ---------------------------------------------------------------------
CREATE TABLE `laporan_harian` (
  `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pengguna_id`           INT UNSIGNED NOT NULL,
  `tanggal`               DATE NOT NULL,
  `status`                ENUM('draf','submitted') NOT NULL DEFAULT 'draf',
  `nihil`                 TINYINT(1) NOT NULL DEFAULT 0,
  `jumlah_layanan`        INT NOT NULL DEFAULT 0,
  `catatan`               TEXT DEFAULT NULL,
  `submitted_at`          DATETIME DEFAULT NULL,
  `dibuka_kembali_oleh`   INT UNSIGNED DEFAULT NULL,
  `dibuka_kembali_pada`   DATETIME DEFAULT NULL,
  `alasan_dibuka_kembali` VARCHAR(255) DEFAULT NULL,
  `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_laporan_harian_pengguna_tanggal` (`pengguna_id`, `tanggal`),
  KEY `idx_laporan_harian_tanggal` (`tanggal`),
  KEY `idx_laporan_harian_status` (`status`),
  KEY `idx_laporan_harian_dibuka_oleh` (`dibuka_kembali_oleh`),
  CONSTRAINT `fk_laporan_harian_pengguna`
    FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_laporan_harian_dibuka_oleh`
    FOREIGN KEY (`dibuka_kembali_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Peristiwa laporan harian (append-only)
-- ---------------------------------------------------------------------
CREATE TABLE `laporan_harian_peristiwa` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `laporan_id`   INT UNSIGNED NOT NULL,
  `jenis`        ENUM('disubmit','dibuka_kembali','dikembali_draf') NOT NULL,
  `oleh`         INT UNSIGNED NOT NULL,
  `alasan`       VARCHAR(255) DEFAULT NULL,
  `terjadi_pada` DATETIME NOT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lh_peristiwa_laporan` (`laporan_id`, `terjadi_pada`),
  KEY `idx_lh_peristiwa_oleh` (`oleh`),
  CONSTRAINT `fk_lh_peristiwa_laporan`
    FOREIGN KEY (`laporan_id`) REFERENCES `laporan_harian` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lh_peristiwa_pengguna`
    FOREIGN KEY (`oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Peristiwa Presensi Kerja UKS (append-only)
-- ---------------------------------------------------------------------
CREATE TABLE `presensi_kerja_peristiwa` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `presensi_id`  INT UNSIGNED NOT NULL,
  `jenis`        ENUM('datang','pulang','kunci_dibuka','kunci_digunakan','tidak_bertugas','bertugas_kembali') NOT NULL,
  `oleh`         INT UNSIGNED NOT NULL,
  `alasan`       VARCHAR(255) DEFAULT NULL,
  `terjadi_pada` DATETIME NOT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pk_peristiwa_presensi` (`presensi_id`, `terjadi_pada`),
  KEY `idx_pk_peristiwa_oleh` (`oleh`),
  CONSTRAINT `fk_pk_peristiwa_presensi`
    FOREIGN KEY (`presensi_id`) REFERENCES `presensi_kerja` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pk_peristiwa_pengguna`
    FOREIGN KEY (`oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
