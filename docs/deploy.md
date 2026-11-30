# Panduan Deploy - Komputer UKS

Panduan ini untuk **memasang dan memperbarui** SI UKS di komputer UKS. Repo
bersifat **privat** dan pembaruan ditarik **secara manual** (tidak ada deploy
otomatis), supaya tidak ada perubahan yang masuk tanpa disadari.

Ganti `<AKUN>` dan `<REPO>` dengan akun dan nama repo GitHub yang dipakai
(proyek ini: `SI_UKS_KP`). Proyek ini memakai basis data **`uks_kp`** dan,
untuk pengujian, **`uks_uji_kp`**. Keduanya terpisah dari `uks`/`uks_uji` milik
proyek lain di folder `UKSWEBKU`; jangan mencampur keduanya.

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
bawaan (`127.0.0.1:3306`, database `uks_kp`, user `root`, tanpa kata sandi).

Berkas ini **tidak ikut di-commit** (lihat `.gitignore`), jadi aman memuat
kredensial khusus komputer ini.

Untuk pemakaian sehari-hari **jangan memakai `root` tanpa kata sandi**. Buat
user basis data khusus aplikasi (dan user terpisah untuk migrasi) seperti pada
bagian E, lalu isi `username`/`password` di `config/config.local.php`.

### 4. Buat basis data (hanya sekali, saat masih kosong)

> **PERINGATAN.** Langkah ini hanya untuk basis data yang **masih kosong**.
> Menjalankan ulang `sql/schema.sql` pada basis data yang sudah terisi akan
> **menghapus semua data** (termasuk seluruh siswa). Untuk perubahan skema
> berikutnya, pakai `sql/migrasi/` - lihat bagian D.

```sh
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS uks_kp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
"C:\xampp\mysql\bin\mysql.exe" -u root uks_kp < sql\schema.sql
"C:\xampp\mysql\bin\mysql.exe" -u root uks_kp < sql\seed.sql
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

Cara cepat untuk mencoba (server bawaan PHP, hanya bisa dibuka dari komputer
itu sendiri):

```sh
php -S localhost:8001 -t public
```

Buka <http://localhost:8001>. Port 8001 dipakai agar tidak bentrok dengan
server proyek lain; ganti bila perlu.

Cara tetap di komputer UKS: jalankan **sekali** skrip pasang dari jendela
PowerShell **Administrator**:

```sh
powershell -ExecutionPolicy Bypass -File tools\pasang-apache.ps1
```

Skrip itu mengatur Apache XAMPP supaya SI UKS melayani port 80 (arah
`DocumentRoot` ke folder **`public/`**, bukan akar repo), memasang Apache +
MariaDB sebagai layanan Windows yang menyala sendiri saat komputer dinyalakan,
membuka firewall, lalu mencetak alamat untuk perangkat lain di WiFi yang sama.
Detailnya di bagian G. Contoh konfigurasi manualnya ada di `README.md` bagian
"Dipasang permanen di komputer UKS".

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
3. memastikan server melayani aplikasi; bila belum, layanan Windows (hasil
   `tools\pasang-apache.ps1`) dinyalakan, atau server bawaan PHP dijalankan.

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
"C:\xampp\mysql\bin\mysql.exe" -u root uks_kp < sql\migrasi\001-wajib-ganti-sandi.sql
```

Setelah migrasi, semua akun lama ditandai wajib ganti sandi. Saat masuk
berikutnya, setiap pengguna hanya bisa membuka halaman **Akun** sampai kata
sandinya diganti. Ini disengaja karena sandi `uks12345` tertulis di repo.

**Rilis Fase 2 (siklus kasus dan gejala terstruktur).** Rilis ini menambah
kolom `layanan.hasil_akhir`, `layanan.selesai_pada`, `layanan.ditutup_oleh`,
tabel `layanan_peristiwa`, master `gejala`, dan relasi `layanan_gejala`.
Cadangkan basis data (bagian C), lalu jalankan **hanya** migrasi `003`:

```sh
"C:\xampp\mysql\bin\mysql.exe" -u root uks_kp < sql\migrasi\003-siklus-kasus-gejala.sql
```

Migrasi ini idempoten, tidak mengubah baris `layanan`, dan tidak mengisi data
lama. Setelah itu jalankan sekali lagi untuk membuktikan tidak ada galat dan
tidak ada data ganda. Angka Dashboard/Laporan/Analitik harus tetap sama
sebelum dan sesudah migrasi.

---

## C. Mencadangkan data dan menguji restore (lakukan berkala)

Data ada di MariaDB, bukan di dalam repo. Cara paling aman adalah **ekspor**
lewat halaman Laporan, atau dump basis data. Lakukan **sebelum** menjalankan
migrasi apa pun.

