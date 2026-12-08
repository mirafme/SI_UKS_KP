# Skenario Use Case SI UKS

Dokumen ini memuat skenario use case inti SI UKS. Penomoran mengacu pada
Gambar 4.1 (diagram use case) dan menjadi rujukan tabel skenario pada BAB IV
laporan KP.

Aktor yang terlibat:

- **Petugas UKS** — mencatat layanan, mengelola data siswa, mengisi presensi
  kerja, dan menyusun laporan harian.
- **Kepala UKS** — memverifikasi data, mengawasi kepatuhan presensi, mengelola
  master data dan akun, serta mengekspor laporan.

Sepuluh skenario berikut mewakili fungsi yang paling banyak memuat aturan
bisnis. Use case CRUD sederhana lainnya (UC02, UC03, UC04, UC05, UC07, UC11,
UC12, UC17, UC18, UC19) mengikuti pola yang sama dengan skenario di bawah.

---

## UC01 — Masuk

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC01 Masuk |
| Aktor | Petugas UKS, Kepala UKS |
| Prakondisi | Pengguna sudah terdaftar pada tabel `pengguna` dengan status aktif. |
| Alur utama | 1. Pengguna membuka halaman masuk.<br>2. Sistem menampilkan formulir username dan kata sandi.<br>3. Pengguna mengisi kredensial lalu menekan **Masuk**.<br>4. Sistem memeriksa token CSRF, kelengkapan isian, dan kecocokan kata sandi.<br>5. Sistem membuat sesi, mencatat waktu masuk, lalu mengarahkan pengguna ke dashboard sesuai perannya.<br>6. Sistem menampilkan menu yang sesuai: Petugas UKS mendapat menu Presensi Kerja, Kepala UKS mendapat menu Kepatuhan Presensi dan Kelola Akun. |
| Alur alternatif | A1. Isian kosong → sistem menampilkan pesan pada field terkait.<br>A2. Username atau kata sandi salah → sistem menampilkan pesan “Nama pengguna atau kata sandi salah” tanpa menyebut field mana yang keliru.<br>A3. Akun ditandai wajib ganti sandi → sistem mengarahkan ke halaman ganti sandi dan membatasi akses ke menu lain sampai sandi diperbarui.<br>A4. Akun tidak aktif → sistem menolak masuk dan mengakhiri sesi. |
| Pascakondisi | Sesi aktif terbentuk; pengguna berada di dashboard dan seluruh permintaan berikutnya membawa identitas sesi. |

---

## UC06 — Verifikasi Siswa

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC06 Verifikasi Siswa |
| Aktor | Kepala UKS |
| Prakondisi | Kepala UKS sudah masuk; terdapat siswa dengan status `terverifikasi = 0`. |
| Alur utama | 1. Kepala UKS membuka menu **Verifikasi**.<br>2. Sistem menampilkan daftar siswa yang belum terverifikasi beserta progres verifikasi.<br>3. Kepala UKS memilih siswa dan membuka halaman detailnya.<br>4. Kepala UKS memeriksa nama, kelas, dan NISN terhadap daftar induk sekolah, lalu mengisi NISN bila belum ada.<br>5. Kepala UKS menekan **Verifikasi**.<br>6. Sistem memvalidasi token CSRF, peran, dan keunikan NISN.<br>7. Sistem menandai siswa terverifikasi dan mencatat perubahan pada log audit. |
| Alur alternatif | A1. NISN sudah dipakai siswa lain → sistem menolak dan menampilkan pesan duplikasi.<br>A2. NISN dikosongkan → sistem tetap boleh menyimpan bila kolom NISN opsional, tetapi status verifikasi hanya berubah setelah data dianggap lengkap.<br>A3. Pengguna bukan Kepala UKS → sistem menolak permintaan dan menampilkan pesan hak akses. |
| Pascakondisi | Siswa berstatus terverifikasi; jumlah siswa belum terverifikasi berkurang satu. |

---

