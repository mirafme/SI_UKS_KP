# SI UKS

Sistem Informasi Unit Kesehatan Sekolah untuk **Kafila IIS**.

Dirancang dan dikembangkan oleh **Helmi Rafif**.

Aplikasi web **lokal** (tanpa hosting): siap dijalankan di satu PC UKS dan
disiapkan agar dapat diakses lewat jaringan sekolah.

## Teknologi

- PHP 8.2 (tanpa framework, struktur ringan)
- MySQL / MariaDB (via PDO)
- Tailwind CSS v4 (browser build, disimpan lokal di `public/assets/js/tailwind.js`)
- Font: Plus Jakarta Sans + JetBrains Mono (via Google Fonts)

## Menjalankan (pengembangan)

### 1. Siapkan basis data

Pastikan MySQL/MariaDB berjalan (proyek ini diuji dengan XAMPP MariaDB 10.4),
lalu dari folder root proyek:

```sh
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS uks_kp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
"C:\xampp\mysql\bin\mysql.exe" -u root uks_kp -e "source sql/schema.sql"
"C:\xampp\mysql\bin\mysql.exe" -u root uks_kp -e "source sql/seed.sql"
```

Proyek ini memakai basis data **`uks_kp`**, terpisah dari `uks` dan `uks_uji`
milik proyek lain di folder `UKSWEBKU`. Basis data pengujiannya adalah
**`uks_uji_kp`**. Jangan mengarahkan proyek ini ke basis data proyek tersebut.

Sesuaikan kredensial di `config/config.php` bila perlu (bagian `db`). Untuk
pengaturan khusus satu komputer tanpa mengubah berkas yang dilacak git, salin
`config/config.local.php.example` menjadi `config/config.local.php` lalu
sesuaikan - berkas itu dibaca otomatis dan tidak ikut di-commit.

### 2. Jalankan server

Untuk pengembangan di komputer sendiri:

```sh
php -S localhost:8001 -t public
```

Lalu buka <http://localhost:8001>. Port 8001 sengaja dipakai agar tidak
bentrok dengan server proyek lain. Bila port itu terpakai, pilih port lain dan
sesuaikan alamatnya.

#### Dipasang permanen di komputer UKS (XAMPP/Apache)

Cara yang benar: arahkan `DocumentRoot` ke folder `public/`, **bukan** ke akar repo.
Di komputer UKS, seluruh langkah ini diotomatisasi sekali oleh
`tools/pasang-apache.ps1` (VirtualHost + layanan Windows + firewall + alamat
untuk perangkat lain di WiFi yang sama) - panduan lengkap di `docs/deploy.md`
bagian F.

```apache
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/siuks/public"
    <Directory "C:/xampp/htdocs/siuks/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Kenapa penting: bila `DocumentRoot` salah diarahkan ke akar repo, maka
`config/config.php` (kredensial basis data) dan `DATA/BERSIH.xlsx` (nama + NISN
siswa, bila berkasnya ada di komputer ini) bisa diunduh siapa saja di jaringan.
Dua berkas `.htaccess` sudah disiapkan sebagai jaring pengaman (`.htaccess` di
akar repo dan di `public/`), tetapi mengarahkan `DocumentRoot` ke `public/`
adalah cara yang benar.

Pastikan juga `config/config.php` berisi `'debug' => false` saat dipakai sehari-hari.
Bila `'debug' => true`, pesan galat PHP akan tampil ke layar - hanya untuk menelusuri
masalah di komputer pengembang.

### 3. Akun awal

| Nama | Username | Peran | Kata sandi |
|---|---|---|---|
| Rama | `kepala` | Kepala UKS | `uks12345` |
| Helmi | `admin` | Kepala UKS (admin) | `uks12345` |
| Petugas UKS | `petugas` | Petugas UKS | `uks12345` |

> Sandi `uks12345` ada di dalam repo ini, jadi hanya dipakai untuk **masuk
> pertama**. Aplikasi akan meminta kata sandi diganti sebelum modul lain bisa
> dibuka. Jangan menonaktifkan atau mengganti akun lewat basis data setelah
> pemakaian nyata; gunakan halaman **Kelola Akun**.

Setelah sandi diganti, Kepala UKS dapat menambah akun, mengubah nama/nama
pengguna akun lain, mereset sandi, serta mengaktifkan/menonaktifkan akun lewat
menu **Kelola Akun**. Petugas UKS melihat menu **Akun Saya** untuk mengubah nama,
nama pengguna, dan sandinya sendiri. Mengubah identitas akun sendiri selalu
meminta kata sandi saat ini. Akun tidak pernah dihapus, dan akun yang sedang
dipakai tidak dapat menonaktifkan dirinya sendiri.

### 4. Data demo untuk Analitik (opsional)

Halaman **Analitik** butuh riwayat beberapa bulan agar tren dan pembanding
punya arti. Untuk pengembangan/demo, sediakan data contoh deterministik
(sekitar 13 bulan, 900-an layanan):

```sh
# lihat rencana tanpa menyimpan
php tools/seed-demo.php --dry-run

# isi data demo
php tools/seed-demo.php

