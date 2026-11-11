-- =====================================================================
-- 001 - Wajib ganti kata sandi
--
-- Menambah penanda pada akun. Akun yang sudah ada ikut terisi 1 karena
-- semuanya masih memakai kata sandi bawaan yang tertulis di repo.
-- Setelah pengguna mengganti sandinya, aplikasi mengisi kolom ini 0.
--
-- Idempoten di MariaDB (XAMPP). Jalankan hanya berkas ini pada basis data
-- yang sudah terisi; JANGAN menjalankan ulang sql/schema.sql.
--
-- Rollback:
--   ALTER TABLE `pengguna` DROP COLUMN `harus_ganti_sandi`;
-- =====================================================================

ALTER TABLE `pengguna`
  ADD COLUMN IF NOT EXISTS `harus_ganti_sandi` TINYINT(1) NOT NULL DEFAULT 1 AFTER `aktif`;
