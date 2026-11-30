# Audit SI UKS

- Tanggal: 15 Oktober 2026
- Peninjau: asisten, bertindak sebagai senior fullstack engineer
- Cakupan: seluruh kode di `src/`, `public/`, `templates/`, `config/`, `sql/`, serta pemeriksaan langsung terhadap basis data `uks` dan berkas unduhan
- Titik acuan git: `5bc2c29` (commit "Baseline: SI UKS sebelum audit")
- Cara menilai: pembacaan kode, pemeriksaan basis data, dan pengujian HTTP nyata (login, semua rute, unduhan Excel/CSV)

Sumbu penilaian, sesuai urutan prioritas yang diminta:

1. Kesiapan untuk analis data (data analyst friendly)
2. Keamanan
3. UI/UX
4. Struktur kode

---

## 1. Ringkasan eksekutif

| Sumbu | Nilai | Ringkas |
|---|---|---|
| Kesiapan analis data | 9 / 10 | Struktur datanya benar (satu baris = satu kunjungan, void disaring, desimal koma, BOM UTF-8). Tiga penghalang utama sudah dibuka: kunci `siswa_id`, `status` sebagai kode, dan kelas yang dibekukan per baris. Sisa angkanya ditentukan oleh seberapa lengkap daftar obat/tindakan nanti. |
| Keamanan | 8,5 / 10 | CSRF, escaping, prepared statement, dan pembatasan peran sudah rapi. Dua lubang nyata (galat PHP tampil ke layar, dan risiko berkas sensitif terbuka bila DocumentRoot salah arah) sudah ditutup. Kata sandi bawaan kini **wajib diganti saat masuk pertama**, dan akun yang belum mengganti sandi tidak bisa membuka modul lain (bagian 16). Sisa pekerjaannya operasional: pastikan ketiga akun benar-benar melewati langkah itu saat serah terima. |
| UI/UX | 8 / 10 | Konsisten, aksesibel, dan hemat. Sekarang bersih setelah satu cacat tampilan (tombol yang masih terkunci padahal modulnya sudah jadi) diperbaiki. Susulan UX-6 membuat halaman Verifikasi bisa dipakai bekerja, dan UX-7 menghapus panel dashboard yang bermakna keliru. Bagian 14 merapikan rail sidebar (warna tooltip, ikon yang jatuh ke `minus`, dan aksesibilitas label); bagian 15 menambah modul Master, dan bagian 16 modul Akun, dengan pola tabel, form, dan status yang sama. Nilainya belum dinaikkan karena proporsi visualnya tetap perlu Anda nilai sendiri di peramban. |
| Struktur kode | 7 / 10 | Disiplin tinggi untuk aplikasi tanpa framework. Titik lemahnya satu berkas `index.php` yang memuat semua rute. |

Tidak ada temuan **Kritis**. Dua temuan **Tinggi** (KE-1, KE-2) sudah diperbaiki pada audit ini. Pemeriksaan susulan menemukan satu **Tinggi** lagi (UX-6) dan satu **Sedang** (UX-7); keduanya sudah diperbaiki juga - lihat bagian 10 dan 11.

---

## 2. Sumbu 1 - Kesiapan analis data

Prinsip yang sudah dipatuhi dan tidak perlu diubah:

- Satu baris `layanan` = satu kunjungan. Konsisten di seluruh sistem.
- Semua angka analitik menyaring `void = 0`.
- Pengelompokan memakai `tanggal_layanan`, bukan `created_at`.
- CSV memakai pemisah `;`, desimal koma (`39,0`), BOM UTF-8, CRLF, dan tanggal ISO `YYYY-MM-DD`. Ini pilihan yang tepat untuk Excel berpengaturan wilayah Indonesia.
- Hubungan obat/tindakan tidak diduplikasi ke dalam berkas layanan, tapi disimpan sebagai berkas terpisah yang ditautkan lewat `id_layanan`. Ini bentuk yang benar untuk diolah mesin.
- Excel dibuat sebagai tabel murni (baris kepala lalu baris isi, tanpa baris gabungan), sehingga langsung bisa dijadikan Pivot Table.
- Sel `Tanggal` di Excel adalah tanggal asli (bukan teks), terbukti terurai sebagai angka seri oleh Excel.
- Kolom `Suhu` di Excel juga angka asli, jadi langsung bisa dirata-ratakan.

### DA-1 (Tinggi) - Sudah diperbaiki: tidak ada kunci siswa di berkas CSV

**Bukti.** `Ekspor::csvLayanan()` dahulu menulis kolom `nisn`, tetapi siswa hasil entri cepat belum punya NISN. Akibatnya kunjungan mereka tidak bisa ditautkan ke data siswa mana pun.

**Dampak.** Justru data yang paling perlu ditelusuri (siswa yang belum terverifikasi) yang paling sulit dianalisis.

**Perbaikan.** Kolom `siswa_id` ditambahkan tepat setelah `id_layanan`. Kunci ini selalu ada dan tidak pernah berubah.

### DA-2 (Tinggi) - Sudah diperbaiki: kolom `status` berisi label tampilan, bukan kode

**Bukti.** `csvLayanan()` dahulu memakai `status_label()`, sehingga isinya `Di UKS`, `Di kamar`, `Dirujuk`.

**Dampak.** Label manusia bisa berubah (salah ketik, perbaikan istilah) dan memuat spasi besar-kecil. Sebagai kunci pengelompokan, ini rapuh.

**Perbaikan.** Berkas analitik sekarang menulis kode mesin yang stabil: `di_uks`, `di_kamar`, `dirujuk`. Ini sejalan dengan prinsip yang sudah dipakai proyek ini: lembar cetak untuk manusia, berkas analitik untuk mesin. Excel tetap memakai label Indonesia.

### DA-3 (Sedang) - Sudah diperbaiki: tidak ada kamus data di dalam arsip

**Dampak.** Penerima berkas (guru lain, tahun ajaran berikutnya, penguji) harus menebak arti kolom dan kode.

**Perbaikan.** Berkas `kamus-data.txt` kini ikut masuk ke dalam arsip `.zip`: penjelasan setiap berkas, setiap kolom, daftar kode `status`, dan catatan pengolahan (pemisah, desimal, format tanggal).

### DA-4 (Sedang) - Sudah diperbaiki: layanan yang dibatalkan tidak meninggalkan jejak

**Bukti.** Ketiga berkas CSV dahulu hanya memuat baris `void = 0`. Berkasnya tidak menyimpan tanda apa pun bahwa ada baris yang dibatalkan.

**Dampak.** Analis tidak bisa mengukur mutu pencatatan (berapa sering catatan dibatalkan dan mengapa). Ini satu-satunya kelas informasi yang benar-benar hilang dari arsip.

**Perbaikan.** Berkas keempat `pembatalan-<periode>.csv` ditambahkan ke dalam arsip: `id_layanan;tanggal_layanan;siswa_id;nama;kelas;alasan_void;void_pada;void_oleh`. Sengaja dipisah, bukan dicampur ke berkas layanan, supaya berkas utama tetap bersih tanpa satu pun baris ganda. Berkas ini dikelompokkan menurut tanggal layanan yang dibatalkan, agar sejalan dengan berkas layanan.

**Terverifikasi.** Dengan satu catatan dibatalkan sementara: berkas layanan turun dari 13 ke 12 baris, dan berkas pembatalan memuat tepat satu baris lengkap (kelas, alasan, waktu, dan nama pembatalnya).

### DA-5 (Sedang) - Kelas masih satu kolom gabungan

**Bukti.** `siswa.kelas` menyimpan `7A`, jadi tingkat dan rombel menempel.

**Dampak.** Analis harus memotong teks sendiri untuk merekap per tingkat. Berbahaya untuk nilai yang polanya berbeda (mis. `10 IPA 2`).

**Rekomendasi.** Untuk daftar kelas 7/8/9 bentuk `7A` masih aman. Bila kelak ada tingkat 10-12 dengan nama jurusan, pecah menjadi `tingkat` dan `rombel`. Belum perlu sekarang.

### DA-6 (Tinggi, tetapi sifatnya domain) - Sudah diperbaiki: tidak ada riwayat kelas

**Bukti.** `siswa.kelas` dahulu hanya menyimpan keadaan **sekarang**, dan laporan mengambilnya lewat `JOIN siswa`. Tidak ada `tahun_ajaran`, tidak ada riwayat kelas.

**Dampak.** Bayangkan kunjungan seorang siswa kelas 7A pada Oktober 2026 tercatat. Setahun kemudian siswa itu naik ke 8A. Karena laporan menampilkan kelas dari tabel siswa saat itu juga, laporan "kunjungan per kelas" untuk tahun lalu akan menampilkan **kelas saat ini**, bukan kelas saat layanan terjadi. Angka historis jadi salah diam-diam.

