# Analitik

Dokumen ini menjelaskan arti setiap angka di halaman **Analitik**
(`/dashboard/analitik`), aturan hitungnya, dan batas tafsirnya. Halaman ini
adalah tampilan BI, bukan pengganti Dashboard operasional:

- **Dashboard** menjawab "apa yang terjadi hari ini".
- **Analitik** menjawab "apa yang berubah, mengapa, dan apa tindak lanjutnya".

Halaman dapat dibuka oleh **Kepala UKS** dan **Petugas UKS**. Tidak ada
perubahan skema database operasional dan tidak ada pustaka grafik baru; semua
grafik dirender sebagai SVG/HTML di server.

## 1. Sumber dan aturan dasar

| Aturan | Penerapan |
|---|---|
| Layanan sah | Hanya baris `layanan.void = 0`. Baris yang dibatalkan hanya muncul di bagian **Mutu data**. |
| Tanggal | Semua tren dan rekap memakai `layanan.tanggal_layanan`, **bukan** `created_at`. `created_at` hanya waktu pencatatan. |
| Dimensi | Hanya kolom yang ada di skema: kategori, kelas saat layanan, status, suhu, obat, tindakan, gejala, hasil akhir penutupan kasus, peristiwa kasus, dan kelengkapan data. |
| Dimensi yang tidak ada | Jenis kelamin, usia, dan jam kunjungan tidak dicatat, jadi tidak pernah ditampilkan atau dikarang. |
| Konsistensi kategori | Tanpa filter, angka kategori mengikuti aturan rekap Laporan (satu kunjungan satu kategori). Dengan filter, angkanya subset dan bisa berbeda. |

### Kategori berkelompok

Sejak migrasi `002`, setiap kategori punya `kelompok` (sembilan kelompok tetap)
dan penanda `waspada_menular`; setiap tindakan punya `wajib_obat`. Halaman
Analitik **saat ini tetap memakai kategori sebagai dimensi** dan belum memecah
angka per kelompok, sehingga angka sebelum dan sesudah migrasi harus sama.
Kolom baru itu disiapkan untuk ekspor/BI tahap berikutnya, bukan untuk mengubah
metrik yang sudah ada. Arti dan aturan pengisiannya ada di
`docs/PEDOMAN-KATEGORI-KELUHAN.md`.

### Siklus kasus dan gejala terstruktur

Sejak migrasi `003`, tiga sumber data mentah baru tersedia:

- **Gejala** (`gejala` + `layanan_gejala`): relasi banyak-ke-banyak yang
  **opsional**. Satu kunjungan boleh punya nol sampai banyak gejala, sedangkan
  kategori keluhan tetap tunggal. Tidak adanya gejala berarti "tidak diisi",
  bukan "tidak ada gejala".
- **Penutupan kasus** (`layanan.hasil_akhir`, `selesai_pada`, `ditutup_oleh`):
  `hasil_akhir` berisi `tuntas`, `membaik`, `dirujuk`, atau `lainnya` dan
  **bukan diagnosis**. Kolom ini hanya terisi setelah kasus ditutup; data lama
  dibiarkan `NULL`, bukan ditebak. Menutup kasus tidak mengubah `status` maupun
  `tanggal_layanan`.
- **Peristiwa kasus** (`layanan_peristiwa`): jejak append-only berisi `dibuat`,
  `status_diubah`, `selesai`, `dibuka_kembali`, dan `dibatalkan`. Data lama
  tidak di-backfill; timeline-nya dibentuk virtual dari `layanan.created_at`.

Halaman Analitik **saat ini belum menampilkan metrik baru** ini. Angka yang
sudah ada tetap dihitung dari sumber yang sama, sehingga tidak berubah karena
migrasi `003`. Sumber baru disiapkan untuk ekspor/BI tahap berikutnya; sampai
fase itu dikerjakan, jangan menganggap arsip ekspor sebagai sumber lengkap
gejala dan penutupan kasus.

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

Hanya kelas yang punya kunjungan pada periode yang ditampilkan. Penyebut siswa
aktif memakai kelas dan status terkini dari tabel `siswa`, sedangkan pembilang
memakai kelas saat layanan (fallback ke kelas terkini bila snapshot kelas
historis kosong). Karena riwayat perubahan kelas/status tidak tersedia,
cakupan kelas adalah perbandingan indikatif, bukan roster historis yang presisi.