## UC08 — Catat Layanan

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC08 Catat Layanan |
| Aktor | Petugas UKS |
| Prakondisi | Petugas UKS sudah masuk; siswa berstatus aktif tersedia pada data induk. |
| Alur utama | 1. Petugas UKS membuka menu **Catat Layanan**.<br>2. Sistem menampilkan pencarian siswa aktif.<br>3. Petugas UKS mencari berdasarkan nama atau NISN lalu memilih siswa.<br>4. Sistem menampilkan formulir kunjungan dengan identitas siswa dan tanggal hari ini.<br>5. Petugas UKS mengisi keluhan, kategori keluhan, suhu tubuh, status layanan (`di_uks`, `di_kamar`, atau `dirujuk`), minimal satu tindakan, serta obat, gejala, dan tindak lanjut bila ada.<br>6. Petugas UKS menekan **Simpan layanan**.<br>7. Sistem memeriksa token CSRF, peran, tanggal tidak melewati hari ini, suhu 34,0–42,0 °C, kategori aktif, dan minimal satu tindakan aktif.<br>8. Sistem menyimpan `layanan`, relasi tindakan/obat/gejala, dan peristiwa `dibuat` dalam satu transaksi.<br>9. Bila petugas yang sama sudah memiliki laporan harian submitted pada tanggal tersebut dan presensi pulang belum tercatat, sistem mengembalikan laporan ke status draf.<br>10. Sistem mengarahkan ke halaman detail siswa dan menampilkan konfirmasi. |
| Alur alternatif | A1. Siswa belum terdaftar → petugas memakai UC05 Tambah Siswa, lalu kembali ke formulir.<br>A2. Kategori/tindakan/obat belum ada → petugas memakai fitur tambah cepat master (UC17) tanpa meninggalkan formulir.<br>A3. Validasi gagal → sistem menampilkan pesan per field dan mempertahankan isian.<br>A4. Klinik langsung menutup kasus → petugas mengisi hasil akhir dan menandai selesai; sistem mencatat peristiwa `selesai` dan waktu selesai. |
| Pascakondisi | Satu kunjungan tercatat dan tampil pada riwayat siswa, dashboard, laporan harian, serta analitik. |

---

## UC09 — Perbaiki Layanan

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC09 Perbaiki Layanan |
| Aktor | Petugas UKS, Kepala UKS |
| Prakondisi | Catatan layanan ada dan belum dibatalkan; pengguna berhak mengubah catatan tersebut. |
| Alur utama | 1. Pengguna membuka riwayat layanan siswa.<br>2. Pengguna memilih **Perbaiki** pada catatan yang dituju.<br>3. Sistem memeriksa hak ubah: Petugas UKS hanya untuk catatan miliknya pada hari yang sama dan sebelum presensi pulang; Kepala UKS dapat mengubah catatan kapan saja.<br>4. Sistem menampilkan formulir berisi nilai lama.<br>5. Pengguna memperbaiki keluhan, suhu, status, tindakan, obat, gejala, atau tindak lanjut.<br>6. Pengguna menekan **Simpan perubahan**.<br>7. Sistem memvalidasi ulang seluruh aturan layanan dan menyimpan perubahan.<br>8. Sistem mencatat peristiwa `status_diubah` bila status berubah, lalu mengembalikan laporan harian terkait ke draf bila syaratnya terpenuhi. |
| Alur alternatif | A1. Catatan sudah dibatalkan → sistem menolak perubahan.<br>A2. Catatan milik petugas lain → petugas ditolak; Kepala UKS tetap boleh.<br>A3. Presensi pulang sudah tercatat → petugas tidak boleh mengubah; perubahan menjadi wewenang Kepala UKS. |
| Pascakondisi | Catatan layanan diperbarui tanpa menghapus riwayat peristiwa sebelumnya. |

---

## UC10 — Void Layanan

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC10 Void Layanan |
| Aktor | Petugas UKS (catatan sendiri, hari yang sama), Kepala UKS (kapan saja) |
| Prakondisi | Catatan layanan ada dan belum dibatalkan. |
| Alur utama | 1. Pengguna membuka riwayat layanan siswa.<br>2. Pengguna memilih **Batalkan** pada catatan yang dituju.<br>3. Sistem menampilkan formulir alasan pembatalan.<br>4. Pengguna mengisi alasan lalu menekan **Batalkan catatan**.<br>5. Sistem memeriksa token CSRF, hak void, dan alasan wajib.<br>6. Sistem mengisi kolom `void`, `alasan_void`, `void_oleh`, dan `void_pada`; baris tidak dihapus.<br>7. Sistem mencatat peristiwa `dibatalkan` dan mengembalikan laporan harian petugas ke draf bila presensi pulang belum tercatat. |
| Alur alternatif | A1. Alasan kosong → sistem menolak.<br>A2. Petugas mencoba membatalkan catatan hari lalu atau catatan petugas lain → sistem menolak; Kepala UKS tetap boleh.<br>A3. Presensi pulang sudah tercatat → void oleh petugas ditolak; Kepala UKS dapat menanganinya melalui mekanisme kepatuhan. |
| Pascakondisi | Catatan tidak lagi dihitung pada laporan dan analitik, tetapi tetap tersimpan untuk audit. |