**Perbaikan (pilihan Anda: bekukan kelas per baris).** Kolom `layanan.kelas_saat_itu` menyimpan salinan kelas siswa **pada saat layanan dicatat**. Diisi otomatis lewat subkueri saat menyimpan, dan sengaja tidak pernah diubah saat catatan diperbaiki - nilainya harus tetap menggambarkan keadaan saat layanan terjadi. Laporan membaca `COALESCE(l.kelas_saat_itu, s.kelas)`. Baris lama (13 baris) diisi ulang dari kelas terkini lewat migrasi.

**Terverifikasi.** Dengan kelas siswa sementara diubah dari `7A` menjadi `9Z`, baris layanan lamanya **tetap melaporkan 7A**. Tanpa perbaikan ini, nilainya akan berubah menjadi 9Z. Setelah pengujian, data dikembalikan persis seperti semula.

Kenapa bukan tabel riwayat kelas: untuk kebutuhan sekarang manfaatnya sama, tetapi pengerjaannya jauh lebih besar (tabel baru, pengisian per tahun ajaran, layar pengelolaan). Kalau kelak butuh menelusuri perpindahan kelas, jalur itu masih terbuka tanpa membongkar yang ini.

### DA-7 (Rendah) - Belum ada jenis kelamin

Banyak laporan UKS sekolah lazim memecah angka per jenis kelamin. Kolomnya ada di daftar resmi tetapi belum diimpor. Tambahkan hanya bila memang dibutuhkan; jangan menambah kolom karena sekadar bisa.

### DA-8 (Sedang) - Isi master obat, tindakan, dan kategori masih sedikit

**Bukti.** Basis data sekarang berisi `obat = 2`, `tindakan = 2`, `kategori_keluhan = 11`.

**Dampak.** Analisis "obat apa yang paling sering dipakai" tidak bermakna dengan dua jenis obat. Data analitik hanya sekaya daftar pilihannya.

**Tindak lanjut.** Modul **Master** sudah dibangun (bagian 15): Kepala UKS kini dapat menambah, mengubah, menonaktifkan, dan mengaktifkan kembali entri lewat `/master`. Temuan ini tetap terbuka karena isi daftarnya belum berubah; pekerjaan berikutnya adalah mengisi daftar yang sebenarnya bersama Kepala UKS sebelum data nyata menumpuk.

---

## 3. Sumbu 2 - Keamanan

Yang sudah baik dan saya verifikasi langsung, bukan sekadar membaca kode:

- **CSRF** diperiksa pada setiap POST, termasuk endpoint JSON `/layanan/cepat`. Terverifikasi (token salah ditolak).
- **Escaping** konsisten. Saya menelusuri seluruh 47 keluaran `<?= $... ?>` di `templates/`; tidak ada satu pun yang mencetak data pengguna tanpa `e()`. Yang tampak "telanjang" ternyata boolean internal, bilangan bulat, atau potongan HTML yang sudah di-escape di dalam PHP (mis. `$item['sub']` di dashboard).
- **Anti-XSS pada tambah-cepat.** `layanan.js` menulis nama obat hasil entri pengguna memakai `textContent`, bukan `innerHTML`. Ini pilihan yang benar dan sering salah dilakukan orang.
- **SQL injection.** Semua kueri memakai prepared statement. Tiga pemakaian `->query()` langsung semuanya menyusun SQL dari konstanta internal, bukan dari masukan pengguna. Nama tabel pada `Layanan::tabelMaster()` diambil dari daftar putih dan melempar galat untuk jenis tak dikenal. `LIMIT` yang disisipkan lewat penggabungan string sudah dikurung `max(1, min(50, ...))`.
- **Sesi.** `session_regenerate_id(true)` dipanggil saat masuk dan saat keluar (mencegah session fixation). Cookie `httponly` dan `SameSite=Lax`. Batas diam 30 menit bekerja.
- **Kata sandi.** Di-hash bcrypt (`$2y$10$...`), tidak ada kata sandi tersimpan apa adanya.
- **Otorisasi unduhan.** Petugas yang memaksa membuka `/laporan/csv` benar-benar ditolak di server (302 ke halaman laporan), bukan hanya tombolnya disembunyikan. Terverifikasi.

### KE-1 (Tinggi) - Sudah diperbaiki: galat PHP tampil ke layar pengguna

**Bukti.** `display_errors=1` pada `C:\xampp\php\php.ini`, dan tidak ada penangkap galat global di aplikasi. Terverifikasi lewat `php -i`.

**Dampak.** Satu galat basis data saja akan menampilkan lokasi berkas, nama tabel, dan potongan kueri ke layar pengguna. Informasi itu membantu penyerang memetakan sistem.

**Perbaikan.**

- `config/config.php` mendapat setelan `'debug' => false`.
- `src/bootstrap.php` mematikan `display_errors` saat bukan mode pengembang, menyalakan `log_errors`, dan memasang `set_exception_handler` serta `register_shutdown_function`.
- Pengguna melihat halaman "Aplikasi mengalami gangguan" yang rapi; rinciannya hanya masuk ke log server.
- Mode pengembang tetap bisa dinyalakan dengan `'debug' => true`.
- Terverifikasi: dengan `debug = false`, pesan galat tidak muncul di keluaran utama, sedangkan halaman rapi tampil dan rinciannya tercatat di log.

### KE-2 (Tinggi) - Sudah diperbaiki: berkas sensitif bisa terbuka bila DocumentRoot salah arah

**Bukti.** Tidak ada satu pun berkas `.htaccess` di repo. `README.md` hanya mendokumentasikan `php -S localhost:8000 -t public`.

**Dampak.** Bila aplikasi dipasang di XAMPP dengan `DocumentRoot` diarahkan ke **akar repo** (kesalahan yang sangat mudah terjadi), maka ini semua bisa diunduh siapa saja di jaringan sekolah:

- `config/config.php` - berisi kredensial basis data,
- `DATA/BERSIH.xlsx` - berisi nama dan NISN 52 siswa,
- `sql/schema.sql`, `sql/seed.sql` - struktur dan data awal,
- `src/*.php` - seluruh logika internal.

Ini kebocoran data pribadi anak, bukan sekadar kebocoran teknis.

**Perbaikan.**

- `.htaccess` di akar repo: menolak berkas berakhiran `.sql/.md/.xlsx/.json/...`, menolak akses langsung ke `src/`, `config/`, `sql/`, `DATA/`, `tools/`, `storage/`, `.git`, lalu mengalihkan sisanya ke `public/`.
- `public/.htaccess`: mengarahkan semua permintaan yang bukan berkas nyata ke `index.php` (inilah yang membuat rute seperti `/dashboard` bekerja di Apache), plus header keamanan dan `Options -Indexes`.
- Keduanya memberi tahu dengan jelas bahwa cara yang benar adalah mengarahkan DocumentRoot ke `public/`.
- Catatan: `php -S` mengabaikan `.htaccess`, jadi jalur pengembangan Anda sekarang tidak terpengaruh.

### KE-3 (Sedang) - Sudah diperbaiki sebagian: tidak ada pembatas percobaan masuk

**Bukti.** Tidak ada `sleep`, penghitung, atau tabel percobaan di mana pun.

**Perbaikan (sebagian).** Setiap kegagalan masuk kini dicatat ke log server (nama pengguna + alamat IP) dan diberi penundaan 0,4 detik. Ini memperlambat penebakan sandi dan meninggalkan jejak untuk diperiksa.

**Belum dikerjakan.** Pembatas sejati (gagal 5 kali, kunci 15 menit) butuh tabel `percobaan_login`. Untuk aplikasi jaringan lokal dengan 3 akun, penundaan + log sudah memadai. Bila kelak diakses dari luar, ini wajib.

### KE-4 (Sedang) - Sudah diperbaiki: kata sandi bawaan lemah dan tidak dipaksa ganti

**Bukti.** Ketiga akun memakai sandi `uks12345`. Panjangnya 8 karakter sehingga lolos aturan minimal, tetapi mudah ditebak dan namanya ada di `sql/seed.sql` yang ikut masuk repo.

**Dampak.** Siapa pun yang pernah membaca repo ini tahu sandi semua akun.

**Perbaikan.** Kolom `pengguna.harus_ganti_sandi` (`TINYINT(1) NOT NULL DEFAULT 1`) ditambahkan lewat `sql/migrasi/001-wajib-ganti-sandi.sql`. Login mengalihkan akun bertanda itu ke `/akun?wajib=1`, dan penjaga sesi yang membaca status dari basis data hanya mengizinkan `/akun`, `/akun/sandi`, dan `/logout` sampai sandi diganti. Akun baru dan akun yang direset selalu mendapat tanda ini.

