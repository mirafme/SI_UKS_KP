-- =====================================================================
-- 004 - Presensi Kerja UKS & Laporan Harian
--
-- Menambah mekanisme kontrol pelaporan: pegawai wajib men-submit laporan
-- harian sebelum presensi pulang dapat dicatat. Bukan absensi kepegawaian;
-- kehadiran resmi dikelola di luar SI UKS.
--
-- Kolom shift pada `pengguna` SENGAJA dibiarkan NULL. Selama shift belum
-- diatur, penanda terlambat/pulang awal tidak dihitung; Kepala UKS mengatur
-- shift lewat halaman /kepatuhan.
--
-- `kunci_digunakan_pada` menandai bahwa kunci darurat sudah terpakai sekali
-- untuk (pengguna, tanggal). Kolom kunci aslinya tidak dihapus, supaya jejak
-- siapa/kapan/alasan tetap permanen.
--
-- `laporan_harian_peristiwa` dan `presensi_kerja_peristiwa` bersifat
-- append-only: setiap submit, pembukaan kembali, pembukaan kunci, dan
-- pemakaian kunci dicatat permanen. Kolom ringkasan pada tabel induk hanya
-- menyimpan keadaan terakhir.
--
-- Idempoten di MariaDB (XAMPP). Jalankan hanya berkas ini pada basis data
-- yang sudah terisi; JANGAN menjalankan ulang sql/schema.sql.
--
-- Cara menjalankan (dari folder root proyek):
--   "C:\xampp\mysql\bin\mysql.exe" -u root uks_uji < sql/migrasi/004-presensi-laporan-harian.sql
--
-- Rollback (SETELAH cadangan; menghapus seluruh isi presensi/laporan):
--   DROP TABLE IF EXISTS `presensi_kerja_peristiwa`;
--   DROP TABLE IF EXISTS `laporan_harian_peristiwa`;
--   DROP TABLE IF EXISTS `presensi_kerja`;
--   DROP TABLE IF EXISTS `laporan_harian`;
--   ALTER TABLE `pengguna` DROP COLUMN `shift_selesai`, DROP COLUMN `shift_mulai`;
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Jadwal shift per pegawai (nullable = belum diatur)
-- ---------------------------------------------------------------------
ALTER TABLE `pengguna`
  ADD COLUMN IF NOT EXISTS `shift_mulai` TIME DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `shift_selesai` TIME DEFAULT NULL;

-- ---------------------------------------------------------------------
-- 2. Presensi Kerja UKS, satu baris per pegawai per tanggal
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `presensi_kerja` (
  `id`                       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pengguna_id`              INT UNSIGNED NOT NULL,
  `tanggal`                  DATE NOT NULL,
  `status_hari`              ENUM('bertugas','tidak_bertugas') NOT NULL DEFAULT 'bertugas',
  `keterangan_tidak_bertugas` VARCHAR(255) DEFAULT NULL,
  `jam_datang`               DATETIME DEFAULT NULL,
  `jam_pulang`               DATETIME DEFAULT NULL,
  -- Penanda informasi, bukan penghalang. Hanya dihitung bila shift diatur.
  `terlambat`                TINYINT(1) NOT NULL DEFAULT 0,
  `pulang_awal`              TINYINT(1) NOT NULL DEFAULT 0,
  `alasan_pulang_awal`       VARCHAR(255) DEFAULT NULL,
  -- Kunci darurat dari Kepala UKS. Pemakaiannya ditandai terpisah supaya
  -- jejak pembukanya tidak ikut terhapus saat kunci habis dipakai.
  `kunci_dibuka_oleh`        INT UNSIGNED DEFAULT NULL,
  `kunci_dibuka_pada`        DATETIME DEFAULT NULL,
  `alasan_buka_kunci`        VARCHAR(255) DEFAULT NULL,
  `kunci_digunakan_pada`     DATETIME DEFAULT NULL,
  `created_at`               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_presensi_kerja_pengguna_tanggal` (`pengguna_id`, `tanggal`),
  KEY `idx_presensi_kerja_tanggal` (`tanggal`),
  KEY `idx_presensi_kerja_kunci_oleh` (`kunci_dibuka_oleh`),
  CONSTRAINT `fk_presensi_kerja_pengguna`
    FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_presensi_kerja_kunci_oleh`
    FOREIGN KEY (`kunci_dibuka_oleh`) REFERENCES `pengguna` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Laporan harian, satu baris per pegawai per tanggal
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `laporan_harian` (
  `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pengguna_id`           INT UNSIGNED NOT NULL,
  `tanggal`               DATE NOT NULL,
  `status`                ENUM('draf','submitted') NOT NULL DEFAULT 'draf',
  `nihil`                 TINYINT(1) NOT NULL DEFAULT 0,
  -- Salinan jumlah layanan pada saat submit. Bukan angka yang dihitung
  -- ulang otomatis: perubahan setelah submit ditangani oleh aturan draf.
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
    FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_laporan_harian_dibuka_oleh`
    FOREIGN KEY (`dibuka_kembali_oleh`) REFERENCES `pengguna` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Jejak permanen (append-only)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `laporan_harian_peristiwa` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `laporan_id`    INT UNSIGNED NOT NULL,
  `jenis`         ENUM('disubmit','dibuka_kembali','dikembali_draf') NOT NULL,
  `oleh`          INT UNSIGNED NOT NULL,
  `alasan`        VARCHAR(255) DEFAULT NULL,
  `terjadi_pada`  DATETIME NOT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lh_peristiwa_laporan` (`laporan_id`, `terjadi_pada`),
  KEY `idx_lh_peristiwa_oleh` (`oleh`),
  CONSTRAINT `fk_lh_peristiwa_laporan`
    FOREIGN KEY (`laporan_id`) REFERENCES `laporan_harian` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lh_peristiwa_pengguna`
    FOREIGN KEY (`oleh`) REFERENCES `pengguna` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `presensi_kerja_peristiwa` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `presensi_id`   INT UNSIGNED NOT NULL,
  `jenis`         ENUM('datang','pulang','kunci_dibuka','kunci_digunakan','tidak_bertugas','bertugas_kembali') NOT NULL,
  `oleh`          INT UNSIGNED NOT NULL,
  `alasan`        VARCHAR(255) DEFAULT NULL,
  `terjadi_pada`  DATETIME NOT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pk_peristiwa_presensi` (`presensi_id`, `terjadi_pada`),
  KEY `idx_pk_peristiwa_oleh` (`oleh`),
  CONSTRAINT `fk_pk_peristiwa_presensi`
    FOREIGN KEY (`presensi_id`) REFERENCES `presensi_kerja` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pk_peristiwa_pengguna`
    FOREIGN KEY (`oleh`) REFERENCES `pengguna` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
