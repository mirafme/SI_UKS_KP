# Panduan Deploy - Komputer UKS

Panduan ini untuk **memasang dan memperbarui** SI UKS di komputer UKS. Repo
bersifat **privat** dan pembaruan ditarik **secara manual** (tidak ada deploy
otomatis), supaya tidak ada perubahan yang masuk tanpa disadari.

Ganti `<AKUN>` dan `<REPO>` dengan akun dan nama repo GitHub yang dipakai.

---

## A. Pasang sekali (komputer baru)

### 1. Pasang perkakas

| Perkakas | Untuk apa | Catatan |
|---|---|---|
| Git for Windows | menarik kode dari GitHub | pilih "Git Credential Manager" saat memasang, agar login GitHub tersimpan |
| XAMPP (MariaDB) | basis data | MariaDB 10.4 sudah cukup; Apache opsional |
| PHP 8.2 | menjalankan aplikasi | sudah termasuk di XAMPP, atau pasang sendiri |

Pastikan `git` dan `php` bisa dipanggil dari Command Prompt / PowerShell baru:

```sh
git --version
php --version
```

### 2. Clone repo privat

```sh
cd C:\xampp\htdocs
git clone https://github.com/<AKUN>/<REPO>.git siuks
cd siuks
```

Saat pertama kali, Git Credential Manager akan meminta login GitHub lewat
peramban. Karena repo privat, login ini wajib.

### 3. Siapkan konfigurasi lokal

```sh
copy config\config.local.php.example config\config.local.php
```

Buka `config/config.local.php` dan sesuaikan bagian `db` bila berbeda dari
bawaan (`127.0.0.1:3306`, database `uks`, user `root`, tanpa kata sandi).

Berkas ini **tidak ikut di-commit** (lihat `.gitignore`), jadi aman memuat
kredensial khusus komputer ini.

### 4. Buat basis data (hanya sekali, saat masih kosong)

> **PERINGATAN.** Langkah ini hanya untuk basis data yang **masih kosong**.
> Menjalankan ulang `sql/schema.sql` pada basis data yang sudah terisi akan
> **menghapus semua data** (termasuk seluruh siswa). Untuk perubahan skema
> berikutnya, pakai `sql/migrasi/` - lihat bagian D.

```sh
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS uks CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
"C:\xampp\mysql\bin\mysql.exe" -u root uks < sql\schema.sql
"C:\xampp\mysql\bin\mysql.exe" -u root uks < sql\seed.sql
```

`seed.sql` membuat akun awal (kata sandi awal `uks12345`) beserta contoh master obat, tindakan, dan kategori keluhan. Saat pertama masuk, aplikasi **mewajibkan kata sandi diganti** sebelum modul lain bisa dibuka.

### 5. Impor daftar siswa

Daftar siswa resmi (mis. `BERSIH.xlsx`) **tidak ikut di dalam repo** karena
berisi data pribadi anak (nama + NISN). Salin berkas itu ke komputer UKS
**secara manual** (USB atau berbagi berkas internal), letakkan di folder
`DATA\`, lalu impor:

```sh
php tools\import-siswa.php --dry-run "DATA\BERSIH.xlsx"   :: uji dulu, tidak menyimpan
php tools\import-siswa.php "DATA\BERSIH.xlsx"             :: simpan sungguhan
```

Impor bersifat **idempoten**: NISN yang sudah ada dilewati, jadi aman diulang.

### 6. Jalankan aplikasi

Cara cepat (server bawaan PHP):

```sh
php -S localhost:8000 -t public
```

Buka <http://localhost:8000>.

Cara tetap (XAMPP/Apache): arahkan `DocumentRoot` ke folder **`public/`**,
**bukan** ke akar repo. Lihat `README.md` bagian "Dipasang permanen di komputer
UKS" untuk contoh konfigurasi.

---

## B. Memperbarui (rutin)

Setiap kali ada perubahan dari komputer pengembang:

```sh
cd C:\xampp\htdocs\siuks
powershell -ExecutionPolicy Bypass -File tools\perbarui.ps1
```

Skrip `tools/perbarui.ps1`:

1. menolak jalan bila ada perubahan lokal yang belum disimpan;
2. menarik pembaruan dengan `git pull --ff-only`;
3. memastikan server hidup di `http://localhost:8000`, dan menjalankannya bila
   belum.

Bila hanya ingin menarik kode tanpa mengurus server:

```sh
powershell -ExecutionPolicy Bypass -File tools\perbarui.ps1 -TanpaServer
```

Setelah menarik pembaruan, buka aplikasi di peramban dan pastikan halaman
Dashboard tampil normal. Bila ada perubahan skema pada rilis itu, jalankan
migrasinya (bagian D).

**Rilis modul Akun (pertama kali).** Rilis ini menambah kolom
`pengguna.harus_ganti_sandi`. Sebelum aplikasi dibuka, cadangkan basis data lalu
jalankan **hanya** berkas migrasi itu:

```sh
"C:\xampp\mysql\bin\mysql.exe" -u root uks < sql\migrasi\001-wajib-ganti-sandi.sql
```

Setelah migrasi, semua akun lama ditandai wajib ganti sandi. Saat masuk
berikutnya, setiap pengguna hanya bisa membuka halaman **Akun** sampai kata
sandinya diganti. Ini disengaja karena sandi `uks12345` tertulis di repo.

---

## C. Mencadangkan data (lakukan berkala)

Data ada di MariaDB, bukan di dalam repo. Cara paling aman adalah **ekspor**
lewat halaman Laporan, atau dump basis data:

```sh
"C:\xampp\mysql\bin\mysqldump.exe" -u root uks > "storage\backup\uks-%DATE%.sql"
```

Simpan salinan dump di luar komputer UKS (mis. flashdisk) supaya data siswa
tidak ikut hilang bila PC rusak.

---

## D. Mengubah skema (migrasi)

Jangan pernah menjalankan ulang `sql/schema.sql` pada basis data yang sudah
terisi. Untuk mengubah struktur setelah aplikasi dipakai:

1. **Cadangkan** basis data dulu (bagian C).
2. Tambahkan berkas baru di `sql/migrasi/` dengan nama `NNN-deskripsi.sql`
   (lihat `sql/migrasi/README.md` untuk aturannya).
3. Jalankan **hanya berkas itu**:

   ```sh
   "C:\xampp\mysql\bin\mysql.exe" -u root uks < sql\migrasi\001-wajib-ganti-sandi.sql
   ```

   Ganti nama berkas pada contoh di atas dengan migrasi yang sedang dipakai.
   Berkas migrasi bersifat idempoten bila ditulis dengan `IF NOT EXISTS`, tetapi
   tetap jalankan **hanya** berkas yang baru - bukan seluruh folder.

---

## E. Aturan yang tidak boleh dilanggar

- **Jangan commit data siswa.** Berkas daftar siswa berada di `DATA/`, yang
  **tidak dilacak git** (lihat `.gitignore`). Jangan `git add -f` berkas itu.
- **Jangan commit `config/config.local.php`.** Berkas ini kredensial komputer,
  bukan kode; sudah masuk `.gitignore`.
- **Repo tetap privat.** Berkas di dalam repo (mis. `config/config.php`,
  `sql/*.sql`, `DATA/` bila pernah tersalin) tidak untuk dibagikan ke luar.
- **Jangan mengarahkan `DocumentRoot` ke akar repo.** Arahkan ke `public/`.
- **Jangan membiarkan `'debug' => true`** saat aplikasi dipakai sehari-hari.