Halaman `/akun` menyediakan ganti sandi sendiri untuk semua peran, serta pengelolaan akun untuk Kepala UKS: tambah, reset sandi, aktifkan/nonaktifkan. Akun tidak pernah dihapus, dan akun sendiri tidak dapat dinonaktifkan. Rute mutasi memeriksa peran di server dan CSRF. Sandi baru wajib 8-72 karakter, diulang dan cocok, tidak sama dengan sandi lama, tidak sama dengan nama pengguna, dan tidak boleh memakai `uks12345`. Petugas UKS yang mencoba POST ke rute pengelolaan ditolak tanpa menambah baris.

**Sisa (operasional).** Hash sandi bawaan masih ada di `sql/seed.sql` sebagai kredensial masuk pertama; menghapusnya akan membuat akun awal tidak bisa dipakai. Yang berubah: sandi itu **tidak lagi cukup** untuk membuka modul lain. Saat serah terima, pastikan ketiga akun sudah melewati layar ganti sandi. Bila kelak ingin lebih ketat, hash di seed dapat diganti dengan hasil `password_hash()` acak dan sandi awal disampaikan lisan - belum diambil karena menambah satu langkah pemasangan.

### KE-5 (Sedang) - Belum diperbaiki: header keamanan tidak menyeluruh

**Sudah dikerjakan.** `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: same-origin`, dan `Content-Security-Policy: frame-ancestors 'none'` kini dipasang dari PHP (sehingga berlaku juga di `php -S`) dan diulang di `public/.htaccess`.

**Belum dikerjakan.** CSP penuh sengaja belum dipasang, karena Tailwind browser build memakai gaya sebaris dan akan patah bila CSP dibuat ketat. Ini keputusan sadar, bukan kelalaian.

### KE-6 (Rendah, struktural) - Penjaga login diulang per blok rute

**Bukti.** `Auth::check()` muncul di banyak blok rute terpisah di `public/index.php` (baris 87, 108, 357, 658, 696, 732, dan seterusnya).

**Dampak.** Suatu saat seseorang menambah blok rute baru dan lupa menyalin penjaganya. Rute itu langsung terbuka tanpa login.

**Rekomendasi.** Sentralkan: satu pemeriksaan di awal, dengan daftar putih rute publik (`/`, `/login`, berkas statis). Sertakan pada perbaikan struktur kode berikutnya.

### KE-7 (Rendah) - Akun basis data `root` tanpa sandi

Wajar untuk komputer lokal, tetapi wajib dicatat: bila kelak basis data dipindah atau portnya terbuka, ini langsung berbahaya. Cukup buat pengguna MySQL khusus untuk aplikasi saat serah terima.

### KE-8 (Rendah, serah terima) - Data demo masih ada di basis data

Tabel `_seed_demo` dan 13 baris layanan demo masih ada. Sesuai kebijakan yang sudah disepakati, jalankan `php tools/hapus-demo.php` lalu `DROP TABLE _seed_demo` sebelum pemakaian nyata. Saya **tidak** menjalankannya sekarang karena Anda masih membutuhkannya untuk merancang tampilan.

---

## 4. Sumbu 3 - UI/UX

Dinilai dari HTML dan teks yang diretur server (bukan dari gambar), sesuai permintaan Anda.

Sudah baik:

- Bahasa Indonesia konsisten, sapaan dan istilahnya seragam.
- Flash message memakai `role="status"`, jadi pembaca layar mengumumkannya.
- Warna suhu punya legenda dan arti yang sama di layar maupun di Excel.
- Keadaan kosong ditangani dengan jujur, mis. "Belum ada kunjungan dalam 14 hari terakhir".
- Tidak ada mode gelap dan tidak ada em-dash, sesuai keputusan Anda.
- Modul yang belum siap ditandai terus terang, bukan tombol palsu yang terlihat bisa ditekan.

### UX-1 (Tinggi) - Sudah diperbaiki: dashboard masih menampilkan tombol "Catat Layanan Baru" sebagai terkunci

**Bukti.** `templates/dashboard/index.php` masih memuat komentar "Modul pencatatan layanan belum jadi" dan menggambar tombol nonaktif berlabel "Segera", padahal modul Layanan sudah selesai dan sudah dipakai.

**Dampak.** Ini cacat tampilan yang paling merugikan: pengguna utama (petugas UKS) membuka dashboard dan menyimpulkan fitur utamanya belum ada, padahal ada.

**Perbaikan.** Tombol kini tautan nyata ke `/layanan/baru`, memakai gaya tombol utama yang sudah dipakai di halaman detail siswa.

### UX-2 (Sedang) - Sudah diperbaiki: kalimat basi pada keadaan kosong

Kalimat "Modul pencatatan layanan sedang disiapkan." dihapus dari keadaan kosong dashboard.

### UX-3 (Sedang) - Sudah diperbaiki: menu "Verifikasi" masih terkunci

**Bukti.** Rekonsiliasi siswa belum terverifikasi sudah bisa dilakukan: dari detail siswa, dan dari saringan `/siswa?verifikasi=belum`. Tetapi menu sampingnya masih berstatus "Segera".

**Dampak.** Pekerjaan itu seolah belum ada, padahal ada. Petugas yang belum tahu akan mencari ke mana-mana.

**Perbaikan (pilihan Anda: arahkan ke saringan).** Menu **Verifikasi** kini aktif. Rute `/verifikasi` mengalihkan ke `/siswa?verifikasi=belum`. Halaman itu memakai judul tab dan judul halaman **"Verifikasi Siswa"** (bukan "Daftar Siswa") dengan satu kalimat penjelas, dan menu Verifikasi yang disorot - bukan menu Daftar Siswa. Sengaja pengalihan, bukan layar baru: tidak ada dua daftar siswa yang harus dijaga tetap sama, dan rekonsiliasi hanya punya satu tempat.

**Terverifikasi.** `/verifikasi` berpindah ke `/siswa?verifikasi=belum`; judul halaman "Verifikasi Siswa"; menu yang ber-`aria-current="page"` adalah Verifikasi (sedangkan pada `/siswa` biasa yang tersorot adalah Daftar Siswa).

### UX-4 (Rendah) - Pemisah pada teks kartu tidak seragam

`templates/dashboard/index.php` memakai tanda pipa (`|`) di satu tempat ("kunjungan | Periode") dan tanda hubung di tempat lain. Pilih satu. Saran: tanda hubung, sesuai keputusan Anda soal gaya tanda baca.

### UX-5 (Rendah) - Tombol unduh tidak menjelaskan kenapa hilang

Bagi Petugas UKS, tombol unduh tidak muncul (benar secara aturan). Tetapi tidak ada kalimat yang menjelaskan alasannya di halaman laporan. Satu baris kecil "Berkas laporan hanya dapat diunduh oleh Kepala UKS." akan mencegah pertanyaan berulang.

### UX-6 (Tinggi) - Sudah diperbaiki: halaman Verifikasi belum bisa dipakai bekerja

Ditemukan pada pemeriksaan susulan khusus halaman Verifikasi, memakai skill `redesign-existing-projects`. Dipicu oleh kenyataan bahwa menu Verifikasi sudah aktif (UX-3) tetapi halamannya masih memakai seluruh tata letak "Daftar Siswa".

**Bukti.**

- `templates/siswa/index.php` memanggil `Siswa::ringkasan()` untuk empat kartu, dan `ringkasan()` menghitung **seluruh sekolah** (`src/Siswa.php`), sementara tabel di bawahnya tersaring `verifikasi = belum` + status `aktif`. Angka kartu dan isi tabel bisa berbeda.
- Tombol utama (bergaya penuh) di kepala halaman adalah **"Tambah siswa"** - menambah data baru, padahal pekerjaan halaman ini mencocokkan data yang sudah ada.
- Tautan **"Bersihkan"** menuju `base_url('siswa')`, sehingga membuang saringan `verifikasi=belum` tanpa peringatan.
- Dropdown **"Verifikasi"** muncul lagi di dalam form saringan, padahal halaman sudah tersaring; memilih "Semua" membuat pengguna keluar dari antrean sementara menu samping tetap menyorot Verifikasi.
- Tidak ada aksi "Verifikasi" di baris. Formulir rekonsiliasi baru ketemu setelah membuka detail siswa dan menggulir ke dasar halaman.
- Kolom **NISN** hampir selalu `-` pada daftar ini, karena entri cepat memang dibuat tanpa NISN (`Siswa::rapikan()`).
- Saat antrean kosong, pesannya "Tidak ada siswa yang cocok dengan pencarian ini." - memframing pekerjaan yang tuntas sebagai pencarian yang gagal. Ini justru keadaan yang terlihat sekarang, karena basis data berisi 52 siswa dan **0 belum terverifikasi**.
- Istilah bercampur: kartu "Belum verifikasi" vs penanda "Belum terverifikasi".