### Kunjungan berulang

| Metrik | Definisi |
|---|---|
| Distribusi | Siswa dikelompokkan: 1 kali, 2 kali, 3–4 kali, 5 kali atau lebih. |
| Siswa berulang | Siswa dengan > 1 kunjungan. |
| Kunjungan terbanyak | Jumlah kunjungan tertinggi oleh satu siswa pada periode. |
| Top 3 siswa | Tiga siswa dengan kunjungan terbanyak. Nama ditampilkan karena halaman ini dipakai internal UKS. |

Frekuensi dikelompokkan berdasarkan `siswa_id`, bukan kelas. Jika seorang
siswa tercatat pada beberapa kelas dalam satu periode, semua kunjungannya tetap
dijumlahkan sebagai satu siswa; Top 3 dapat menampilkan beberapa kelas.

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
- Gejala bersifat opsional: kunjungan tanpa gejala bukan bukti tidak ada
  gejala, hanya tidak diisi.
- `hasil_akhir` adalah hasil penutupan kasus, bukan diagnosis, dan tidak dapat
  disamakan dengan `status`. Kasus lama bisa tetap terbuka karena kolom baru
  tidak di-backfill.
- `layanan_peristiwa` adalah log operasional aplikasi (siapa mengubah apa dan
  kapan), bukan catatan klinis.
- Analitik tidak menggantikan pemeriksaan medis atau pencatatan manual UKS.

## 8. Ekspor Star Schema

Tombol **CSV Star Schema** pada Laporan menghasilkan arsip terpisah dari CSV
analitik lama. Ini hanya lapisan ekspor; tabel OLTP tidak diubah. Arsip
berisi tabel dimensi dan fakta ber-grain berbeda sehingga dapat dimuat ke
Excel Data Model, BigQuery, Pandas, atau alat BI.

| File | Grain | Primary key dan foreign key |
|---|---|---|
| `FACT_KUNJUNGAN` | Satu baris per layanan, termasuk layanan void. | PK `id_layanan`; FK `tanggal_layanan`, `siswa_id`, `kategori_keluhan_id`, `status_code`. |
| `FACT_PEMBERIAN_OBAT` | Satu baris per pasangan layanan–obat. | PK gabungan `(id_layanan, obat_id)`; FK `tanggal_layanan`, `siswa_id`, `obat_id`. |
| `FACT_TINDAKAN` | Satu baris per pasangan layanan–tindakan. | PK gabungan `(id_layanan, tindakan_id)`; FK `tanggal_layanan`, `siswa_id`, `tindakan_id`. |
| `DIM_WAKTU` | Satu baris per tanggal kalender pada periode ekspor. | PK `tanggal`; `is_akhir_pekan` hanya penanda Sabtu/Minggu, bukan hari libur operasional. |
| `DIM_SISWA` | Satu siswa yang muncul pada fact periode ini. | PK `siswa_id` dari OLTP; NISN tidak disertakan. |
| `DIM_KATEGORI_KELUHAN` | Satu kategori yang muncul ditambah anggota `0` untuk tanpa kategori. Belum membawa `kelompok`/`waspada_menular`; kolom itu disiapkan pada fase ekspor berikutnya. | PK `kategori_keluhan_id`. |
| `DIM_STATUS` | Satu kode status yang didukung aplikasi. | PK `status_code`. |
| `DIM_OBAT` | Satu obat yang muncul pada fact periode ini. | PK `obat_id`. |
| `DIM_TINDAKAN` | Satu tindakan yang muncul pada fact periode ini. Belum membawa `wajib_obat`; kolom itu disiapkan pada fase ekspor berikutnya. | PK `tindakan_id`. |

Ekspor CSV analitik v1 dan CSV Star Schema **belum membawa** kolom/tabel
Fase 2: `hasil_akhir`, `selesai_pada`, `ditutup_oleh`, `layanan_gejala`, dan
`layanan_peristiwa`. Dimensi kategori juga belum membawa `kelompok`/
`waspada_menular`, dan dimensi tindakan belum membawa `wajib_obat`. Kolom itu
ada di OLTP dan disiapkan untuk fase ekspor berikutnya; sampai saat itu, jangan
memakai arsip ekspor untuk menghitung gejala atau tingkat penutupan kasus.