### C.1 Membuat cadangan

Buka Command Prompt / PowerShell di komputer UKS, lalu:

```sh
mkdir storage\backup
"C:\xampp\mysql\bin\mysqldump.exe" -u root --single-transaction --routines --triggers uks_kp > "storage\backup\uks-kp-2026-11-21.sql"
```

Ganti tanggal pada nama berkas. `--single-transaction` membuat dump konsisten
tanpa mengunci tabel InnoDB; `--routines --triggers` ikut menyertakan objek
basis data bila ada. Simpan salinan dump di luar komputer UKS (mis. flashdisk)
supaya data siswa tidak ikut hilang bila PC rusak.

### C.2 Menguji restore ke basis data uji

**Jangan pernah** me-restore dump ke `uks_kp` saat aplikasi sedang dipakai:
semua data yang lebih baru akan tertimpa. Uji restore selalu ke basis data uji
`uks_uji_kp` milik proyek ini. **Jangan** memakai `uks` atau `uks_uji` milik
proyek lain di folder `UKSWEBKU`:

```sh
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS uks_uji_kp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
"C:\xampp\mysql\bin\mysql.exe" -u root uks_uji_kp < "storage\backup\uks-kp-2026-11-21.sql"
```

Periksa hasilnya:

```sh
"C:\xampp\mysql\bin\mysql.exe" -u root -e "SELECT COUNT(*) AS layanan FROM uks_uji_kp.layanan; SELECT COUNT(*) AS siswa FROM uks_uji_kp.siswa;"
```

Angka `layanan` dan `siswa` harus sama dengan sumber cadangannya. Setelah
yakin, basis data uji (`uks_uji_kp`) boleh dibiarkan untuk pengujian berikutnya.
Jangan menghapus `uks`, `uks_uji`, atau basis data proyek lain.

---

## D. Mengubah skema (migrasi)

Jangan pernah menjalankan ulang `sql/schema.sql` pada basis data yang sudah
terisi. Untuk mengubah struktur setelah aplikasi dipakai:

1. **Cadangkan** basis data dulu dan uji restore-nya (bagian C).
2. Tambahkan berkas baru di `sql/migrasi/` dengan nama `NNN-deskripsi.sql`
   (lihat `sql/migrasi/README.md` untuk aturannya).
3. Jalankan **hanya berkas itu**:

   ```sh
   "C:\xampp\mysql\bin\mysql.exe" -u root uks_kp < sql\migrasi\002-master-keluhan.sql
   ```

   Ganti nama berkas pada contoh di atas dengan migrasi yang sedang dipakai.
   Berkas migrasi bersifat idempoten bila ditulis dengan `IF NOT EXISTS`, tetapi
   tetap jalankan **hanya** berkas yang baru - bukan seluruh folder.

4. Jalankan sekali lagi untuk membuktikan idempoten (tidak boleh ada galat dan
   tidak boleh ada data ganda). Migrasi **tidak** mengubah baris `layanan`,
   jadi angka Dashboard/Laporan harus tetap sama.

**Catatan MariaDB.** Migrasi di repo ini ditujukan untuk **MariaDB** (XAMPP),
bukan MySQL 8.0. Beberapa berkas memakai `ADD COLUMN IF NOT EXISTS` dan
`INSERT IGNORE` yang didukung MariaDB 10.4 tetapi tidak selalu tersedia di
MySQL. Jika suatu saat pindah ke MySQL, tulis ulang migrasinya.

**Rollback.** Setiap berkas migrasi menuliskan perintah rollback di komentar
kepalanya. Rollback migrasi `002` **tidak** boleh menghapus kategori baru bila
sudah dipakai `layanan` (FK `ON DELETE RESTRICT`); dalam keadaan itu,
nonaktifkan saja kategorinya. Rollback migrasi `003` menghapus tabel
`layanan_gejala`, `layanan_peristiwa`, dan `gejala` serta kolom penutupan pada
`layanan`; seluruh isi peristiwa, gejala, dan penutupan ikut hilang. Cadangkan
dan pikirkan ulang sebelum menjalankannya. Selalu cadangkan dulu sebelum
rollback.

---

## E. Akun basis data aplikasi dan migrasi

Jangan memakai `root` tanpa kata sandi untuk aplikasi sehari-hari. Buat dua
akun terpisah: satu untuk aplikasi (hak baca/tulis data) dan satu untuk
migrasi (hak mengubah struktur). Jalankan perintah berikut **sekali** sebagai
`root`, lalu simpan kata sandinya di `config/config.local.php`.

### E.1 User aplikasi