**Dampak.** Menu ini ada dan menyala, tetapi halaman yang dibukanya tidak menuntun ke pekerjaannya. Kepala UKS harus menebak bahwa rekonsiliasi ada di halaman detail, dan setiap angka di layar perlu diragukan karena tidak menjelaskan apa yang sedang dihitung.

**Perbaikan.** Rincian lengkap ada di keputusan PRD no. 28. Ringkasnya: statistik antrean + bilah progres; pemilih scope beruas (Menunggu / Sudah / Semua) menggantikan dropdown berulang; "Bersihkan" mempertahankan scope; kolom antrean Nama, Kelas, **Ditambahkan**, Layanan, Terakhir, Tindakan (NISN hanya di scope Sudah/Semua); satu tombol per baris (Verifikasi menuju `#rekonsiliasi` / Lihat / Riwayat); pesan antrean kosong yang jujur; catatan peran untuk Petugas UKS; istilah diseragamkan menjadi "Belum terverifikasi"; umpan balik tekan dan focus ring ditambahkan pada tombol serta tautan. Di mode Verifikasi, default saringan Status menjadi "Semua status" supaya angka antrean sama dengan isi tabel.

**Terverifikasi.** Lihat bagian 10.

### UX-7 (Sedang) - Sudah diperbaiki: panel "Sedang Ditangani Hari Ini" berlaku sebagai papan keadaan yang tidak pernah ada

Ditemukan dari pengaduan langsung: sebagai petugas, Anda bingung apa yang dimaksud panel itu dan informasi apa yang harusnya diambil darinya.

**Bukti.** Panel menampilkan siswa berstatus Di UKS atau Di kamar hari ini, dengan keterangan "Yang dirujuk sudah selesai di UKS". Tetapi `layanan.status` adalah **hasil sekali catat** ketika layanan dibuat. Pada saat audit, aplikasi tidak memiliki aksi "selesai" atau "pulang" di mana pun, jadi:

- Tidak seorang pun siswa pernah dicentang selesai dari panel ini.
- Panelnya sendiri menghilang sendiri begitu tanggal layanan berganti, walau statusnya masih "Di UKS". Daftarnya dikosongkan oleh perubahan tanggal, bukan oleh penyelesaian.
- Kalimat "Yang dirujuk sudah selesai di UKS" menyatakan keadaan klinis yang tidak dicatat di mana pun - hanya arti tersirat dari mengapa rujukan difilter.

**Dampak.** Panel ini menimbulkan harapan bahwa aplikasi bisa melacak "siapa yang masih berada di UKS sekarang", padahal tidak bisa. Yang tampil bukan keadaan hidup, melainkan sekadar daftar hari ini yang statusnya bukan rujukan, dan ia tidak pernah berubah kecuali menghilang saat tengah malam. Petugas memang seharusnya bingung - panelnya memang tidak bisa dibaca sebagai papan keadaan.

**Tindakan.** Panel **dihapus dan diganti** dengan "Keluhan Terbanyak", diatur di keputusan PRD no. 29. Penggantinya tidak membuang informasi apa pun, karena isi panel lama sudah tercakup oleh kartu KPI "Di kamar - hari ini" dan "Dirujuk - hari ini" serta tabel "Layanan Terbaru" yang menampilkan status tiap kunjungan.

Papan "siapa yang masih di UKS sekarang" yang sungguhan menuntut aksi **Pulangkan/Selesai**. Awalnya itu ditolak karena berarti perubahan skema. **Fase 2 (keputusan PRD no. 38) sudah menambahkan aksi tutup kasus** (`hasil_akhir`, `selesai_pada`, `ditutup_oleh`) dan jejak `layanan_peristiwa`, sehingga datanya kini tersedia. Setelah uji pemakaian, penundaan papan kasus dicabut: Dashboard kini menampilkan antrean **Kasus belum ditutup** berisi `void = 0 AND selesai_pada IS NULL` pada jendela 14 hari yang sama dengan grafik, diurutkan dari yang terlama, lengkap dengan hasil akhir usulan dan aksi tutup langsung. Panel "Keluhan Terbanyak" tetap dipertahankan. Catatan lama yang tidak di-backfill dihitung terpisah dan diberi label "tanpa penutupan", **bukan** "masih sakit", karena `status` hanya menyatakan tindak lanjut saat dicatat.

**Terverifikasi.** Lihat bagian 11.

---

## 5. Sumbu 4 - Struktur kode

Sudah baik:

- Pemisahan lapis jelas: `src/` untuk data dan aturan, `templates/` untuk tampilan, `public/` untuk titik masuk. Tidak ada kueri basis data di dalam template.
- Satu sumber kebenaran untuk token warna di `templates/partials/head.php`.
- Ambang suhu ditulis sekali di `suhu_kategori()`, lalu dipetakan ke kelas CSS dan gaya Excel. Tidak ada angka yang diulang di dua tempat.
- `declare(strict_types=1)` di semua berkas kelas.
- Komentar menjelaskan **mengapa**, bukan sekadar mengulang apa yang barisnya sudah jelas. Ini mutu yang jarang dan patut dijaga.

### ST-1 (Sedang) - `public/index.php` memuat semua rute

Berkas ini sekarang lebih dari 700 baris dan bercampur: pendaftaran rute, validasi, penjagaan login, dan penyusunan data. Setiap penambahan modul membuatnya bertambah.

**Rekomendasi.** Bila ada waktu setelah serah terima, pecah menjadi pengendali per modul (`DashboardController`, `SiswaController`, `LayananController`, `LaporanController`) dengan pencocokan rute sederhana di depan. Jangan dikerjakan menjelang tenggat - risikonya lebih besar daripada manfaatnya saat ini.

### ST-2 (Rendah) - `Ekspor.php` mencampur beberapa tugas

Berkas ini menyusun Excel, menyusun tiga CSV, mengemas zip, dan mengirim header HTTP. Mengirim berkas (urusan transportasi) sebaiknya dipisah dari menyusun isi (urusan penyajian). Dampaknya baru terasa saat berkasnya bertambah besar.

### ST-3 (Sedang) - Tidak ada rangkaian uji otomatis di repo

Semua pengujian yang dilakukan sepanjang proyek ini adalah skrip sementara di folder luar repo. Artinya, setiap perubahan hanya bisa dipastikan aman dengan mengulang pemeriksaan secara manual.

**Rekomendasi.** Tambahkan `tests/` sederhana (tanpa kerangka kerja, cukup skrip PHP yang memanggil kelas lalu mencocokkan hasil) untuk hal-hal yang mudah salah: penyusunan CSV, ambang suhu, dan aturan izin edit. Ini investasi kecil dengan imbalan besar menjelang serah terima.

### ST-4 (Rendah) - `node_modules/` berisi paket asing

Terdapat `node_modules/universal-agent-skills` yang tidak dipakai runtime. Saya sudah menambahkannya ke `.gitignore`. Aman dihapus.

### KE-9 (Rendah) - Server pengembangan menyajikan `.htaccess` bila diminta langsung

**Bukti.** `curl http://localhost:8000/.htaccess` mengembalikan 200 dengan isi berkas. `php -S` memang menyajikan semua berkas di dalam `-t`, termasuk berkas berawalan titik. Apache tidak berperilaku begitu (`.htaccess` selalu disembunyikan).

**Dampak.** Hampir nol. Isinya hanya komentar, tanpa kredensial. Paling jauh ia membocorkan maksud baris `DocumentRoot`.

**Rekomendasi.** Tidak dikerjakan, dan ini keputusan sadar. Cara membereskannya (`php -S localhost:8000 -t public public/router.php`) berarti mengubah perintah jalankan yang sudah Anda hafal, dengan imbalan yang sangat kecil. Yang penting: **jangan** memakai `php -S` untuk pemakaian sehari-hari di komputer UKS; pakai Apache (lihat `README.md`).

---

## 6. Privasi dan serah terima

- `.gitignore` sudah menutup dua hal: `/DATA/` (nama + NISN siswa - data pribadi anak) **tidak lagi dilacak git**, dan `config/config.local.php` (kredensial komputer) tidak ikut di-commit. Berkas `DATA/BERSIH.xlsx` dulu terlacak; sekarang di-`git rm --cached` dan diabaikan, sehingga tidak akan ikut ter-push ke repo GitHub.
- Checklist serah terima:
  1. Ganti ketiga kata sandi akun.
  2. `php tools/hapus-demo.php`, lalu `DROP TABLE _seed_demo`.
  3. Pastikan `config/config.php` berisi `'debug' => false`.
  4. Pastikan `DocumentRoot` menunjuk ke folder `public/`.
  5. Isi daftar obat dan tindakan yang sebenarnya (modul Master).
  6. Isi daftar resmi kelas 8 dan 9.
  7. Pastikan folder `/DATA` tidak ikut ter-commit/ter-push (sudah diabaikan git); salin berkas siswa ke komputer baru secara manual.

