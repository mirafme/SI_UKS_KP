# Migrasi Skema

Folder ini menampung **perubahan skema** untuk basis data yang **sudah berisi
data**. Tujuannya satu: mengubah struktur tanpa pernah menyentuh baris yang
sudah ada.

## Aturan penting

**JANGAN menjalankan ulang `sql/schema.sql` ke basis data `uks_kp` yang sudah
terpakai.** Berkas itu membuat ulang tabel dari nol dan akan **menghapus data**
(termasuk seluruh siswa). `sql/schema.sql` hanya dipakai sekali, saat pertama
kali membuat basis data di komputer baru.

Untuk mengubah skema setelah aplikasi dipakai, tambahkan berkas migrasi di
sini, lalu jalankan **hanya berkas itu**:

```sh
"C:\xampp\mysql\bin\mysql.exe" -u root uks_kp < sql/migrasi/002-master-keluhan.sql
```

Selalu **cadangkan dulu** basis data sebelum menjalankan migrasi apa pun.

## Catatan MariaDB

Migrasi di folder ini ditujukan untuk **MariaDB** (XAMPP), bukan MySQL 8.0.
Berkas boleh memakai `ADD COLUMN IF NOT EXISTS`, `INSERT IGNORE`, dan sintaks
MariaDB lain yang belum tentu tersedia di MySQL. Bila suatu saat pindah ke
MySQL, tulis ulang migrasinya dan uji di basis data salinan.

## Penamaan

```
NNN-deskripsi-singkat.sql
```

- `NNN` - nomor urut tiga digit, mulai dari `001`, naik satu per migrasi.
- `deskripsi-singkat` - huruf kecil, dipisah tanda hubung, menjelaskan maksud.

Contoh: `001-tambah-catatan-pulang.sql`, `002-tabel-obat-stok.sql`.

Nomor dipakai untuk urutan, bukan tanggal. Jangan mengubah nomor migrasi yang
sudah dijalankan di komputer UKS; buat nomor baru bila perlu menyesuaikan.

## Isi berkas migrasi

- **Idempoten bila bisa.** Pakai `IF NOT EXISTS` / `IF EXISTS` supaya aman
  dijalankan ulang bila sempat gagal di tengah jalan.
- **Satu migrasi, satu maksud.** Jangan menggabungkan beberapa perubahan yang
  tidak berhubungan.
- **Sertakan cara kembali** (rollback) sebagai komentar di dalam berkas, supaya
  perbaikan bisa dibalik tanpa menebak.
- Perubahan yang mengubah arti data (mis. mengisi kolom baru dari kolom lama)
  harus ditulis eksplisit di komentar, termasuk asumsi yang dipakai.

## Sudah diterapkan (jangan dijalankan lagi)

Perubahan berikut sudah menyatu ke `sql/schema.sql` lewat commit sebelumnya;
daftar ini hanya penanda sejarah, bukan daftar berkas migrasi yang ada:

- Bekukan kelas per baris layanan - kolom `layanan.kelas_saat_itu`
  (keputusan PRD no. 26).
- Jejak pembatalan layanan - kolom `layanan.void`, `void_oleh`, `void_pada`,
  `alasan_void` (keputusan PRD no. 27).

## Berkas migrasi yang ada

- `001-wajib-ganti-sandi.sql` - menambah kolom `pengguna.harus_ganti_sandi`
  (PRD no. 34). Wajib dijalankan pada basis data yang sudah terisi sebelum
  rilis modul Akun dipakai.
- `002-master-keluhan.sql` - menambah `kategori_keluhan.kelompok`,
  `kategori_keluhan.waspada_menular`, dan `tindakan.wajib_obat`; mengisi
  kelompok kategori lama; menambah kategori baru; menonaktifkan dua kategori
  yang digantikan; serta menandai tindakan `Obat` sebagai `wajib_obat = 1`.
  Tidak mengubah baris `layanan`.
- `003-siklus-kasus-gejala.sql` - menambah kolom penutupan kasus
  (`layanan.hasil_akhir`, `selesai_pada`, `ditutup_oleh`), tabel
  `layanan_peristiwa` (append-only), master `gejala`, dan relasi
  `layanan_gejala`; mengisi 21 gejala awal. Tidak mengubah baris `layanan`
  dan tidak backfill data lama (PRD no. 38). Rollback-nya ada di komentar
  kepala berkas dan akan menghapus seluruh isi peristiwa/gejala/penutupan.
- `004-presensi-laporan-harian.sql` - menambah `pengguna.shift_mulai` dan
  `pengguna.shift_selesai` (keduanya **NULL**, belum diatur), tabel
  `presensi_kerja`, `laporan_harian`, serta tabel peristiwa append-only
  `presensi_kerja_peristiwa` dan `laporan_harian_peristiwa`. Tidak mengisi
  shift otomatis dan tidak mengubah baris `layanan`. Jalankan lebih dulu pada
  `uks_kp` (salinan proyek ini); jangan pernah menjalankan ke basis data proyek
  lain tanpa cadangan.
- `002-verifikasi-angka.sql` - **bukan migrasi**. Kueri baca untuk membandingkan
  angka Dashboard/Laporan sebelum dan sesudah `002`.
