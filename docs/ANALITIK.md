# Analitik

Dokumen ini menjelaskan arti setiap angka di halaman **Analitik**
(`/dashboard/analitik`), aturan hitungnya, dan batas tafsirnya. Halaman ini
adalah tampilan BI, bukan pengganti Dashboard operasional:

- **Dashboard** menjawab "apa yang terjadi hari ini".
- **Analitik** menjawab "apa yang berubah, mengapa, dan apa tindak lanjutnya".

Halaman dapat dibuka oleh **Kepala UKS** dan **Petugas UKS**. Tidak ada
perubahan skema dan tidak ada pustaka grafik baru; semua grafik dirender
sebagai SVG/HTML di server.

## 1. Sumber dan aturan dasar

| Aturan | Penerapan |
|---|---|
| Layanan sah | Hanya baris `layanan.void = 0`. Baris yang dibatalkan hanya muncul di bagian **Mutu data**. |
| Tanggal | Semua tren dan rekap memakai `layanan.tanggal_layanan`, **bukan** `created_at`. `created_at` hanya waktu pencatatan. |
| Dimensi | Hanya kolom yang ada di skema: kategori, kelas saat layanan, status, suhu, obat, tindakan, dan kelengkapan data. |
| Dimensi yang tidak ada | Jenis kelamin, usia, dan jam kunjungan tidak dicatat, jadi tidak pernah ditampilkan atau dikarang. |
| Konsistensi kategori | Tanpa filter, angka kategori mengikuti aturan rekap Laporan (satu kunjungan satu kategori). Dengan filter, angkanya subset dan bisa berbeda. |

## 2. Periode, pembanding, dan filter

Halaman memakai **periode kalender**, bukan rentang bergulir 30/90/365 hari.
Pengguna memilih **jenis periode**, lalu **nilai periode**:

| Jenis | Nilai | Contoh label |
|---|---|---|
| Bulan | `YYYY-MM` | Oktober 2026 |
| Semester | `YYYY-ganjil` / `YYYY-genap` | Semester Ganjil 2026/2027 |
| Tahun | `YYYY` | Tahun 2026 |

- **Batas semester** mengikuti kalender sekolah: **Ganjil Juli-Desember**,
  **Genap Januari-Juni**. Tahun ajaran ditulis `2026/2027`, jadi Semester
  Genap 2026 berarti Januari-Juni 2026 dan berada di tahun ajaran 2025/2026.
- **Periode bawaan** adalah periode lengkap terakhir yang memuat data terakhir;
  bila periode itu masih berjalan, halaman mundur satu periode. Dalam praktik,
  membuka halaman tanpa parameter biasanya menampilkan bulan lengkap terakhir.
- **Periode berjalan** (bulan/semester/tahun yang belum selesai) dipotong
  sampai hari ini dan diberi tanda **Berjalan**. Arah tren tidak disimpulkan
  sampai periodenya selesai.
- **Pembanding** adalah periode sejenis tepat sebelumnya: bulan sebelumnya,
  semester sebelumnya, atau tahun sebelumnya. Contoh: Oktober 2026 dibandingkan
  September 2026; Semester Ganjil 2026/2027 dibandingkan Semester Genap
  2025/2026.
- Pembanding hanya dipakai bila seluruh rentangnya **tercakup penuh** oleh data.
  Bila data baru dimulai di tengah periode pembanding, arah tren dan persentase
  ditahan; halaman tetap menampilkan angka apa adanya.
- Arah tren dihitung dari **rata-rata kunjungan per hari**, bukan total mentah,
  karena bulan dan semester bisa berbeda panjang. Total tiap periode tetap
  ditulis pada kartu kesimpulan.
- Filter yang tersedia: kategori (termasuk **Tanpa kategori**), kelas, dan
  status. Filter dikirim lewat form GET dengan tombol **Terapkan**; **Reset**
  mengembalikan dimensi ke "semua" tanpa mengubah jenis/nilai periode.
- Karena daftar nilai bergantung pada jenis, mengubah jenis periode dilakukan
  dalam dua langkah: pilih jenis, tekan **Terapkan**, lalu pilih nilainya.
- Keadaan kosong dibedakan:
  - **periode memang kosong** — belum ada layanan pada periode itu;
  - **tidak ada yang cocok dengan filter** — tombol **Hapus filter** disediakan.