---

## 7. Batasan yang diterima sadar

Bukan temuan, melainkan keputusan yang sudah diambil dan tetap dihormati audit ini:

- Tidak ada `jam_layanan`, jadi tidak ada analisis per jam.
- Tidak ada mode gelap.
- Tidak ada pencatatan aktivitas unduh (sesuai permintaan).
- Tidak ada penghapusan permanen; semua lewat void atau nonaktif.
- Excel memakai bentuk lebar (Obat 1, Obat 2, ...) karena dibaca manusia; CSV memakai bentuk panjang karena diolah mesin.

---

## 8. Rencana perbaikan berikutnya, urut prioritas

| Prioritas | Pekerjaan | Alasan |
|---|---|---|
| 1 | Isi daftar master (obat, tindakan, kategori) | Modulnya sudah ada (bagian 15); nilainya baru muncul setelah daftar diisi bersama Kepala UKS. |
| 2 | Isi daftar resmi kelas 8 & 9 | Melengkapi cakupan data. |
| 3 | ST-1 pecah `index.php`; ST-3 rangkaian uji | Kesehatan jangka panjang. |
| 4 | Pembatas percobaan masuk berbasis tabel | Hanya perlu bila kelak diakses dari luar jaringan sekolah. |

Prioritas 2 yang lama - ganti kata sandi + wajib ganti saat masuk pertama - sudah selesai pada bagian 16.

Sudah selesai pada audit ini: DA-1, DA-2, DA-3, DA-4, DA-6, KE-1, KE-2, KE-3 (sebagian), KE-4, KE-5 (sebagian), UX-1, UX-2, UX-3. Ditambah pada susulan: UX-6, UX-7, rail sidebar (bagian 14), modul Master (bagian 15), dan modul Akun + wajib ganti sandi (bagian 16).

---

## 9. Perubahan yang sudah dikerjakan pada audit ini

Titik acuan: commit `5bc2c29`. Berkas yang disentuh:

- `src/Ekspor.php` - kolom `siswa_id`, `status` sebagai kode, `csvPembatalan()`, kamus data, docblock kelas diperbarui
- `src/Laporan.php` - kueri menyertakan `s.id AS siswa_id` dan `COALESCE(l.kelas_saat_itu, s.kelas) AS kelas`; kueri baru `pembatalan()`; `periode()` menyertakan kunci `pembatalan`
- `src/Layanan.php` - `simpan()` menulis `kelas_saat_itu` lewat subkueri; catatan pada `perbarui()` bahwa kolom itu sengaja tidak diubah
- `src/bootstrap.php` - setelan galat produksi, header keamanan, penangkap galat
- `src/helpers.php` - menu `verifikasi` diaktifkan
- `config/config.php` - setelan `debug`
- `public/index.php` - rute `/verifikasi` (pengalihan), menu aktif untuk saringan verifikasi, judul halaman, penundaan + catatan pada kegagalan masuk
- `templates/dashboard/index.php` - tombol "Catat Layanan Baru" aktif, kalimat basi dihapus
- `templates/siswa/index.php` - judul & penjelas khusus saat saringan verifikasi aktif
- `sql/schema.sql` - kolom `layanan.kelas_saat_itu` + penjelasan
- `.htaccess` (baru), `public/.htaccess` (baru), `.gitignore` (baru)

Migrasi basis data (dijalankan langsung, **bukan** dengan menjalankan ulang `schema.sql`): `ALTER TABLE layanan ADD COLUMN kelas_saat_itu VARCHAR(30) NULL AFTER tanggal_layanan`, lalu pengisian ulang 13 baris lama.

Pemeriksaan yang dijalankan setelah perubahan:

- `php -l` pada seluruh berkas PHP: 0 galat.
- Kelima belas rute utama diakses lewat HTTP: semua 200 atau 404 yang memang seharusnya, tanpa satu pun peringatan PHP.
- `schema.sql` + `seed.sql` dijalankan di **basis data terpisah** (`uks_cek`) untuk memastikan masih sah, lalu basis data uji dihapus. Basis data asli tidak pernah dijalankan ulang dan diperiksa tetap utuh (52 siswa, 13 layanan, 0 void).
- Unduhan `.zip`: tepat 5 berkas (`layanan`, `layanan-obat`, `layanan-tindakan`, `pembatalan`, `kamus-data.txt`); baris kepala `layanan` berisi `id_layanan;siswa_id;...`; `status` berupa kode.
- Kelas terbukti beku: dengan `siswa.kelas` sementara diubah `7A` menjadi `9Z`, baris lama tetap melaporkan `7A`.
- Pembatalan terbukti terekam: satu catatan dibatalkan sementara (13 -> 12 baris di berkas layanan, 1 baris di berkas pembatalan), lalu dikembalikan persis.
- Pernyataan `INSERT` baru dijalankan di dalam transaksi lalu dibatalkan: `kelas_saat_itu` terisi, jumlah baris kembali seperti semula.
- Unduhan `.xls`: `application/vnd.ms-excel`, nama berkas `laporan-tahunan-2026.xls`, 12 kolom sesuai rancangan.
- Petugas UKS memaksa unduh: dialihkan ke halaman laporan.
- Header keamanan: keempatnya ada di respons.
- Penangkap galat: halaman rapi tampil, rincian hanya ke log.
- Menu Verifikasi: `/verifikasi` mengalihkan ke `/siswa?verifikasi=belum`; judul "Verifikasi Siswa"; menu Verifikasi yang ber-`aria-current="page"`.

---

## 10. Susulan: halaman Verifikasi jadi halaman kerja (UX-6)

Dikerjakan setelah audit awal, memakai skill `redesign-existing-projects` (satu-satunya skill yang cocok: proyek sudah ada, memakai Tailwind v4 lokal, dan tidak boleh ada fungsi yang rusak). Skill itu juga meminta penukaran font sebagai langkah pertama; **dilewati** karena tipografi sudah Plus Jakarta Sans + JetBrains Mono. Saran skill soal mengubah kerangka navigasi juga **dilewati** karena kerangka aplikasi sudah disetujui.

Berkas yang disentuh:

- `templates/siswa/index.php` - ditulis ulang dengan cabang `$modeVerifikasi` / `$antrean`: statistik antrean + bilah progres, pemilih scope beruas, kolom tabel per scope, satu CTA per baris, empty state jujur, umpan balik tekan + focus ring. Bagian "Daftar Siswa" biasa sengaja dibiarkan apa adanya.
- `src/Siswa.php` - `daftar()` ikut memilih `s.created_at`; `ringkasan()` menambah kunci `sudah`.
- `public/index.php` - mode Verifikasi: default saringan Status menjadi "Semua status", `active` menyorot menu Verifikasi untuk `belum` **dan** `sudah`, mengirim `boleh_koreksi`.
- `templates/siswa/detail.php` - kartu rekonsiliasi diberi `id="rekonsiliasi"` dan `scroll-mt-24`.
- `PRD.md` - keputusan no. 28.
- `docs/AUDIT.md` - UX-6 dan bagian ini.

Tidak ada perubahan skema basis data.

Pemeriksaan yang dijalankan:

- `php -l` pada keempat berkas PHP yang disentuh: 0 galat.
- Rute diakses lewat HTTP sebagai Kepala UKS dan Petugas UKS: `/siswa`, `/siswa?verifikasi=belum`, `/siswa?verifikasi=sudah`, `/siswa?verifikasi=`, `/siswa/{id}`, `/dashboard` - semua 200, 0 peringatan PHP di badan respons.
- Antrean (Kepala UKS): kolom `Ditambahkan` ada, kolom `NISN` dan `Status` tidak ada, penanda "Belum terverifikasi" tidak diulang, CTA **Verifikasi** menuju `/siswa/{id}#rekonsiliasi`, "Bersihkan" tetap menuju `/siswa?verifikasi=belum`.
- Antrean (Petugas UKS): tidak ada tombol menuju `#rekonsiliasi`, CTA **Lihat**, catatan "Hanya Kepala UKS yang dapat menandai siswa terverifikasi" muncul.
- Scope "Sudah" dan "Semua": kolom `NISN` + `Status` muncul kembali, CTA **Riwayat**, tanpa bilah progres. Scope kosong tetap "Daftar Siswa" dengan empat kartu global dan saringan Status bawaan `aktif`.
- Siklus rekonsiliasi penuh diuji dengan satu siswa uji sementara: NISN tidak sah (`abc`) menampilkan pesan galat dan **tidak** mengubah data; NISN sah (`0099887766`) menyimpan, mengosongkan antrean, dan menaikkan progres ke 100%; siswa lalu muncul di scope "Sudah" lengkap dengan NISN-nya. Siswa uji dihapus setelah pengujian, basis data kembali 52 siswa / 0 belum / 52 sudah.

