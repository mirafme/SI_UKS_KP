-- =====================================================================
-- 002 - Master keluhan: kelompok, waspada_menular, wajib_obat
--
-- Menambah pengelompokan kategori keluhan dan penanda "wajib obat" pada
-- tindakan. Tidak ada baris `layanan` yang diubah, jadi angka Dashboard/
-- Laporan/Analitik harus tetap sama setelah migrasi.
--
-- `waspada_menular` berarti "layak dipantau bila muncul berkelompok", BUKAN
-- klaim diagnosis menular. `wajib_obat` menggantikan pencocokan nama "Obat"
-- di kode PHP/JavaScript.
--
-- Idempoten di MariaDB (XAMPP). Jalankan hanya berkas ini pada basis data
-- yang sudah terisi; JANGAN menjalankan ulang sql/schema.sql.
--
-- Cara menjalankan (dari folder root proyek):
--   "C:\xampp\mysql\bin\mysql.exe" -u root uks_kp < sql/migrasi/002-master-keluhan.sql
--
-- Rollback (SETELAH cadangan; hanya bila benar-benar diperlukan):
--   UPDATE kategori_keluhan SET aktif = 1
--     WHERE nama IN ('Nyeri perut / mual', 'Alergi / gatal');
--   UPDATE kategori_keluhan SET kelompok = NULL, waspada_menular = 0;
--   UPDATE tindakan SET wajib_obat = 0;
--   -- Hapus kategori baru HANYA bila tidak ada layanan yang menunjuknya:
--   DELETE FROM kategori_keluhan
--     WHERE nama IN ('Sakit tenggorokan', 'Nyeri perut / maag', 'Mual / muntah',
--                    'Diare', 'Ruam / gatal kulit', 'Alergi', 'Sakit mata / telinga')
--       AND id NOT IN (SELECT kategori_keluhan_id FROM layanan
--                      WHERE kategori_keluhan_id IS NOT NULL);
--   ALTER TABLE kategori_keluhan DROP COLUMN waspada_menular, DROP COLUMN kelompok;
--   ALTER TABLE tindakan DROP COLUMN wajib_obat;
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Kolom baru (nullable/default supaya data lama utuh)
-- ---------------------------------------------------------------------
ALTER TABLE `kategori_keluhan`
  ADD COLUMN IF NOT EXISTS `kelompok` VARCHAR(60) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `waspada_menular` TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE `tindakan`
  ADD COLUMN IF NOT EXISTS `wajib_obat` TINYINT(1) NOT NULL DEFAULT 0;

-- Tindakan lama bernama "Obat" tetap dipertahankan; penandanya saja yang
-- diisi. Ini satu-satunya pencocokan nama yang disengaja, dan hanya ada di
-- migrasi - bukan di kode aplikasi.
UPDATE `tindakan`
   SET `wajib_obat` = 1
 WHERE LOWER(TRIM(`nama`)) = 'obat';

-- ---------------------------------------------------------------------
-- 2. Kategori baru (nama UNIQUE; INSERT IGNORE aman dijalankan ulang)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `kategori_keluhan` (`nama`, `kelompok`, `waspada_menular`) VALUES
  ('Sakit tenggorokan', 'Pernapasan',     1),
  ('Nyeri perut / maag', 'Pencernaan',    0),
  ('Mual / muntah',      'Pencernaan',    1),
  ('Diare',              'Pencernaan',    1),
  ('Ruam / gatal kulit', 'Kulit',         1),
  ('Alergi',             'Kulit',         0),
  ('Sakit mata / telinga', 'Mata & telinga', 1);

-- Bila kategori baru ternyata sudah dibuat manual sebelum migrasi, lengkapi
-- kelompoknya tanpa mengubah status aktifnya.
UPDATE `kategori_keluhan` SET `kelompok` = 'Pernapasan',     `waspada_menular` = 1 WHERE `nama` = 'Sakit tenggorokan'  AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Pencernaan',    `waspada_menular` = 0 WHERE `nama` = 'Nyeri perut / maag' AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Pencernaan',    `waspada_menular` = 1 WHERE `nama` = 'Mual / muntah'      AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Pencernaan',    `waspada_menular` = 1 WHERE `nama` = 'Diare'              AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Kulit',         `waspada_menular` = 1 WHERE `nama` = 'Ruam / gatal kulit' AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Kulit',         `waspada_menular` = 0 WHERE `nama` = 'Alergi'             AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Mata & telinga', `waspada_menular` = 1 WHERE `nama` = 'Sakit mata / telinga' AND `kelompok` IS NULL;

-- ---------------------------------------------------------------------
-- 3. Kategori lama: beri kelompok, tanpa mengubah nama atau ID
-- ---------------------------------------------------------------------
UPDATE `kategori_keluhan` SET `kelompok` = 'Demam',           `waspada_menular` = 1 WHERE `nama` = 'Demam'                  AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Pernapasan',      `waspada_menular` = 1 WHERE `nama` = 'Batuk / pilek'          AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Pernapasan',      `waspada_menular` = 0 WHERE `nama` = 'Sesak napas'            AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Neurologis/umum', `waspada_menular` = 0 WHERE `nama` = 'Sakit kepala / pusing'   AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Neurologis/umum', `waspada_menular` = 0 WHERE `nama` = 'Lemas / pingsan'        AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Cedera',          `waspada_menular` = 0 WHERE `nama` = 'Luka / lecet / benturan' AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Cedera',          `waspada_menular` = 0 WHERE `nama` = 'Terkilir / nyeri otot'  AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Gigi',            `waspada_menular` = 0 WHERE `nama` = 'Sakit gigi / mulut'     AND `kelompok` IS NULL;
UPDATE `kategori_keluhan` SET `kelompok` = 'Lain',            `waspada_menular` = 0 WHERE `nama` = 'Lain-lain'              AND `kelompok` IS NULL;

-- Dua kategori lama yang digantikan tiga/dua kategori baru. Baris dan ID
-- tetap ada supaya riwayat layanan lama masih terbaca; hanya dinonaktifkan.
UPDATE `kategori_keluhan`
   SET `kelompok` = 'Pencernaan', `waspada_menular` = 0, `aktif` = 0
 WHERE `nama` = 'Nyeri perut / mual' AND `kelompok` IS NULL;

UPDATE `kategori_keluhan`
   SET `kelompok` = 'Kulit', `waspada_menular` = 0, `aktif` = 0
 WHERE `nama` = 'Alergi / gatal' AND `kelompok` IS NULL;

-- ---------------------------------------------------------------------
-- 4. Jaring pengaman: kategori lain (buatan pengguna) tetap punya kelompok
-- ---------------------------------------------------------------------
UPDATE `kategori_keluhan` SET `kelompok` = 'Lain' WHERE `kelompok` IS NULL;
