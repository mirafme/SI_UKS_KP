# Pedoman Kategori Keluhan

Dokumen ini menjelaskan cara memilih, menambah, dan merawat **kategori keluhan**
di SI UKS. Tujuannya supaya data mentah yang dihasilkan petugas tetap bersih dan
bisa direkap, tanpa menambah beban input di meja UKS.

> **Penting:** SI UKS mencatat **keluhan/gejala**, bukan diagnosis. Kategori
> adalah kunci pengelompokan untuk rekap tren, bukan penilaian medis dan bukan
> pengganti pemeriksaan tenaga kesehatan.

---

## 1. Prinsip yang tidak berubah

1. **Satu kunjungan, satu kategori utama.** Kategori disimpan di
   `layanan.kategori_keluhan_id` (tunggal). Tindakan dan obat tetap boleh lebih
   dari satu lewat tabel relasi.
2. **Teks asli keluhan tetap disimpan.** Petugas tetap boleh menulis
   "pusing sejak upacara" di kolom keluhan. Kategori hanya menambah kunci agar
   teks yang berbeda-beda bisa dihitung bersama.
3. **Master tidak pernah dihapus.** Kategori yang tidak dipakai lagi
   dinonaktifkan (`aktif = 0`). Catatan lama masih menunjuk ke baris yang sama,
   sehingga riwayatnya tidak berubah.
4. **Kategori nonaktif tetap bisa dipertahankan.** Saat memperbaiki catatan
   lama, kategori yang sudah melekat pada catatan itu tetap muncul di dropdown
   dengan label `(nonaktif)`. Petugas tidak dipaksa mengganti kategori hanya
   untuk mengubah status atau keterangan.

---

## 2. Kelompok kategori

Kelompok adalah lapisan di atas kategori, dipakai untuk menyusun dropdown dan
membaca tren pada tingkat yang lebih kasar. Ada sembilan kelompok tetap:

| Urutan | Kelompok | Isi utama |
|---|---|---|
| 1 | `Demam` | Demam sebagai keluhan utama tanpa keluhan lain yang lebih spesifik |
| 2 | `Pernapasan` | Batuk/pilek, sakit tenggorokan, sesak napas |
| 3 | `Pencernaan` | Nyeri perut/maag, mual/muntah, diare |
| 4 | `Neurologis/umum` | Sakit kepala/pusing, lemas/pingsan |
| 5 | `Kulit` | Ruam/gatal kulit, alergi |
| 6 | `Cedera` | Luka/lecet/benturan, terkilir/nyeri otot |
| 7 | `Mata & telinga` | Sakit mata/telinga |
| 8 | `Gigi` | Sakit gigi/mulut |
| 9 | `Lain` | Lain-lain dan kategori baru hasil tambah cepat |

### Aturan demam

- **Suhu ≥ 38,0 °C adalah sumber tunggal penanda demam.** Angka suhu tetap
  dipakai apa adanya; kategori tidak boleh dipakai untuk "menaikkan" atau
  "menurunkan" status demam.
- Pilih kelompok `Demam` **hanya bila demam adalah keluhan utama** dan tidak ada
  keluhan lain yang lebih spesifik. Bila demam menyertai batuk, pilih
  `Batuk / pilek`; bila menyertai nyeri menelan, pilih `Sakit tenggorokan`.
- Jangan membuat kategori baru yang hanya mengganti kata "demam" bila maksudnya
  sama.

---

## 3. Daftar kategori bawaan

Kategori aktif setelah migrasi `002`:

| Kelompok | Kategori |
|---|---|
| Demam | Demam |
| Pernapasan | Batuk / pilek, Sakit tenggorokan, Sesak napas |
| Pencernaan | Nyeri perut / maag, Mual / muntah, Diare |
| Neurologis/umum | Sakit kepala / pusing, Lemas / pingsan |
| Kulit | Ruam / gatal kulit, Alergi |
| Cedera | Luka / lecet / benturan, Terkilir / nyeri otot |
| Mata & telinga | Sakit mata / telinga |
| Gigi | Sakit gigi / mulut |
| Lain | Lain-lain |

Dua kategori lama **tetap ada tetapi nonaktif** karena sudah dipecah:

| Kategori lama | Digantikan oleh |
|---|---|
| `Nyeri perut / mual` | `Nyeri perut / maag`, `Mual / muntah`, `Diare` |
| `Alergi / gatal` | `Ruam / gatal kulit`, `Alergi` |

Kategori lama tidak dihapus supaya layanan lama tetap terbaca. Jangan
mengaktifkannya kembali tanpa alasan kuat; memakai kategori baru lebih baik
untuk analisis ke depan.

---

## 4. Penanda `waspada_menular`

`kategori_keluhan.waspada_menular = 1` berarti kategori itu **layak dipantau
bila muncul berkelompok** (misalnya beberapa siswa satu kamar/kelas dengan
keluhan serupa dalam waktu dekat).

Penanda ini **bukan**:

- klaim bahwa keluhan itu penyakit menular;
- diagnosis;
- perintah isolasi atau rujukan otomatis.