Catatan jujur: halaman ini dinilai dari HTML yang diretur server dan dari data nyata, bukan dari tangkapan layar. Anda perlu membuka sendiri `http://localhost:8000/verifikasi` untuk menilai proporsi visualnya. Karena antrean di basis data Anda memang kosong, yang tampil adalah keadaan kosong; untuk melihat tabel antrean yang terisi, masuk sebagai `petugas`, tambah satu siswa, lalu buka Verifikasi sebagai `kepala`.

---

## 11. Susulan: panel dashboard diganti "Keluhan Terbanyak" (UX-7)

Menindaklanjuti pengaduan bahwa panel "Sedang Ditangani Hari Ini" tidak bisa dipahami. Rinciannya di UX-7; keputusannya di PRD no. 29.

Berkas yang disentuh:

- `src/Dashboard.php` - `sedangDitangani()` dan kunci `sedang_ditangani` dihapus; diganti `keluhanTerbanyak($bulan)` yang memanggil `Laporan::rekapKategori()` pada rentang bulan berjalan, memisahkan baris `TANPA_KATEGORI`, dan memotong ke 5. Panjang sederhana.
- `src/Laporan.php` - konstanta `TANPA_KATEGORI` (`'Belum dikategorikan'`) dipindahkan ke publik dan dipakai lewat parameter `?` di kueri `rekapKategori()`, bukan string lepas di dalam SQL.
- `templates/laporan/index.php` - pembanding string `=== 'Belum dikategorikan'` diganti `=== Laporan::TANPA_KATEGORI`. Ini penyatuan duplikasi, bukan perubahan perilaku.
- `templates/dashboard/index.php` - blok panel diganti. Persentase dihitung dari total kunjungan terkategori, dan **lebar bar = persentase itu**.
- `PRD.md` - keputusan no. 29. `docs/AUDIT.md` - UX-7 dan bagian ini.

Tidak ada perubahan skema basis data.

**Kenapa panel lama benar-benar bermasalah.** `layanan.status` adalah hasil sekali catat, dan pada saat audit tidak ada aksi "selesai" atau "pulang". Jadi panel itu tidak pernah bisa menjadi papan keadaan: daftarnya hilang karena tanggal berganti, bukan karena siswa pulang.

**Kenapa memakai `Laporan::rekapKategori()`, bukan kueri baru.** Agar angka dashboard dan angka halaman Laporan berasal dari satu tempat. Uji di bawah membuktikan keduanya identik.

Pemeriksaan yang dijalankan:

- `php -l` pada empat berkas PHP yang disentuh: 0 galat.
- 14 asersi langsung pada `Dashboard::all()` dan `Laporan::rekapKategori()` di CLI, **semua lulus**:
  - kunci `sedang_ditangani` hilang, kunci `keluhan` ada;
  - maksimal 5 baris, urut menurun, tanpa "Belum dikategorikan" di dalam peringkat;
  - label tepat "Oktober 2026" (bulan berjalan, dihitung lewat `periode_bulanan()`);
  - **baris panel === top-5 rekap Laporan**, **total === jumlah kunjungan terkategori**, **belum === jumlah baris "Belum dikategorikan"**;
  - konstanta `TANPA_KATEGORI` tidak berubah dari `'Belum dikategorikan'`.
- Uji cabang yang hari ini tidak tercakup data (karena 0 kunjungan tanpa kategori): satu `layanan.kategori_keluhan_id` dikosongkan sementara. Panel lalu melaporkan `belum = 1`, total turun tepat 1, label tidak masuk peringkat, dan rekap Laporan ikut menampilkan "Belum dikategorikan = 1". Setelah dikembalikan, seluruh hasil panel **pulih identik dengan hasil sebelum pengujian**. Data asli tidak berubah.
- HTML `/dashboard`: judul panel baru ada, "Sedang Ditangani" dan kalimat lamanya hilang, `dari 13 kunjungan terkategori`, persentase `23%` dan `8%` muncul, lebar bar `23%`/`8%` dan **bukan** `100%` (karena bar = bagian dari total, bukan ternormalisasi maksimum), tautan "Lihat semua periode" ke `/laporan`.
- Kartu KPI dan tabel "Layanan Terbaru" tetap utuh.
- Unduhan masih berfungsi: `/laporan/excel` 200 `application/vnd.ms-excel`, `/laporan/csv` 200 `application/zip`.
- Sapuan 11 rute: semua 200, **0 kesalahan PHP**.

Catatan jujur: panel ini juga dinilai dari HTML, bukan tangkapan layar. Buka `http://localhost:8000/dashboard` untuk menilai jarak dan tingginya. Angkanya saat ini banyak seri (3, 3, 3, 3, 1 dari 13 kunjungan) karena semua data memang Oktober - itu data, bukan cacat.

---

## 12. Susulan: pembanding kartu "Kunjungan Hari Ini" (rata-rata 14 hari kalender)

Koreksi atas pembanding yang menyesatkan pada kartu KPI "Kunjungan Hari Ini". Keputusannya di PRD no. 30.

**Masalah yang dikoreksi.** Pembanding lama memakai **jendela 14 hari yang berbeda** dari grafik: rata-rata dihitung dari H-14 sampai H-1, sementara diagram menggambar H-13 sampai H (hari ini). Jadi angka pembanding (dan garis putus-putus di grafik) tidak bisa dicocokkan dengan batang mana pun - angka rata-rata memasukkan satu hari yang tidak tampak di grafik dan membuang hari yang paling baru, padahal hari itulah yang sedang dibicarakan. Aplikasi juga menyimpulkan arah ("di atas/di bawah rata-rata") yang mengesankan ritme harian, padahal ini **pondok pesantren**: siswanya tinggal 24 jam, setiap hari kalender sama saja, dan Sabtu-Minggu tidak otomatis nol.

**Perbaikan.** Pembanding diganti rata-rata **hari kalender pada jendela grafik itu sendiri** (H-13 sampai H), dibagi panjang jendela. Tampil absolut: `rata-rata 14 hari: 1,2/hari` - tanpa persentase, tanpa panah naik/turun. Hari bernilai nol tetap masuk penyebut (selalu dibagi 14, bukan dibagi jumlah hari yang berisi). Panjang jendela dan pembagi rata-rata diikat ke satu konfigurasi, `rata_hari = 14`, sehingga keduanya tidak bisa lagi berbeda diam-diam.

Berkas yang disentuh:

- `config/config.php` - kunci baru `rata_hari => 14`, dengan penjelasan kenapa memakai hari kalender.
- `src/Dashboard.php` - `WINDOW_DAYS` (konstanta) diganti `windowDays()` yang membaca `config('rata_hari')`; jendela pembanding H-14..H-1 dihapus; `rata_rata` kini = total jendela grafik / panjang jendela; kunci `selisih` (persentase) dihapus; `kpi()` menerima `rataRata` hasil jendela grafik, bukan menghitung jendela terpisah.
- `templates/dashboard/index.php` - blok ikon tren + persentase diganti satu baris absolut; legenda grafik menjadi `Rata-rata 14 hari: X/hari` (garis putus-putus kini = nilai yang sama dengan kartu).
- `PRD.md` - keputusan no. 30. `docs/AUDIT.md` - bagian ini.

Tidak ada perubahan skema basis data.

Pemeriksaan yang dijalankan:

- `php -l` pada `src/Dashboard.php`, `templates/dashboard/index.php`, `config/config.php`, `src/helpers.php`: 0 galat.
- Tidak ada sisa `WINDOW_DAYS`, `selisih`, `kunjunganKemarin`, atau "vs kemarin" di seluruh berkas PHP (pencarian teks: 0 hasil).
- HTML `/dashboard` sebagai Kepala UKS: kartu menampilkan `rata-rata 14 hari: 0,9/hari`; legenda menampilkan `Rata-rata 14 hari: 0,9/hari`; kalimat "di atas rata-rata"/"di bawah rata-rata"/"Aktivitas pertama" **tidak ada**; garis rata-rata di grafik tetap tergambar. Angka 0,9 = 13 kunjungan / 14 hari, cocok dengan data (13 layanan).
- Override `config/config.local.php` diuji: menaruh `'school_name' => 'TEST OVERRIDDEN'` membuat sapaan dashboard ikut berubah, lalu berkas uji dihapus.

Catatan jujur: nilai ini dinilai dari HTML yang diretur server, bukan tangkapan layar.

---

## 13. Susulan: alur deploy GitHub dan privasi data siswa

Menyiapkan pemasangan/pembaruan di komputer UKS lewat repo GitHub **privat** dengan penarikan **manual**. Keputusannya di PRD no. 31.

