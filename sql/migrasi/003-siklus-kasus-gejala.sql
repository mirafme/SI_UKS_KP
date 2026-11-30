-- =====================================================================
-- 003 - Siklus kasus dan gejala terstruktur
--
-- Menambah penutupan kasus (hasil akhir + waktu + siapa yang menutup),
-- catatan peristiwa append-only, serta master gejala dan relasinya ke
-- layanan. Tidak ada baris `layanan` yang diubah, jadi angka Dashboard/
-- Laporan/Analitik harus tetap sama setelah migrasi.
--
-- Arti `hasil_akhir` (bukan diagnosis):
--   * tuntas   - tertangani dan kembali beraktivitas
--   * membaik  - keluhan berkurang, masih dipantau
--   * dirujuk  - diteruskan ke fasilitas/pihak lain
--   * lainnya  - penutupan lain yang tidak masuk tiga di atas
--
-- Penutupan TIDAK mengubah `layanan.status` maupun `tanggal_layanan`.
-- `status` tetap berarti tindak lanjut saat layanan dicatat.
--
-- `layanan_peristiwa` ditulis otomatis oleh aplikasi (append-only). Data
-- lama tidak di-backfill; timeline data lama dibentuk virtual dari
-- `layanan.created_at`.
--
-- Idempoten di MariaDB (XAMPP). Jalankan hanya berkas ini pada basis data
-- yang sudah terisi; JANGAN menjalankan ulang sql/schema.sql.
--
-- Cara menjalankan (dari folder root proyek):
--   "C:\xampp\mysql\bin\mysql.exe" -u root uks_kp < sql/migrasi/003-siklus-kasus-gejala.sql
--
-- Rollback (SETELAH cadangan; hanya bila benar-benar diperlukan):
--   ALTER TABLE `layanan` DROP FOREIGN KEY `fk_layanan_ditutup_oleh`;
--   ALTER TABLE `layanan`
--     DROP INDEX `idx_layanan_ditutup_oleh`,
--     DROP INDEX `idx_layanan_selesai_pada`,
--     DROP COLUMN `ditutup_oleh`,
--     DROP COLUMN `selesai_pada`,
--     DROP COLUMN `hasil_akhir`;
--   DROP TABLE IF EXISTS `layanan_gejala`;
--   DROP TABLE IF EXISTS `layanan_peristiwa`;
--   DROP TABLE IF EXISTS `gejala`;
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Kolom penutupan kasus (nullable supaya data lama utuh)
-- ---------------------------------------------------------------------
ALTER TABLE `layanan`
  ADD COLUMN IF NOT EXISTS `hasil_akhir`
    ENUM('tuntas','membaik','dirujuk','lainnya') DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `selesai_pada` DATETIME DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `ditutup_oleh` INT UNSIGNED DEFAULT NULL;

-- Indeks ditambah terpisah karena `ADD INDEX IF NOT EXISTS` belum tentu
-- tersedia di semua versi MariaDB yang dipakai sekolah.
SET @idx_selesai := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'layanan'
     AND INDEX_NAME = 'idx_layanan_selesai_pada'
);
SET @sql := IF(
  @idx_selesai = 0,
  'ALTER TABLE `layanan` ADD INDEX `idx_layanan_selesai_pada` (`selesai_pada`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_penutup := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'layanan'
     AND INDEX_NAME = 'idx_layanan_ditutup_oleh'
);
SET @sql := IF(
  @idx_penutup = 0,
  'ALTER TABLE `layanan` ADD INDEX `idx_layanan_ditutup_oleh` (`ditutup_oleh`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_penutup := (
  SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = DATABASE()
     AND TABLE_NAME = 'layanan'
     AND CONSTRAINT_NAME = 'fk_layanan_ditutup_oleh'
);
SET @sql := IF(
  @fk_penutup = 0,
  'ALTER TABLE `layanan` ADD CONSTRAINT `fk_layanan_ditutup_oleh` FOREIGN KEY (`ditutup_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 2. Peristiwa kasus (append-only, ditulis kode aplikasi)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `layanan_peristiwa` (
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
  CONSTRAINT `fk_peristiwa_layanan`
    FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_peristiwa_pengguna`
    FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Master gejala dan relasi banyak-ke-banyak ke layanan
--
-- Kategori keluhan tetap tunggal (untuk rekap), gejala boleh lebih dari
-- satu (untuk data mentah yang lebih kaya). Gejala bersifat opsional.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gejala` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(120) NOT NULL,
  `aktif`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gejala_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `layanan_gejala` (
  `layanan_id` INT UNSIGNED NOT NULL,
  `gejala_id`  INT UNSIGNED NOT NULL,
  PRIMARY KEY (`layanan_id`, `gejala_id`),
  KEY `idx_lg_gejala` (`gejala_id`),
  CONSTRAINT `fk_lg_layanan`
    FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lg_gejala`
    FOREIGN KEY (`gejala_id`) REFERENCES `gejala` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Daftar awal gejala. Nama UNIQUE, jadi INSERT IGNORE aman dijalankan ulang.
INSERT IGNORE INTO `gejala` (`nama`) VALUES
  ('Demam'),
  ('Batuk'),
  ('Pilek'),
  ('Sakit tenggorokan'),
  ('Sesak napas'),
  ('Sakit kepala'),
  ('Pusing'),
  ('Mual'),
  ('Muntah'),
  ('Diare'),
  ('Nyeri perut'),
  ('Kembung'),
  ('Ruam'),
  ('Gatal'),
  ('Luka'),
  ('Bengkak'),
  ('Nyeri otot'),
  ('Lemas'),
  ('Sakit mata'),
  ('Sakit telinga'),
  ('Sakit gigi');