---

## UC13 — Lihat dan Ekspor Laporan

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC13 Lihat Laporan, UC14 Ekspor Excel, UC15 Ekspor CSV |
| Aktor | Petugas UKS (lihat), Kepala UKS (lihat dan ekspor) |
| Prakondisi | Pengguna sudah masuk; data layanan pada periode yang dipilih tersedia. |
| Alur utama | 1. Pengguna membuka menu **Laporan**.<br>2. Sistem menampilkan pemilih periode: harian, bulanan, atau tahunan.<br>3. Pengguna memilih periode lalu menekan **Terapkan**.<br>4. Sistem menghitung ringkasan kunjungan, sebaran kategori, rekap per bulan, dan daftar layanan dari data `void = 0`.<br>5. Sistem menampilkan laporan pada layar.<br>6. Kepala UKS memilih **Unduh Excel** atau **Unduh CSV**.<br>7. Sistem menyusun berkas sesuai periode dan mengirimkannya sebagai unduhan. |
| Alur alternatif | A1. Periode tidak valid → sistem memakai periode tahun berjalan dan menampilkan pemberitahuan.<br>A2. Tidak ada data → sistem menampilkan keadaan kosong, bukan tabel kosong tanpa penjelasan.<br>A3. Petugas UKS mencoba mengunduh → tombol ekspor tidak ditampilkan dan permintaan langsung ditolak server. |
| Pascakondisi | Laporan tampil atau berkas terunduh; tidak ada perubahan data. |

---

## UC16 — Kelola Master

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC16 Kelola Master |
| Aktor | Kepala UKS |
| Prakondisi | Kepala UKS sudah masuk. |
| Alur utama | 1. Kepala UKS membuka menu **Master Data**.<br>2. Sistem menampilkan tab Obat, Tindakan, Kategori Keluhan, dan Gejala beserta ringkasan jumlah data.<br>3. Kepala UKS memilih **Tambah** atau **Ubah** pada salah satu jenis.<br>4. Sistem menampilkan formulir sesuai jenis: nama dan dosis untuk obat; nama serta penanda wajib obat untuk tindakan; nama dan kelompok untuk kategori; nama dan penanda waspada menular untuk gejala.<br>5. Kepala UKS menyimpan.<br>6. Sistem memvalidasi token CSRF, peran, keunikan nama, dan kelengkapan field.<br>7. Sistem menyimpan data dan menampilkan konfirmasi. |
| Alur alternatif | A1. Nama sudah dipakai → sistem menolak dan menandai field nama.<br>A2. Data master akan dinonaktifkan → sistem memakai status aktif/nonaktif, bukan menghapus, agar riwayat layanan lama tetap terbaca.<br>A3. Pengguna bukan Kepala UKS → sistem menolak seluruh permintaan tulis. |
| Pascakondisi | Data master bertambah atau berubah; pilihan pada formulir layanan mengikuti status aktif terbaru. |

---