```mermaid
erDiagram
    DIM_WAKTU ||--o{ FACT_KUNJUNGAN : tanggal_layanan
    DIM_SISWA ||--o{ FACT_KUNJUNGAN : siswa_id
    DIM_KATEGORI_KELUHAN ||--o{ FACT_KUNJUNGAN : kategori_keluhan_id
    DIM_STATUS ||--o{ FACT_KUNJUNGAN : status_code
    DIM_WAKTU ||--o{ FACT_PEMBERIAN_OBAT : tanggal_layanan
    DIM_SISWA ||--o{ FACT_PEMBERIAN_OBAT : siswa_id
    DIM_OBAT ||--o{ FACT_PEMBERIAN_OBAT : obat_id
    DIM_WAKTU ||--o{ FACT_TINDAKAN : tanggal_layanan
    DIM_SISWA ||--o{ FACT_TINDAKAN : siswa_id
    DIM_TINDAKAN ||--o{ FACT_TINDAKAN : tindakan_id
```

`id_layanan` dalam fact obat/tindakan dipakai untuk menelusuri layanan sumber,
bukan untuk membuat relasi antar-fact saat menghitung metrik. Hubungkan setiap
fact dengan dimensi masing-masing: waktu dan siswa ke ketiga fact; kategori
dan status ke fact kunjungan; obat ke fact pemberian obat; tindakan ke fact
tindakan. Jangan membuat join fact-kunjungan × fact-obat × fact-tindakan.
Contoh satu layanan dengan 2 obat dan 3 tindakan menghasilkan 1, 2, dan 3 baris
pada fact masing-masing—bukan 6 kunjungan.

### Ukuran dan aturan agregasi

- **Kunjungan sah:** `SUM(jumlah_kunjungan_sah)` dari `FACT_KUNJUNGAN`.
  `jumlah_layanan` bernilai 1 untuk semua baris; `jumlah_kunjungan_sah` bernilai
  0 pada layanan void. Jumlah baris fact bukan KPI kunjungan sah.
- **Kunjungan batal:** hitung `is_void = 1` pada `FACT_KUNJUNGAN`. Arsip CSV
  analitik lama tetap tersedia dan memuat alasan serta pelaku pembatalan;
  arsip dimensional tidak membawa alasan bebas atau nama pelaku.
- **Siswa dilayani/berulang:** hitung distinct `siswa_id` pada fact kunjungan,
  lalu agregasikan jumlah kunjungan per siswa sebelum membentuk distribusi.
- **Obat/tindakan:** `SUM(jumlah_relasi)` menghitung pasangan yang tercatat,
  bukan dosis atau pemberian fisik. Untuk jumlah kunjungan per obat/tindakan,
  gunakan hitungan distinct `id_layanan` dalam fact terkait. Nilainya boleh
  melampaui total kunjungan sah.
- **Kategori:** `kategori_keluhan_id = 0` artinya belum dikategorikan. Anggota
  ini bukan kategori keluhan untuk Pareto.
- **Status:** nilai kosong dinormalisasi menjadi `di_uks`, sama seperti
  definisi dashboard. Status bukan lokasi kejadian.
- **Kelas historis:** `kelas_saat_itu` disalin dari layanan. `kelas_analisis`
  memakai fallback kelas siswa terkini bila snapshot historis kosong, untuk
  menjaga kesesuaian dengan dashboard. `kelas_sumber` menandai asal nilai.
  Jangan menggunakan fallback seolah-olah data historis yang terverifikasi.
- **Privasi:** DIM_SISWA menyertakan nama agar hasil siswa berulang dapat
  ditindaklanjuti; NISN dan teks bebas keluhan tidak diekspor. Arsip tetap
  berisi data pribadi dan hanya boleh dibagikan sesuai kebutuhan internal UKS.
  `terverifikasi` dan nama adalah nilai saat ekspor, bukan riwayat perubahan
  siswa; ekspor ulang dapat menampilkan status/nama terkini.