Penanda ini hanya membantu Kepala UKS melihat pola. Keputusan medis tetap
diambil tenaga kesehatan. Contoh kategori bertanda: `Demam`, `Batuk / pilek`,
`Sakit tenggorokan`, `Mual / muntah`, `Diare`, `Ruam / gatal kulit`,
`Sakit mata / telinga`.

Saat menambah kategori baru lewat halaman Master, centang penanda ini hanya bila
kelompok keluhan itu memang perlu dipantau bila muncul bersamaan. Bila ragu,
biarkan tidak dicentang.

---

## 5. Penanda `wajib_obat` pada tindakan

Sebelumnya aplikasi menebak kewajiban memilih obat dari **nama** tindakan
"Obat". Cara itu rapuh: mengganti nama tindakan akan mematikan aturan tanpa
terlihat. Sekarang kewajiban disimpan sebagai kolom
`tindakan.wajib_obat` (0/1).

- Bila `wajib_obat = 1`, memilih tindakan itu di form layanan mewajibkan
  minimal satu obat dipilih. Dosis tetap opsional.
- Bila `wajib_obat = 0`, obat boleh dipilih tetapi tidak wajib.
- Halaman **Master → Tindakan** menyediakan centang **Mewajibkan obat**.
- Tambah cepat tindakan dari form layanan selalu membuat `wajib_obat = 0`;
  Kepala UKS dapat mengubahnya di halaman Master.

---

## 6. Menambah kategori baru

Kategori baru sebaiknya ditambahkan oleh **Kepala UKS** lewat
**Master → Kategori Keluhan**, bukan lewat tambah cepat, supaya kelompok dan
penandanya langsung benar.

Langkah:

1. Isi nama yang **spesifik dan tidak tumpang tindih** dengan kategori yang ada.
2. Pilih kelompok yang paling dekat.
3. Centang **Waspada menular** hanya bila perlu dipantau bila berkelompok.
4. Simpan, lalu periksa dropdown di form layanan.

Tambah cepat dari form layanan tetap tersedia untuk keadaan mendesak. Kategori
hasil tambah cepat otomatis masuk kelompok `Lain` dengan
`waspada_menular = 0`. Rapikan lewat Master setelah pelayanan selesai.

### Yang sebaiknya dihindari

- Nama yang hanya beda ejaan, mis. `Sakit perut` dan `Nyeri perut`.
- Nama diagnosis, mis. `Gastroenteritis` atau `ISPA`.
- Nama yang terlalu sempit untuk satu keluhan, mis. `Pusing setelah upacara`.
- Menggabungkan beberapa keluhan dalam satu nama, mis. `Demam, batuk, pilek`.

---

## 7. Mengubah dan menonaktifkan

- **Ubah nama** aman: catatan lama memakai `id`, bukan nama. Nama baru langsung
  terlihat pada catatan lama saat dibuka.
- **Ubah kelompok** hanya mengubah pengelompokan tampilan/rekap, bukan riwayat
  layanan.
- **Nonaktifkan** kategori yang tidak dipakai lagi. Jangan menghapus.
- Bila kategori nonaktif ternyata masih dipakai pada catatan lama, catatan itu
  tetap dapat diperbaiki tanpa mengganti kategori. Dropdown akan menampilkan
  pilihan tersebut dengan label `(nonaktif)`.

---

## 8. Urutan prioritas saat satu kunjungan punya banyak keluhan

Karena kategori bersifat tunggal, pilih keluhan yang **paling menentukan
tindakan**. Urutan sementara di bawah ini adalah panduan awal dan **wajib
divalidasi tenaga medis** sebelum dipakai sebagai kebijakan resmi:

1. Sesak napas
2. Diare / mual muntah
3. Ruam / gatal kulit
4. Nyeri perut / maag
5. Batuk / pilek
6. Keluhan lain

Bila keluhan utama tidak ada di daftar, pilih kategori yang paling dekat, atau
`Lain-lain` bila memang tidak ada yang cocok. Jangan memaksakan kategori yang
salah hanya agar masuk daftar.

---

## 9. Pemeriksaan setelah perubahan

Setelah menjalankan migrasi atau mengubah master:

1. Buka **Master → Kategori Keluhan** dan pastikan setiap kategori aktif punya
   kelompok.
2. Buka form **Catat Layanan**, pastikan dropdown tersusun per kelompok dan
   kategori nonaktif tidak muncul untuk catatan baru.
3. Buka satu catatan lama yang memakai kategori nonaktif, pastikan kategori itu
   masih terpilih dan catatan bisa disimpan tanpa mengganti kategori.
4. Pilih tindakan bertanda **Mewajibkan obat**, pastikan form menolak simpan
   bila belum ada obat.
5. Bandingkan angka Dashboard/Laporan sebelum dan sesudah migrasi. Migrasi
   master tidak boleh mengubah angka layanan.

---

## 10. Batas yang disengaja

- Tidak ada diagnosis ICD-10.
- Tidak ada kategori khusus kesehatan mental.
- Tidak ada peringatan wabah otomatis.
- Tidak ada penghapusan master lama.
- Penanda `waspada_menular` tidak mengubah alur pelayanan; ia hanya bahan
  pemantauan.