Aplikasi hanya perlu membaca dan menulis **baris**, bukan mengubah struktur.
Hak `DELETE` tetap diberikan karena `Layanan::perbarui` menulis ulang baris
relasi obat/tindakan di dalam transaksi.

```sql
CREATE USER 'uks_app'@'localhost' IDENTIFIED BY '<SANDI_APP_KUAT>';
GRANT SELECT, INSERT, UPDATE, DELETE ON uks_kp.* TO 'uks_app'@'localhost';
FLUSH PRIVILEGES;
```

### E.2 User migrasi

User ini dipakai hanya saat menjalankan berkas di `sql/migrasi/`. Hak `INDEX`
dibutuhkan untuk migrasi yang menambah indeks; `REFERENCES` dibutuhkan bila
migrasi menambah foreign key.

```sql
CREATE USER 'uks_migrasi'@'localhost' IDENTIFIED BY '<SANDI_MIGRASI_KUAT>';
GRANT SELECT, INSERT, UPDATE, DELETE, ALTER, CREATE, INDEX, REFERENCES ON uks_kp.* TO 'uks_migrasi'@'localhost';
FLUSH PRIVILEGES;
```

### E.3 Mengarahkan aplikasi ke user aplikasi

Salin `config/config.local.php.example` menjadi `config/config.local.php`,
lalu isi:

```php
'db' => [
    'username' => 'uks_app',
    'password' => '<SANDI_APP_KUAT>',
],
```

Jangan menulis kata sandi asli ke berkas yang masuk repo. Berkas
`config/config.local.php` sudah diabaikan git.

---

## F. Aturan yang tidak boleh dilanggar

- **Jangan commit data siswa.** Berkas daftar siswa berada di `DATA/`, yang
  **tidak dilacak git** (lihat `.gitignore`). Jangan `git add -f` berkas itu.
- **Jangan commit `config/config.local.php`.** Berkas ini kredensial komputer,
  bukan kode; sudah masuk `.gitignore`.
- **Repo tetap privat.** Berkas di dalam repo (mis. `config/config.php`,
  `sql/*.sql`, `DATA/` bila pernah tersalin) tidak untuk dibagikan ke luar.
- **Jangan mengarahkan `DocumentRoot` ke akar repo.** Arahkan ke `public/`.
- **Jangan membiarkan `'debug' => true`** saat aplikasi dipakai sehari-hari.

---

## G. Dapat diakses dari perangkat lain di WiFi sekolah

`tools\pasang-apache.ps1` (dijalankan sekali, sebagai Administrator) mengubah
cara aplikasi disajikan di komputer UKS:

| Sebelum | Sesudah |
|---|---|
| `php -S localhost:8001` - hanya bisa dibuka dari komputer itu sendiri | Apache XAMPP melayani `public/` di port 80 |
| harus dinyalakan ulang setiap kali komputer menyala | Apache + MariaDB jadi **layanan Windows** - menyala sendiri saat komputer dinyalakan |
| tidak bisa diakses perangkat lain | firewall terbuka, HP/laptop di WiFi yang sama bisa membuka `http://<IP komputer UKS>` |

Setelah skrip selesai:

1. Buka alamat yang dicetak skrip (mis. `http://192.168.1.20`) dari HP yang
   terhubung ke WiFi yang sama. `localhost` di HP berarti HP itu sendiri -
   selalu pakai alamat IP.
2. **Kunci IP komputer UKS** di pengaturan router sekolah (DHCP reservation
   untuk alamat MAC komputer). Kalau tidak, alamat bisa berpindah dan semua
   perangkat harus ganti tautan.
3. Nyalakan ulang komputer UKS sekali untuk membuktikan web menyala sendiri
   tanpa membuka XAMPP Control Panel.
4. Kalau HP tidak bisa membuka padahal satu WiFi: periksa apakah router
   memakai *AP/client isolation* (perangkat dilarang saling melihat) - itu
   harus dimatikan di pengaturan router.

Catatan:

- phpMyAdmin dan halaman XAMPP lain tetap **hanya bisa dibuka dari komputer
  UKS** (batasan bawaan `Require local`). Yang terbuka dari jaringan hanya
  SI UKS.
- Skrip aman diulang, tidak menyentuh basis data, dan membuat cadangan
  `httpd.conf` / `httpd-vhosts.conf` (akhiran `.siuks-bak`) sebelum menyunting.
  Gunakan `-Periksa` untuk melihat rencananya tanpa mengubah apa pun.
- Pembaruan rutin tetap seperti bagian B; `perbarui.ps1` kini menyalakan
  layanan Apache bila berhenti, dan hanya jatuh ke `php -S` bila komputer
  belum pernah menjalankan skrip pasang.