**Perubahan privasi yang penting.** Berkas `DATA/BERSIH.xlsx` (nama + NISN siswa) sebelumnya **terlacak git**. Ia kini di-`git rm --cached` dan `DATA/` masuk `.gitignore`, sehingga data siswa tidak akan pernah ikut ke repo/remote. Berkasnya tetap ada di disk untuk impor.

Berkas yang disentuh/ditambah:

- `.gitignore` - menambah `/DATA/` (data pribadi siswa) dan `/config/config.local.php` (kredensial komputer); catatan keamanan diperbarui.
- `config/config.local.php.example` (baru) - contoh override lokal; `config/config.local.php` diabaikan git.
- `src/helpers.php` - `config()` membaca `config/config.local.php` bila ada dan menggabungkannya (`array_replace_recursive`) ke atas `config/config.php`.
- `sql/migrasi/README.md` (baru) - aturan perubahan skema untuk basis data yang sudah terisi (jangan menjalankan ulang `schema.sql`).
- `tools/perbarui.ps1` (baru) - `git pull --ff-only` + pastikan server hidup.
- `docs/deploy.md` (baru) - panduan pasang & perbarui di komputer UKS.
- `README.md` - struktur & bagian deploy diperbarui mengikuti keadaan baru.

Tidak ada perubahan skema basis data, dan `sql/schema.sql` **tidak** dijalankan ulang ke basis data `uks`.

Pemeriksaan yang dijalankan:

- `config()` diuji di CLI: `config('school_name')` mengembalikan nilai override saat `config.local.php` ada, dan kembali ke nilai bawaan setelah berkas itu dihapus.
- `data` → `git check-ignore` mengonfirmasi `DATA/BERSIH.xlsx` dan `config/config.local.php` diabaikan; berkas siswa tetap ada di disk.
- `tools/perbarui.ps1` lolos pemeriksaan parser PowerShell; berhenti dengan pesan jelas bila ada perubahan lokal yang belum di-commit.
- `php -l` pada `config/config.local.php.example`: 0 galat.

---

## 14. Susulan: rail navigasi sidebar (lipat, tooltip, aksesibilitas)

Merapikan pekerjaan sidebar yang sebelumnya setengah jalan. Keputusannya di PRD no. 32. Tidak ada perubahan rute, hak akses, atau skema basis data.

**Tiga cacat yang diperbaiki.**

1. **Tombol lipat menghilang saat rail.** Tombol ada di dalam `.sidebar-text`, dan CSS rail menyembunyikan seluruh `.sidebar-text`; akibatnya cara membuka kembali tidak terlihat. Logo dan tombol lipat kini dipisah: logo menjadi tautan Dashboard, tombol lipat tetap tampil di samping logo (rail) atau di ujung kanan header (terbuka).
2. **Warna tooltip dan menu aktif tidak sah.** `hsl(var(--muted))`, `hsl(var(--primary))`, `hsl(var(--border))`, `hsl(var(--card))`, dan `hsl(var(--foreground))` dipakai padahal token proyek berupa HEX dan bernama `--color-*`. Peramban membuang deklarasi itu, sehingga tooltip tampil tanpa latar dan menu aktif tanpa penanda. Semua diganti `var(--color-...)`; shadow memakai token `var(--shadow-soft)`.
3. **Ikon `panel-left-close`/`panel-left-open` tidak ada.** `Icons::render()` diam-diam jatuh ke ikon `minus`, jadi tombol lipat tampil sebagai garis datar - termasuk pada tombol lama di topbar. Pemindaian semua pemanggilan `icon()` juga menemukan `menu` (tombol navigasi mobile) dalam keadaan yang sama. Ketiga path Lucide ditambahkan ke `src/Icons.php`.

**Perbaikan lain.**

- Label menu saat rail memakai pola `sr-only`, bukan `display:none`, sehingga nama tautan tetap terbaca pembaca layar.
- `title` dihapus dari menu/tombol (sumber tooltip ganda); tooltip memakai `data-tooltip` dan muncul juga pada `:focus-visible`.
- Status lipat dibaca dari `localStorage` di script kecil setelah `<body>` dibuka, sebelum sidebar dirender, sehingga tidak ada animasi 276px → 80px setiap pindah halaman.
- Akses `localStorage` dibungkus `try/catch`; bila diblokir, sidebar tetap terbuka dan halaman tidak gagal.
- Tombol keluar di rail dinaikkan ke 40px; ikon tombol lipat disamakan ke `size-5`.

Berkas yang disentuh:

- `templates/partials/sidebar.php` - header dipisah menjadi tautan Dashboard + tombol `#sidebar-toggle`; `title` dihapus; focus ring tombol keluar.
- `templates/layout_app.php` - blok CSS rail ditulis ulang (warna token, tooltip tunggal, label `sr-only`), script pra-render, dan sinkronisasi label/ikon tombol lewat `#sidebar-toggle-icon`.
- `templates/partials/topbar.php` - tombol lipat desktop dihapus (sudah dipindah ke sidebar).
- `src/Icons.php` - path `panel-left-close`, `panel-left-open`, dan `menu`.
- `PRD.md` - keputusan no. 32. `docs/AUDIT.md` - bagian ini.

Pemeriksaan yang dijalankan:

- `php -l` pada `layout_app.php`, `sidebar.php`, `topbar.php`, dan `Icons.php`: 0 galat.
- Rute sebagai Kepala UKS: `/dashboard`, `/siswa`, `/layanan/baru`, `/laporan` semuanya 200, 0 peringatan PHP. `/siswa?verifikasi=belum` 200; `/verifikasi` tetap 302 sesuai rancangan.
- HTML `/dashboard`: 0 kemunculan `hsl(var(--`; 6 kemunculan `var(--color-`; tidak ada lagi `title="Dashboard"`/`title="Keluar"`; `id="sidebar-toggle"` ada; 10 `data-tooltip`; dua rujukan `uks-sidebar-collapsed` (script awal + script akhir).
- Pemindaian seluruh pemanggilan `icon()` (21 nama) terhadap `Icons::PATHS`: 0 nama tanpa path. Sebelum perbaikan, `menu`, `panel-left-close`, dan `panel-left-open` jatuh ke `minus`.
- Tombol lipat diuji lewat DOM: kelas `sidebar-collapsed` bertambah, `aria-label` dan `data-tooltip` berubah menjadi "Buka navigasi".
- Tangkapan layar Chrome headless pada 1440px: keadaan terbuka, rail, dan tooltip rail diperiksa. Tooltip tampil dengan latar, border, dan shadow; menu aktif rail punya latar + garis penanda; logo dan tombol lipat sama-sama terlihat.
- Data tidak berubah: 52 siswa, 13 layanan, 2 obat, 2 tindakan, 11 kategori keluhan.

Catatan jujur: tampilan mobile tidak dinilai dari tangkapan layar karena Chrome headless memaksa lebar viewport minimum (485px) saat diminta 390px; yang diperiksa hanya bahwa perubahan CSS rail dibatasi `@media (min-width: 1024px)`. Navigasi mobile tetap memakai tombol menu di topbar dan tidak tersentuh perubahan ini.

---

## 15. Susulan: modul Master (obat, tindakan, kategori keluhan)

Menutup prioritas pertama rencana perbaikan dan membuka jalan untuk DA-8. Keputusannya di PRD no. 33. Tidak ada perubahan skema basis data.

**Yang dibangun.**

- `src/Master.php` (baru) - daftar, ringkasan, pencarian per id, tambah, ubah, dan aktif/nonaktif untuk tiga jenis master. Nama tabel berasal dari daftar putih; seluruh kueri memakai prepared statement.
- `templates/master/index.php` (baru) - pemilih jenis (Obat / Tindakan / Kategori Keluhan), tiga kartu ringkasan (total/aktif/nonaktif), satu form tambah atau ubah, dan tabel yang tetap menampilkan baris nonaktif.
- `/master` (GET) untuk semua pengguna yang sudah masuk. `/master/tambah`, `/master/ubah`, dan `/master/status` (POST) hanya untuk Kepala UKS; peran diperiksa di server, bukan hanya dengan menyembunyikan form. Semua POST memakai CSRF dan pola PRG (`flash()` + `redirect()`).
- Tautan Ubah memakai `?jenis=...&ubah=ID#form-master`, sehingga satu form dipakai ulang tanpa modal atau JavaScript. Tautan Batal kembali ke daftar jenis yang sama.
- Menu **Master Obat, Tindakan & Kategori** di sidebar diaktifkan (`siap => true`); `master` dihapus dari daftar modul "belum siap".

**Aturan yang dijaga.**