## 3. Ambang sampel

- Di bawah **20 kunjungan**, kesimpulan arah dan persentase tidak
  disimpulkan. Halaman menampilkan "data belum cukup".
- Aturan ini juga berlaku pada periode pembanding: bila salah satu periode
  di bawah 20 kunjungan, delta tidak dihitung.
- Tujuannya mencegah fluktuasi kecil terbaca sebagai pola.

## 4. Kamus metrik

### KPI

| Metrik | Definisi | Catatan |
|---|---|---|
| Total kunjungan | Jumlah layanan sah pada periode. | `COUNT(*)` dengan `void = 0`. |
| Rata-rata kunjungan/hari | Total kunjungan dibagi jumlah hari kalender periode. | Hari tanpa kunjungan tetap masuk penyebut. |
| Siswa dilayani | Jumlah siswa unik yang punya minimal satu layanan sah. | `COUNT(DISTINCT siswa_id)`. |
| Dirujuk | Jumlah layanan berstatus `dirujuk`. | Persentase dari total kunjungan. |
| Siswa berulang | Jumlah siswa dengan lebih dari satu kunjungan pada periode. | Persentase dari siswa unik. |
| Delta total | Perubahan total kunjungan dibanding periode pembanding. | Hanya muncul bila kedua periode ≥ 20 kunjungan dan pembanding lengkap. |

### Arah kunjungan (tren)

| Metrik | Definisi |
|---|---|
| Mode harian | Dipakai untuk periode bulanan; satu batang = satu hari. |
| Mode bulanan | Dipakai untuk periode semester atau tahun; satu batang = satu bulan kalender. |
| Butir belum penuh | Hari ini atau bulan kalender yang terpotong oleh awal/akhir periode. Ditandai batang lebih pudar. |
| Rata-rata | Hanya dari butir penuh. Butir belum penuh tidak ikut dihitung agar garis rata-rata tidak tertarik turun. |
| Puncak | Butir dengan kunjungan terbanyak pada periode. |

Batang bernilai nol tidak digambar. Batang 2 px untuk nilai nol mudah
disalahbaca sebagai kunjungan kecil, padahal artinya tidak ada kunjungan.

### Pola hari

| Metrik | Definisi |
|---|---|
| Rata-rata per hari | Total kunjungan pada hari tersebut dibagi jumlah kemunculan hari itu dalam periode. |
| Total | Jumlah kunjungan pada hari tersebut. Ditampilkan eksplisit agar rata-rata tidak disalahartikan sebagai total. |

Hari tanpa kunjungan tetap masuk penyebut.

### Pareto kategori

| Metrik | Definisi |
|---|---|
| Kunjungan terkategori | Jumlah layanan sah yang punya `kategori_keluhan_id`. |
| Porsi | Kunjungan kategori dibagi total kunjungan terkategori. |
| Kumulatif | Jumlah porsi kategori ini dan semua kategori di atasnya. |
| `pareto80` | Jumlah kategori teratas yang kumulatifnya mencapai 80%. |
| Tanpa kategori | Layanan sah tanpa kategori. Tidak ikut peringkat, tetapi disebut terpisah. |

Urutan peringkat dibaca menurun per kolom (Pareto), bukan menyamping.
Persentase dibulatkan ke bilangan bulat sehingga jumlah semua baris bisa
sedikit melebihi 100%; angka kumulatif adalah acuan.

### Kelas

| Metrik | Definisi |
|---|---|
| Kelas | `kelas_saat_itu`; bila kosong, memakai kelas siswa saat ini. |
| Kunjungan | Jumlah layanan sah di kelas tersebut. |
| Siswa | Jumlah siswa unik di kelas tersebut yang dilayani. |
| Kunjungan/siswa | Kunjungan dibagi siswa unik. |
| Siswa aktif | Jumlah siswa berstatus `aktif` di kelas tersebut. |
| Cakupan | Siswa unik yang dilayani dibagi siswa aktif. |

Hanya kelas yang punya kunjungan pada periode yang ditampilkan.

### Kunjungan berulang

