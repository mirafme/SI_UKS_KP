-- =====================================================================
-- SI UKS - Data Awal (seed)
--
-- PERHATIAN: kata sandi awal semua akun adalah:  uks12345
-- Segera ganti setelah aplikasi dipakai (reset oleh Kepala UKS).
--
-- Akun:
--   kepala   -> Rama   (Kepala UKS)
--   admin    -> Helmi  (Kepala UKS / admin sistem)
--   petugas  -> Petugas UKS
-- =====================================================================

INSERT INTO `pengguna` (`nama`, `username`, `password_hash`, `role`) VALUES
('Rama',        'kepala',  '$2y$10$HkZ1auqB18sKGoB81KkGfelzFjVXtzF7I3BZVSArhwDvXh4Z0qyhG', 'kepala_uks'),
('Helmi',       'admin',   '$2y$10$MxuWwZXddi9Iq5beuiEQ.ORdi/maVG2uzeGQjbIta9A7CKpd2YKVS', 'kepala_uks'),
('Petugas UKS', 'petugas', '$2y$10$j0ECHrNsZ81TgYj3LjEZ8OirmMEWWH2tXb4y9sAF9uTRcMlGNWQe2', 'petugas_uks');

-- Contoh awal (sisanya diisi lewat aplikasi)
INSERT INTO `tindakan` (`nama`) VALUES ('P3K luka ringan'), ('Kompres');
INSERT INTO `obat` (`nama`, `dosis`) VALUES ('Paracetamol', '500 mg'), ('Antasida', '1 tablet');

-- Kategori keluhan (keluhan utama) - kunci untuk analisis trend.
-- Sengaja dibatasi supaya setiap kategori cukup sering terpakai; kategori
-- yang terlalu banyak membuat analisis kembali berserakan.
INSERT INTO `kategori_keluhan` (`nama`) VALUES
  ('Demam'),
  ('Batuk / pilek'),
  ('Sakit kepala / pusing'),
  ('Nyeri perut / mual'),
  ('Luka / lecet / benturan'),
  ('Terkilir / nyeri otot'),
  ('Lemas / pingsan'),
  ('Sesak napas'),
  ('Alergi / gatal'),
  ('Sakit gigi / mulut'),
  ('Lain-lain');
