-- =====================================================================
-- 002 - VERIFIKASI ANGKA (BUKAN MIGRASI)
--
-- Berkas ini hanya berisi kueri baca (SELECT) untuk membandingkan angka
-- Dashboard/Laporan sebelum dan sesudah migrasi 002. Tidak mengubah data.
--
-- Cara pakai (dari folder root proyek, Windows/XAMPP):
--   "C:\xampp\mysql\bin\mysql.exe" -u root -N -B uks_kp     < sql/migrasi/002-verifikasi-angka.sql > storage/tmp/angka-uks-kp.txt
--   "C:\xampp\mysql\bin\mysql.exe" -u root -N -B uks_uji_kp < sql/migrasi/002-verifikasi-angka.sql > storage/tmp/angka-uks-uji-kp.txt
--   Compare-Object (Get-Content storage/tmp/angka-uks-kp.txt) (Get-Content storage/tmp/angka-uks-uji-kp.txt)
--
-- Keluaran harus IDENTIK. Migrasi 002 hanya menambah kolom master dan
-- menambah/menonaktifkan kategori; tidak ada baris layanan yang berubah.
-- =====================================================================

SELECT 'ringkas', 'layanan_sah', COUNT(*) FROM layanan WHERE void = 0;
SELECT 'ringkas', 'layanan_void', COUNT(*) FROM layanan WHERE void = 1;
SELECT 'ringkas', 'siswa', COUNT(*) FROM siswa;
SELECT 'ringkas', 'obat_relasi_sah', COUNT(*)
  FROM layanan_obat lo JOIN layanan l ON l.id = lo.layanan_id WHERE l.void = 0;
SELECT 'ringkas', 'tindakan_relasi_sah', COUNT(*)
  FROM layanan_tindakan lt JOIN layanan l ON l.id = lt.layanan_id WHERE l.void = 0;

SELECT 'status', COALESCE(status, 'di_uks'), COUNT(*)
  FROM layanan WHERE void = 0
  GROUP BY COALESCE(status, 'di_uks')
  ORDER BY 2;

SELECT 'kategori_id', COALESCE(kategori_keluhan_id, 0), COUNT(*)
  FROM layanan WHERE void = 0
  GROUP BY COALESCE(kategori_keluhan_id, 0)
  ORDER BY 2;

SELECT 'kategori_nama', COALESCE(k.nama, '(belum dikategorikan)'), COUNT(*)
  FROM layanan l
  LEFT JOIN kategori_keluhan k ON k.id = l.kategori_keluhan_id
  WHERE l.void = 0
  GROUP BY k.nama
  ORDER BY 2;

SELECT 'bulan', DATE_FORMAT(tanggal_layanan, '%Y-%m'), COUNT(*)
  FROM layanan WHERE void = 0
  GROUP BY DATE_FORMAT(tanggal_layanan, '%Y-%m')
  ORDER BY 2;

SELECT 'kelas', COALESCE(kelas_saat_itu, ''), COUNT(*)
  FROM layanan WHERE void = 0
  GROUP BY COALESCE(kelas_saat_itu, '')
  ORDER BY 2;

SELECT 'jendela', 'hari_ini', COUNT(*)
  FROM layanan WHERE void = 0 AND tanggal_layanan = CURDATE();
SELECT 'jendela', '14_hari', COUNT(*)
  FROM layanan WHERE void = 0
    AND tanggal_layanan BETWEEN DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND CURDATE();