| Metrik | Definisi |
|---|---|
| Distribusi | Siswa dikelompokkan: 1 kali, 2 kali, 3–4 kali, 5 kali atau lebih. |
| Siswa berulang | Siswa dengan > 1 kunjungan. |
| Kunjungan terbanyak | Jumlah kunjungan tertinggi oleh satu siswa pada periode. |
| Top 3 siswa | Tiga siswa dengan kunjungan terbanyak. Nama ditampilkan karena halaman ini dipakai internal UKS. |

### Status dan keparahan

| Metrik | Definisi |
|---|---|
| Di UKS | Status `di_uks` atau status kosong (dianggap di UKS). |
| Di kamar | Status `di_kamar`. |
| Dirujuk | Status `dirujuk`. |
| Suhu normal | `< 37,5 °C`. |
| Suhu perlu perhatian | `37,5–37,9 °C`. |
| Suhu demam | `≥ 38,0 °C`. |
| Tidak diukur | `suhu IS NULL`. |
| Rata-rata suhu | Hanya dari kunjungan yang punya nilai suhu. |

Komposisi suhu ditampilkan sebagai satu batang tersegmentasi. Porsi dihitung
dari seluruh kunjungan, termasuk yang tidak diukur.

### Obat dan tindakan

| Metrik | Definisi |
|---|---|
| Jumlah pemberian | Jumlah baris pemakaian obat/tindakan pada periode. |
| Porsi | Jumlah pemberian dibagi **total kunjungan sah**, bukan dibagi total pemberian. |

Satu kunjungan bisa memakai lebih dari satu obat/tindakan, sehingga total
pemberian bisa melebihi total kunjungan.

### Mutu data

| Temuan | Definisi | Penyebut porsi |
|---|---|---|
| Belum dikategorikan | Layanan sah tanpa `kategori_keluhan_id`. | Kunjungan sah |
| Suhu tidak diukur | Layanan sah dengan `suhu IS NULL`. | Kunjungan sah |
| Tanpa tindakan & obat | Layanan sah tanpa baris di `layanan_obat` dan `layanan_tindakan`. | Kunjungan sah |
| Dibatalkan (void) | Layanan dengan `void = 1` pada periode. | Kunjungan sah + void |
| Data siswa tidak lengkap | Layanan tanpa siswa valid/nama. | Kunjungan sah |

Angka 0 berarti tidak ada temuan, bukan data hilang. Baris bernilai 0
ditampilkan meredup agar tidak terlihat seperti masalah.

## 5. Kesimpulan utama

Kartu kesimpulan disusun dengan pola **kesimpulan → bukti → implikasi**.
Isinya dibuat dari aturan, bukan teks bebas:

- arah tren dibanding pembanding (bila sampel dan cakupan memadai);
- kategori dominan dan porsi 80%;
- hari tersibuk;
- siswa berulang;
- kualitas data bila ada celah mencolok.

Bila syarat data tidak terpenuhi, kartu menampilkan "data belum cukup" atau
tidak menampilkan klaim arah sama sekali.

## 6. Data demo

Data contoh untuk mencoba halaman dihasilkan oleh seeder deterministik
`tools/seed-demo.php` (kelas `DemoSeed`). Data ini:

- mencakup sekitar 13 bulan dan 900-an layanan;
- ditandai di tabel `_seed_demo`;
- tidak mencampur dengan layanan non-demo kecuali dijalankan dengan
  `--izinkan-campur`;
- dapat dihapus lewat `tools/hapus-demo.php`.

Selama data demo ada, halaman menampilkan badge **Data demo**. Tanggal layanan
demo bisa mendahului `digital_start_date`, jadi riwayat awal bukan rekaman
asli. Ini dijelaskan juga di bagian **Cara membaca angka ini** pada halaman.

## 7. Batas tafsir

- Angka kecil mudah berubah; jangan mengambil keputusan dari < 20 kunjungan.
- Kategori hanya seakurat pencatatan. "Tanpa kategori" adalah celah data,
  bukan kategori keluhan.
- Kelas memakai kelas saat layanan; siswa yang naik kelas tetap dihitung pada
  kelas lama untuk layanan lama.
- Tidak ada klaim tentang jenis kelamin, usia, atau jam kunjungan karena
  datanya tidak tersedia.
- Analitik tidak menggantikan pemeriksaan medis atau pencatatan manual UKS.
