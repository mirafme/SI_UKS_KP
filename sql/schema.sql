-- =====================================================================
-- SI UKS - Skema Basis Data
-- MySQL 8.0 / MariaDB 10.4+  .  InnoDB  .  utf8mb4
--
-- Prinsip:
--   * TIDAK ADA hard delete pada data pelayanan. Semua FK ON DELETE RESTRICT.
--   * Master (obat, tindakan, kategori_keluhan) dinonaktifkan lewat kolom
--     `aktif`, bukan dihapus.
--   * Siswa dinonaktifkan lewat kolom `status` (aktif/lulus/pindah/nonaktif).
--   * Layanan dibatalkan lewat `void` + `alasan_void` (bukan dihapus).
--   * `tanggal_layanan` (kapan layanan terjadi) terpisah dari `created_at`
--     (kapan dicatat).
--   * NISN adalah kunci bisnis: UNIQUE, boleh NULL untuk entri cepat
--     (belum terverifikasi). MySQL mengizinkan banyak nilai NULL pada UNIQUE.
--     Disimpan sebagai VARCHAR karena banyak NISN berawalan nol.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `layanan_obat`;
DROP TABLE IF EXISTS `layanan_tindakan`;
DROP TABLE IF EXISTS `layanan`;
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
  CONSTRAINT `fk_layanan_siswa`             FOREIGN KEY (`siswa_id`)            REFERENCES `siswa` (`id`)             ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_layanan_kategori_keluhan`  FOREIGN KEY (`kategori_keluhan_id`) REFERENCES `kategori_keluhan` (`id`)   ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_layanan_dicatat`           FOREIGN KEY (`dicatat_oleh`)        REFERENCES `pengguna` (`id`)          ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_layanan_diubah`            FOREIGN KEY (`diubah_oleh`)         REFERENCES `pengguna` (`id`)          ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_layanan_void_oleh`         FOREIGN KEY (`void_oleh`)           REFERENCES `pengguna` (`id`)          ON DELETE RESTRICT ON UPDATE CASCADE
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