- Tidak ada hapus permanen. Hanya `aktif = 1/0`; baris nonaktif tetap tampil di tabel dan tidak muncul di pilihan form layanan.
- Nama unik tanpa membedakan huruf besar/kecil. Duplikat ditolak dengan pesan Indonesia; bila baris yang bentrok sedang nonaktif, pesannya menyebutkan agar baris itu diaktifkan kembali, bukan ditambah baru.
- Nama dirapikan (spasi berlebih dibuang) dan dibatasi 120 karakter; dosis hanya untuk obat, opsional, maksimal 100 karakter.
- Petugas UKS membuka `/master` dalam mode hanya baca. Form dan tombol aksi tidak dirender, tetapi POST mereka tetap ditolak di server dengan pesan yang jelas.
- Tambah cepat di form Catat Layanan tidak berubah. Bila nama sudah ada tetapi nonaktif, tambah cepat mengaktifkannya kembali - diuji langsung lewat `/layanan/cepat`.

**Berkas yang disentuh:**

- `src/Master.php` - baru.
- `templates/master/index.php` - baru.
- `public/index.php` - rute master sebelum blok modul belum siap; `master` dikeluarkan dari daftar placeholder.
- `src/bootstrap.php` - memuat `Master.php`.
- `src/helpers.php` - menu master menjadi `siap => true`.
- `PRD.md` - keputusan no. 33 dan penegasan bahwa isi daftar masih menjadi pekerjaan terbuka (butir OPEN no. 1).
- `docs/AUDIT.md` - bagian ini, pembaruan DA-8, rencana prioritas, dan ringkasan eksekutif.

**Pemeriksaan yang dijalankan:**

- `php -l` pada berkas yang disentuh: 0 galat.
- Rute `/master` untuk Kepala UKS dan Petugas UKS: 200, 0 peringatan PHP. Varian `?jenis=tindakan`, `?jenis=kategori`, dan `?jenis=obat&ubah=1` juga 200; jenis asing jatuh ke Obat.
- 24 pemeriksaan alur otomatis lulus, mencakup: tambah (nama & dosis dirapikan), duplikat beda kapital ditolak, ubah nama + kosongkan dosis, nonaktifkan, baris nonaktif hilang dari form layanan, aktifkan kembali, Petugas tidak melihat form/aksi, POST Petugas ditolak tanpa menambah baris, tambah cepat mengaktifkan kembali obat nonaktif, serta data uji dibersihkan setelahnya.
- Tangkapan layar Chrome headless 1440px: daftar Obat sebagai Kepala UKS, form Ubah yang terisi, tampilan hanya-baca Petugas, dan daftar Kategori Keluhan. Form, chip status, tabel, dan catatan peran tampil sesuai token desain yang ada.
- Data kembali seperti semula setelah pengujian: 52 siswa, 13 layanan, 2 obat (keduanya aktif), 2 tindakan, 11 kategori keluhan.

Catatan jujur: modul ini menyediakan **alat** pengelolaan, bukan isi daftarnya. DA-8 tetap terbuka sampai Kepala UKS mengisi obat dan tindakan yang sebenarnya; angka analitik belum berubah karena datanya belum berubah.

---

## 16. Susulan: modul Akun dan wajib ganti sandi

Menutup prioritas kedua rencana perbaikan dan butir **KE-4**. Keputusannya di PRD no. 34. Ini perubahan skema pertama setelah basis data terisi, jadi `sql/migrasi/001-wajib-ganti-sandi.sql` **wajib dijalankan sebelum rilis dipakai**; menjalankan ulang `sql/schema.sql` tetap dilarang.

**Yang dibangun.**

- `src/Akun.php` (baru) - daftar, ringkasan, cari, ganti sandi sendiri, reset oleh Kepala UKS, tambah akun, dan aktif/nonaktif. Seluruh kueri memakai prepared statement; sandi disimpan dengan `password_hash()`.
- `templates/akun/index.php` (baru) - banner wajib ganti, form ganti sandi sendiri, empat kartu ringkasan, form tambah akun, form reset untuk akun terpilih, dan tabel akun dengan chip status + status sandi.
- `/akun` (GET) untuk semua pengguna yang sudah masuk. `/akun/sandi` (POST) untuk semua peran. `/akun/tambah`, `/akun/reset`, dan `/akun/status` (POST) hanya untuk Kepala UKS, diperiksa di server dan dilindungi CSRF.
- Login sekarang mengalihkan akun `harus_ganti_sandi = 1` ke `/akun?wajib=1`. Penjaga sesi baru membaca `aktif` dan `harus_ganti_sandi` dari basis data pada tiap permintaan: akun nonaktif langsung dikeluarkan, akun yang wajib ganti sandi hanya boleh membuka `/akun`, `/akun/sandi`, dan `/logout`.
- Menu sidebar menjadi **Kelola Akun** untuk Kepala UKS dan **Akun Saya** untuk Petugas UKS; `akun` dihapus dari daftar modul "belum siap".
- `sql/migrasi/001-wajib-ganti-sandi.sql` menambah kolom `pengguna.harus_ganti_sandi` dengan `DEFAULT 1`, sehingga akun lama langsung ditandai wajib ganti.

**Aturan yang dijaga.**

- Akun tidak pernah dihapus; hanya `aktif = 1/0`. Akun sendiri tidak dapat dinonaktifkan.
- Akun baru dan akun yang direset selalu `harus_ganti_sandi = 1`; sandi baru dari form sendiri mengisi `0`.
- Sandi baru 8-72 karakter, harus cocok dengan ulangannya, tidak sama dengan sandi saat ini, tidak sama dengan nama pengguna, dan tidak boleh memakai `uks12345`.
- Petugas UKS hanya melihat form ganti sandi sendiri. Form pengelolaan tidak dirender untuk mereka, dan POST mereka ke rute pengelolaan tetap ditolak dengan pesan.
- Penonaktifan berlaku pada permintaan berikutnya karena status dibaca dari basis data, bukan dari sesi.

**Berkas yang disentuh:**

- `src/Akun.php` - baru.
- `templates/akun/index.php` - baru.
- `src/Auth.php` - `status()` membaca `aktif` + `harus_ganti_sandi`.
- `src/bootstrap.php` - memuat `Akun.php`.
- `public/index.php` - penjaga sesi, rute akun, pengalihan login, penghapusan placeholder modul belum siap.
- `src/helpers.php` - menu akun aktif dan label dinamis per peran.
- `sql/schema.sql` - kolom `pengguna.harus_ganti_sandi`.
- `sql/migrasi/001-wajib-ganti-sandi.sql` - baru.
- `PRD.md`, `docs/deploy.md`, `README.md`, `docs/ERD.md` - keputusan, langkah migrasi, akun awal, dan kolom baru.
- `docs/AUDIT.md` - bagian ini, pembaruan KE-4, rencana prioritas, dan ringkasan eksekutif.

**Pemeriksaan yang dijalankan:**

- `php -l` pada `public/index.php`, `src/Akun.php`, `src/Auth.php`, `src/helpers.php`, dan `templates/akun/index.php`: 0 galat.
- Basis data dicadangkan ke berkas dump sebelum migrasi. Migrasi dijalankan pada MariaDB 10.4.32; kolom `harus_ganti_sandi` muncul dengan default `1`, dan ketiga akun lama bernilai `1`.
- 32 pemeriksaan alur otomatis lulus, mencakup: login dipaksa ke halaman akun, dashboard diblokir selama wajib ganti, sandi lama salah ditolak, sandi lama tidak boleh dipakai lagi, ganti sandi berhasil lalu dashboard terbuka, tambah akun, duplikat nama pengguna beda kapital ditolak, reset sandi menandai wajib ganti, nonaktifkan/aktifkan, akun sendiri tidak bisa dinonaktifkan, Petugas hanya melihat form sendiri, POST Petugas ke rute pengelolaan ditolak tanpa menambah baris, dan akun yang dinonaktifkan langsung dikeluarkan dari sesi.
- Tangkapan layar Chrome headless 1440px: halaman wajib ganti sandi, form ganti sandi sebagai Petugas UKS, dan halaman Kelola Akun sebagai Kepala UKS (ringkasan, form tambah, tabel, serta form reset terpilih).
- Data kembali seperti semula setelah pengujian: 52 siswa, 13 layanan, 2 obat, 2 tindakan, 11 kategori. Akun uji dihapus dan ketiga akun seed dikembalikan ke hash + `harus_ganti_sandi = 1`.

Catatan jujur: yang ditutup adalah **mekanismenya**, bukan seluruh risikonya. Sandi `uks12345` masih tertulis di `sql/seed.sql` sebagai kredensial masuk pertama. Pemasangan baru tetap harus melewati layar ganti sandi sebelum modul lain bisa dipakai, dan serah terima harus memastikan ketiga akun sudah melakukannya. Penjaga sesi juga belum menggantikan pemecahan rute (ST-1): `Auth::check()` masih ada di tiap blok rute, meskipun pemeriksaan status akun kini terpusat.