# hapus lagi sebelum dipakai dengan data sungguhan
php tools/hapus-demo.php
```

Pengaman:

- Seeder **menolak berjalan** bila sudah ada layanan non-demo, supaya data
  contoh tidak tercampur diam-diam. Pada basis data uji, tambahkan
  `--izinkan-campur`.
- Baris demo ditandai di tabel `_seed_demo`; menjalankan seeder ulang
  membersihkan demo lama lebih dulu (idempoten).
- Selama data demo ada, halaman Analitik menampilkan badge **Data demo**.

Saat data demo dipakai, tanggal layanan bisa mendahului `digital_start_date`.
Itu artefak demo, bukan riwayat asli; penjelasannya juga ada di bagian
**Cara membaca angka ini** pada halaman Analitik.

## Presensi Kerja UKS & Laporan Harian

Menu **Presensi** (`/presensi`, Petugas UKS) adalah kontrol SOP pelaporan. Alurnya tiga langkah:

1. **Datang** — dicatat sekali per tanggal.
2. **Laporan harian** — ringkasan kunjungan dihitung otomatis dari `layanan` pegawai itu pada tanggal bersangkutan (`void = 0`); bila nihil, konfirmasi eksplisit lalu submit. Isi ringkasan tidak diketik ulang.
3. **Pulang** — server menolak bila laporan belum `submitted`. Aturan dicek ulang di dalam transaksi, jadi akses langsung ke rute tetap ditolak.

Kepala UKS dikecualikan dari presensi dan laporan petugas. Halaman **Kepatuhan** (`/kepatuhan`) dipakai untuk mengatur shift, menandai hari "tidak bertugas" beserta keterangan, membuka kunci pulang dengan alasan, membuka kembali laporan dengan alasan, dan melihat penanda terlambat/pulang awal. Shift sengaja dibiarkan kosong oleh migrasi: selama belum diatur, penanda tidak dihitung dan halaman menampilkan peringatan. Kunci darurat hanya berlaku **sekali** per pegawai per tanggal; jejak pembukanya tetap permanen.

Perubahan laporan/presensi tidak pernah dihapus. Setiap submit, pembukaan kembali, kunci, datang, pulang, dan perubahan status hari ditulis ke tabel peristiwa append-only. Identitas pegawai selalu diambil dari sesi, sehingga field `pengguna_id` yang dikirim form diabaikan. Fitur WhatsApp sudah dihapus; tidak ada tombol, skrip, atau kelas terkait.

Skema untuk basis data yang sudah terisi ditambahkan lewat `sql/migrasi/004-presensi-laporan-harian.sql` — **jalankan berkas migrasi**, bukan `sql/schema.sql` lagi.

## Pengujian

Jalankan dari akar repo dengan variabel lingkungan penentu basis data uji:

```powershell
$env:UKS_DB_NAME = 'uks_uji_kp'
php tests/MasterKeluhanTest.php
php tests/SiklusKasusTest.php
php tests/StarSchemaExportTest.php
php tests/PresensiLaporanHarianTest.php
php tests/SmokePresensiHttpTest.php
php tests/AkunTest.php
php tests/SmokeAkunHttpTest.php
```

`UKS_DB_NAME` ditangani di `src/Database.php` dan diwariskan ke `php -S` yang
dipicu smoke test. Tanpa variabel itu, web memakai `uks_kp` seperti biasa.

`PresensiLaporanHarianTest.php` memakai transaksi + rollback dan pengaman nama basis data. `SmokePresensiHttpTest.php` menjalankan `php -S` sungguhan lalu membuktikan: pulang tanpa laporan `submitted` ditolak, pulang sesudah submit berhasil, dan pegawai A tidak dapat submit atas nama B. Keduanya **hanya boleh dijalankan pada `uks_uji_kp`** dan tidak pernah menyentuh `uks_kp`, `uks`, atau `uks_uji`. Smoke test membuat akun uji sementara dan menonaktifkannya di akhir; baris presensi/laporan uji sengaja dibiarkan sebagai jejak (tanpa reset, tanpa hard delete).

## Deploy ke komputer UKS

Repo ini **privat** dan pembaruan ditarik **manual** di komputer UKS. Panduan
lengkap (pasang, buat basis data, impor siswa, memperbarui, migrasi skema):
lihat **[`docs/deploy.md`](docs/deploy.md)**.

Ringkasnya, untuk memperbarui komputer UKS:

```sh
powershell -ExecutionPolicy Bypass -File tools\perbarui.ps1
```

## Struktur

```
config/config.php        Konfigurasi aplikasi (nama, versi, sekolah, zona, db)
config/config.local.php  Override lokal per komputer (tidak di-commit)
src/bootstrap.php        Titik awal bersama (sesi, kelas inti, runtime)
src/helpers.php          Helper: config(), e(), view(), render(), csrf, flash
src/Database.php         Koneksi PDO
src/Auth.php             Login, peran, status akun, keluar otomatis 30 menit
src/Presensi.php         Presensi Kerja UKS, shift, kepatuhan, jejak peristiwa
src/LaporanHarian.php    Laporan Kerja Harian, submit/buka kembali, hook layanan
src/Akun.php             Data & aturan akun (ganti sandi, identitas, reset, aktif/nonaktif)
src/Analitik.php         Kueri & kesimpulan halaman Analitik
src/Chart.php            Grafik SVG hasil server (batang/kolom)
src/DemoSeed.php         Pembuat data demo deterministik
templates/layout.php     Kerangka HTML utama
templates/partials/      Bagian yang dipakai ulang (head + token desain)
templates/auth/login.php Halaman Login
templates/akun/          Kelola Akun / Akun Saya
templates/dashboard/     Dashboard operasional
templates/presensi/      Presensi Kerja UKS (datang → laporan → pulang)
templates/kepatuhan/     Kepatuhan: shift, tidak bertugas, buka kunci/laporan
templates/analitik/      Halaman Analitik (BI)
templates/errors/404.php Halaman tidak ditemukan
public/index.php         Front controller + routing + CSRF
public/assets/           CSS, JS, gambar
sql/schema.sql           Struktur tabel
sql/seed.sql             Data awal (akun, contoh master)
sql/migrasi/             Perubahan skema untuk basis data yang sudah terisi (004 = presensi + laporan harian)
tests/                   Pengujian otomatis; pengaman basis data uks_uji_kp
src/Xlsx.php             Pembaca .xlsx sederhana (tanpa Composer)
src/SiswaImport.php      Pengubah baris Excel -> data siswa + simpan
tools/import-siswa.php   Skrip impor daftar siswa resmi (.xlsx)
tools/seed-demo.php      Isi data contoh Dashboard/Analitik
tools/hapus-demo.php     Hapus data contoh
tools/perbarui.ps1       Tarik pembaruan (git pull) + pastikan server hidup
DATA/                    Berkas sumber siswa (data pribadi - tidak di-commit)
storage/backup/          Tujuan cadangan basis data harian
docs/deploy.md           Cara memasang & memperbarui di komputer UKS
docs/ANALITIK.md         Kamus metrik & aturan halaman Analitik
docs/                    Brief desain, prompt Lovable, ERD, laporan audit
```

## Impor daftar siswa resmi

Daftar siswa masuk lewat **jalur terkontrol** (bukan entri manual bebas).
Sumbernya berkas `.xlsx` resmi dari sekolah, mis. `DATA/BERSIH.xlsx`.

```sh
# uji dulu tanpa menyimpan
php tools/import-siswa.php --dry-run "DATA/BERSIH.xlsx"