CSV dimensional memakai UTF-8 tanpa BOM, koma, titik desimal, newline LF,
tanggal ISO `YYYY-MM-DD`, dan sel kosong untuk NULL. Dimensi berisi anggota yang
dipakai pada rentang ekspor, bukan seluruh master. Tidak dibuat DIM_KELAS karena
belum ada tabel master/riwayat kelas; kelas historis tetap atribut fact.

### Mapping dan alur data

| Sumber OLTP | Tujuan |
|---|---|
| `layanan.id`, `tanggal_layanan`, `siswa_id`, `kategori_keluhan_id`, `status`, `kelas_saat_itu`, `suhu`, `void` | `FACT_KUNJUNGAN` |
| `siswa.id`, `nama`, `terverifikasi` | `DIM_SISWA` untuk siswa yang muncul pada layanan periode |
| `kategori_keluhan.id`, `nama` (kelompok/penanda belum diekspor) | `DIM_KATEGORI_KELUHAN` |
| Kode `layanan.status` | `DIM_STATUS` |
| `layanan_obat` + `obat` | `FACT_PEMBERIAN_OBAT` + `DIM_OBAT` |
| `layanan_tindakan` + `tindakan` | `FACT_TINDAKAN` + `DIM_TINDAKAN` |
| `tanggal_layanan` | `DIM_WAKTU` kalender penuh sesuai rentang ekspor |

Alurnya: laporan mengambil kunjungan sah, relasi obat/tindakan, dan daftar
void per periode; pembentuk ekspor mengubah key OLTP menjadi FK konsisten,
menghasilkan file dimensi/fact, lalu memasukkannya ke ZIP bersama kamus data.
Tidak ada tabel warehouse persisten atau perubahan pada sumber OLTP.

### Menghubungkan file

Di Excel, impor semua CSV dari ZIP sebagai tabel, centang **Add this data to
the Data Model**, lalu buat relasi satu-ke-banyak berikut:

- `DIM_WAKTU[tanggal]` → kolom `tanggal_layanan` pada ketiga fact.
- `DIM_SISWA[siswa_id]` → kolom `siswa_id` pada ketiga fact.
- `DIM_KATEGORI_KELUHAN[kategori_keluhan_id]` dan `DIM_STATUS[status_code]`
  → kolom sejenis pada `FACT_KUNJUNGAN`.
- `DIM_OBAT[obat_id]` → `FACT_PEMBERIAN_OBAT[obat_id]`.
- `DIM_TINDAKAN[tindakan_id]` → `FACT_TINDAKAN[tindakan_id]`.

Pastikan key di sisi dimensi unik. Jangan membuat relasi antar-fact atau
menghitung `FACT_KUNJUNGAN` setelah fact obat/tindakan digabung.

Contoh agregasi kunjungan yang aman di SQL (misalnya setelah file dimuat ke
BigQuery):

```sql
SELECT w.tahun, w.bulan, SUM(f.jumlah_kunjungan_sah) AS kunjungan
FROM `project.dataset.FACT_KUNJUNGAN` AS f
JOIN `project.dataset.DIM_WAKTU` AS w
  ON w.tanggal = f.tanggal_layanan
GROUP BY w.tahun, w.bulan
ORDER BY w.tahun, w.bulan;
```

Contoh frekuensi obat terpisah dari kunjungan:

```sql
SELECT o.nama_obat, SUM(f.jumlah_relasi) AS relasi_tercatat,
       COUNT(DISTINCT f.id_layanan) AS kunjungan_dengan_obat
FROM `project.dataset.FACT_PEMBERIAN_OBAT` AS f
JOIN `project.dataset.DIM_OBAT` AS o USING (obat_id)
GROUP BY o.nama_obat
ORDER BY relasi_tercatat DESC;
```

Di Python, muat file masing-masing dengan `pandas.read_csv`; tanggal dapat
diparse dengan `pd.to_datetime(..., format="%Y-%m-%d")`. Gunakan merge
many-to-one dari fact ke dimensinya. Untuk menghitung kunjungan, jumlahkan
`jumlah_kunjungan_sah` dari fact kunjungan saja; gunakan fact obat/tindakan
untuk analisis item.
