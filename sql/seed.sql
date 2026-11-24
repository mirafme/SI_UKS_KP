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
INSERT INTO `tindakan` (`nama`, `wajib_obat`) VALUES
  ('P3K luka ringan', 0),
  ('Kompres', 0),
  ('Obat', 1);
INSERT INTO `obat` (`nama`, `dosis`) VALUES ('Paracetamol', '500 mg'), ('Antasida', '1 tablet');

-- Gejala terstruktur (opsional, boleh lebih dari satu per kunjungan).
INSERT INTO `gejala` (`nama`) VALUES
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

-- Kategori keluhan (keluhan utama) - kunci untuk analisis trend.
-- Sengaja dibatasi supaya setiap kategori cukup sering terpakai; kategori
-- yang terlalu banyak membuat analisis kembali berserakan.
--
-- Dua kategori lama tetap ada dengan aktif = 0 karena sudah digantikan:
-- 'Nyeri perut / mual' -> maag, mual/muntah, diare; 'Alergi / gatal' -> ruam, alergi.
INSERT INTO `kategori_keluhan` (`nama`, `kelompok`, `waspada_menular`, `aktif`) VALUES
  ('Demam',                  'Demam',           1, 1),
  ('Batuk / pilek',          'Pernapasan',      1, 1),
  ('Sakit tenggorokan',      'Pernapasan',      1, 1),
  ('Sesak napas',            'Pernapasan',      0, 1),
  ('Nyeri perut / maag',     'Pencernaan',      0, 1),
  ('Mual / muntah',          'Pencernaan',      1, 1),
  ('Diare',                  'Pencernaan',      1, 1),
  ('Nyeri perut / mual',     'Pencernaan',      0, 0),
  ('Sakit kepala / pusing',  'Neurologis/umum', 0, 1),
  ('Lemas / pingsan',        'Neurologis/umum', 0, 1),
  ('Ruam / gatal kulit',     'Kulit',           1, 1),
  ('Alergi',                 'Kulit',           0, 1),
  ('Alergi / gatal',         'Kulit',           0, 0),
  ('Luka / lecet / benturan', 'Cedera',         0, 1),
  ('Terkilir / nyeri otot',  'Cedera',          0, 1),
  ('Sakit mata / telinga',   'Mata & telinga',  1, 1),
  ('Sakit gigi / mulut',     'Gigi',            0, 1),
  ('Lain-lain',              'Lain',            0, 1);