## UC20 — Presensi Datang / Pulang

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC20 Presensi Datang / Pulang |
| Aktor | Petugas UKS |
| Prakondisi | Petugas UKS sudah masuk dan status hari adalah `bertugas`. |
| Alur utama | 1. Petugas UKS membuka menu **Presensi Kerja**.<br>2. Sistem menampilkan status hari ini: jam datang, jam pulang, status laporan, dan tombol aksi yang tersedia.<br>3. Petugas UKS menekan **Catat datang**.<br>4. Sistem menyimpan `jam_datang`, menghitung penanda terlambat bila shift sudah diatur, dan mencatat peristiwa presensi.<br>5. Setelah laporan harian submitted, tombol **Catat pulang** aktif.<br>6. Petugas UKS menekan **Catat pulang**; sistem menyimpan `jam_pulang`, menghitung penanda pulang awal, dan mencatat peristiwa. |
| Alur alternatif | A1. Datang/pulang tercatat dua kali → sistem menolak karena satu baris per pengguna per tanggal.<br>A2. Laporan belum submitted → tombol pulang terkunci dan sistem menjelaskan bahwa laporan harus disubmit lebih dulu.<br>A3. Kepala UKS membuka kunci darurat → petugas dapat mencatat pulang satu kali tanpa submit laporan; penggunaan kunci tercatat.<br>A4. Status hari `tidak_bertugas` → sistem tidak menampilkan tombol presensi. |
| Pascakondisi | Presensi hari itu tersimpan; ketepatan waktu menjadi bahan halaman Kepatuhan Presensi. |

---

## UC21 — Laporan Harian

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC21 Laporan Harian |
| Aktor | Petugas UKS |
| Prakondisi | Petugas UKS sudah masuk; data layanan hari itu sudah tercatat (boleh nol kunjungan). |
| Alur utama | 1. Petugas UKS membuka menu **Laporan**.<br>2. Sistem menyusun ringkasan otomatis dari layanan yang dicatat petugas tersebut pada tanggal itu.<br>3. Sistem menampilkan jumlah kunjungan, status draf, status presensi pulang, dan daftar kunjungan.<br>4. Petugas UKS memeriksa ringkasan dan mengisi catatan bila perlu.<br>5. Bila tidak ada kunjungan, petugas mencentang konfirmasi **nihil**.<br>6. Petugas UKS menekan **Submit laporan**.<br>7. Sistem mengunci baris laporan, menghitung ulang jumlah layanan di dalam transaksi, lalu mengubah status menjadi `submitted`.<br>8. Sistem mencatat peristiwa `disubmit` dan membuka izin presensi pulang. |
| Alur alternatif | A1. Laporan sudah submitted → sistem menolak submit ulang.<br>A2. Jumlah kunjungan nol tetapi konfirmasi nihil tidak dicentang → sistem menolak.<br>A3. Catatan melebihi 1.000 karakter → sistem menolak.<br>A4. Petugas menambah/mengubah/membatalkan layanan setelah submit → laporan otomatis kembali ke draf bila presensi pulang belum tercatat. |
| Pascakondisi | Laporan harian berstatus submitted dan presensi pulang terbuka; isi laporan tidak dapat diubah petugas. |

---

## UC22 — Kelola Kepatuhan

| Field | Keterangan |
| --- | --- |
| Kode / nama | UC22 Kelola Kepatuhan Presensi |
| Aktor | Kepala UKS |
| Prakondisi | Kepala UKS sudah masuk; terdapat data presensi dan laporan harian petugas pada periode yang dipilih. |
| Alur utama | 1. Kepala UKS membuka menu **Kepatuhan Presensi**.<br>2. Sistem menampilkan rekap kepatuhan: presensi datang/pulang, laporan submitted, laporan nihil, serta penanda terlambat dan pulang awal.<br>3. Kepala UKS memilih tanggal atau petugas untuk diperiksa.<br>4. Kepala UKS memilih salah satu tindakan: membuka kunci presensi pulang atau membuka kembali laporan yang sudah submitted.<br>5. Sistem menampilkan formulir alasan.<br>6. Kepala UKS mengisi alasan lalu menyimpan.<br>7. Sistem memvalidasi peran, token CSRF, dan alasan wajib, lalu mencatat peristiwa pada tabel peristiwa terkait. |
| Alur alternatif | A1. Alasan kosong → sistem menolak.<br>A2. Kunci presensi dibuka → kunci hanya berlaku untuk satu kali pemakaian dan tercatat siapa yang membuka.<br>A3. Laporan dibuka kembali → status laporan kembali ke draf; peristiwa submit lama tetap tersimpan.<br>A4. Pengguna bukan Kepala UKS → sistem menolak. |
| Pascakondisi | Tindakan koreksi tercatat permanen dan terlihat pada riwayat kepatuhan; tidak ada data yang dihapus. |