# simpan sungguhan
php tools/import-siswa.php "DATA/BERSIH.xlsx"
```

Sifatnya **idempoten**: NISN yang sudah ada dilewati, jadi boleh dijalankan
ulang tanpa membuat data ganda. Kolom yang dikenali: **NISN**, **Nama Santri**
(atau Nama Siswa / Nama), dan **Kelas** (atau Rombel). Nama kolom dicari
otomatis, tidak bergantung urutan. Bila kolom Kelas kosong, nama sheet dipakai
sebagai kelas (mis. sheet `7a` → `7A`).

## Analitik

Menu **Analitik** (`/dashboard/analitik`) adalah tampilan BI terpisah dari
Dashboard operasional. Halaman ini menyusun kesimpulan lebih dulu, lalu
menampilkan bukti: KPI, arah kunjungan, pola hari, Pareto kategori, kelas,
kunjungan berulang, status & suhu, obat & tindakan, mutu data, dan metodologi.

- Periode kalender dapat dikelompokkan berdasarkan bulan, semester, atau tahun.
- Pilihan periode mengikuti rentang data yang tersedia; semester ganjil Juli-Desember
  dan semester genap Januari-Juni.
- Filter: kategori, kelas, status; dijalankan lewat tombol **Terapkan**.
- Hanya layanan sah (`void = 0`) dan `tanggal_layanan` yang dihitung.
- Kesimpulan arah ditahan bila sampel < 20 kunjungan atau pembanding belum
  tercakup penuh oleh data.
- Tanpa filter, angka kategori sama dengan rekap Laporan.

Arti setiap metrik dan batas tafsirnya ada di
**[`docs/ANALITIK.md`](docs/ANALITIK.md)**.

## Token desain

Semua warna, radius, dan shadow didefinisikan **satu kali** di
`templates/partials/head.php` (blok `@theme`). Untuk mengubah tampilan,
ubah nilainya di sana, bukan tersebar di tiap halaman.

## Catatan

- Autentikasi sudah terhubung ke basis data (PDO + `password_hash`/`password_verify`).
- Form login memakai token CSRF; sesi berakhir otomatis setelah 30 menit menganggur.
- Data siswa kelas 7 (52 siswa) sudah masuk lewat `tools/import-siswa.php`.
- Halaman `/dashboard` menampilkan kartu "Hari Ini" dengan satu aksi yang relevan dengan status presensi dan laporan harian petugas.
- Font masih diambil dari Google Fonts. Untuk pemakaian sepenuhnya offline,
  font perlu disimpan lokal (menyusul).
- Tailwind memakai browser build (`public/assets/js/tailwind.js`); CSS diproses
  di browser. Ringan untuk skala aplikasi ini.
