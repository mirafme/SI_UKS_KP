# Migrasi Skema

Folder ini menampung **perubahan skema** untuk basis data yang **sudah berisi
data**. Tujuannya satu: mengubah struktur tanpa pernah menyentuh baris yang
sudah ada.

## Aturan penting

**JANGAN menjalankan ulang `sql/schema.sql` ke basis data `uks` yang sudah
terpakai.** Berkas itu membuat ulang tabel dari nol dan akan **menghapus data**
(termasuk 52 siswa). `sql/schema.sql` hanya dipakai sekali, saat pertama kali
membuat basis data di komputer baru.

Untuk mengubah skema setelah aplikasi dipakai, tambahkan berkas migrasi di
sini, lalu jalankan **hanya berkas itu**:

```sh
"C:\xampp\mysql\bin\mysql.exe" -u root uks < sql/migrasi/001-tambah-kolom-contoh.sql
```

Selalu **cadangkan dulu** basis data sebelum menjalankan migrasi apa pun.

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
