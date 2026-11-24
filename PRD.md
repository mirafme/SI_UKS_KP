# PRD — Sistem Informasi Pengelolaan UKS Berbasis Web

- **Versi:** 1.0 (draft)
- **Tanggal:** 14 Oktober 2026
- **Platform:** Web (PHP + MySQL), dijalankan lokal di PC UKS
- **Status:** Disetujui pemilik produk; beberapa item masih OPEN

## 1. Latar belakang & masalah

Riwayat layanan UKS saat ini tersebar di file Excel bulanan, grup WhatsApp, dan buku fisik. Menelusuri riwayat layanan seorang siswa mengharuskan pencarian dari beberapa sumber.

**Masalah utama:** tidak ada satu sumber terpusat untuk mencatat, mencari, dan menelusuri riwayat layanan siswa.

## 2. Tujuan & metrik keberhasilan

- Memusatkan pencatatan layanan, pencarian, dan penelusuran riwayat siswa.
- **Metrik keberhasilan:**
  - Riwayat satu siswa ditemukan **< 1 menit**.
  - **100%** layanan baru tercatat di sistem (bukan Excel) selama periode uji.
  - Laporan per periode dihasilkan **tanpa** rekap manual di Excel.
  - **Nol** duplikat NISN pada tabel siswa.

## 3. Ruang lingkup

**Dalam MVP:**
Auth & peran; manajemen akun oleh Kepala UKS; master siswa + impor data awal + anti-duplikat NISN; pencatatan layanan (multi-tindakan & multi-obat); quick-add + rekonsiliasi; koreksi/void; pencarian + riwayat; laporan per periode (harian/bulanan/tahunan) + ekspor Excel + CSV analitik; metadata audit.

**Di luar MVP:**
Migrasi data lama; audit lengkap sebelum/sesudah; log akses lihat; akun guru/wali; notifikasi; multi-sekolah.

**Proposed (menyusul):** rekap lintas periode (mis. perbandingan tahun).

## 4. Pengguna & hak akses

| Aksi | Petugas UKS | Kepala UKS (admin) |
|---|---|---|
| Lihat/cari riwayat siswa mana pun | Ya | Ya |
| Catat layanan | Ya | Ya |
| Perbaiki input sendiri (hari layanan sama) | Ya | Ya |
| Koreksi catatan orang lain / hari-hari lalu | Tidak | Ya |
| Void catatan (+ alasan) | Tidak | Ya |
| Kelola master obat & tindakan | Tambah-cepat saja | Ya |
| Rekonsiliasi entri belum terverifikasi | Tidak | Ya |
| Unduh file (Excel per periode & CSV analitik) | Tidak | Ya |
| Kelola akun & reset password | Tidak | Ya |

Dua peran saja. Guru/wali **tanpa akun**; menerima laporan siap-saji dari Kepala UKS (di luar sistem).

## 5. Alur bisnis utama

1. Petugas login, cari siswa (nama/NISN).
2. Ada → catat layanan. Tidak ada → quick-add (nama + kelas, flag `belum_terverifikasi`).
3. Isi keluhan / tindakan / obat / status (default **Di UKS**) / keterangan tindak lanjut → simpan.
4. Hari yang sama: pembuat boleh memperbaiki catatan atau mengubah status (edit catatan yang sama).
5. Kepala UKS: rekonsiliasi entri belum terverifikasi; koreksi lintas hari/orang; void + alasan.
6. Kepala UKS: hasilkan laporan per periode (Excel) + CSV analitik.
7. Siswa lulus/pindah → status nonaktif, riwayat tetap tersimpan.

## 6. Kebutuhan fungsional

- **FR-01** Autentikasi: login/logout, session, auto-logout idle 30 menit.
- **FR-02** Manajemen akun oleh Kepala UKS: buat, reset password, nonaktifkan/aktifkan. Setiap pengguna dapat mengganti kata sandinya sendiri. Akun baru dan akun yang direset **wajib mengganti sandi saat masuk berikutnya**.
- **FR-03** Master siswa: tambah, edit (Kepala UKS), impor data awal terkontrol, UNIQUE NISN.
- **FR-04** Pencarian siswa (nama/NISN); default menampilkan status `aktif`.
- **FR-05** Quick-add siswa (nama + kelas; NISN boleh NULL; flag belum terverifikasi).
- **FR-06** Catat layanan: siswa, tanggal layanan (bawaan hari ini, tidak boleh di masa depan), suhu tubuh (angka desimal titik, 34.0–42.0 °C), kategori keluhan (satu pilihan dari master, termasuk "Lain-lain"), status, dan minimal satu tindakan wajib diisi. Tindakan boleh lebih dari satu. Jika tindakan yang ditandai **mewajibkan obat** dipilih, obat wajib dipilih; dosis tetap opsional. Keluhan (teks bebas), gejala terstruktur (opsional, boleh lebih dari satu dari master gejala), dan keterangan tindak lanjut opsional; nilai yang hanya berisi spasi dinormalisasi menjadi kosong. Validasi diterapkan di form dan server. Dijalankan dua langkah: pilih siswa dulu, baru isi catatannya.
- **FR-07** Edit layanan: pembuat (hari layanan sama); Kepala UKS untuk lainnya; termasuk ubah status.
- **FR-08** Void layanan + alasan (Kepala UKS); tanpa hard delete.
- **FR-09** Riwayat layanan siswa (halaman detail, urut kronologis), termasuk gejala, status kasus (terbuka/ditutup beserta hasil akhir), dan timeline peristiwa.
- **FR-10** Rekonsiliasi entri belum terverifikasi (cocokkan ke siswa resmi / jadikan resmi); pencocokan manual-sadar.
- **FR-11** Master obat, tindakan, kategori keluhan & gejala (Kepala UKS) + tambah-cepat oleh semua petugas.
- **FR-12** Laporan per **periode**, dengan satu parameter yang menangani tiga bentuk: `2026` (setahun), `2026-10` (sebulan), `2026-10-15` (sehari). Rentangnya selalu `tanggal_layanan BETWEEN`. Semua status ikut; baris void dikecualikan; entri belum terverifikasi disertakan dengan penanda. Tampilan: ringkasan angka (Kunjungan, Di UKS, Di kamar, Dirujuk) selalu ada; periode tahunan menampilkan **rekap per bulan** (12 baris + jumlah), periode bulanan/harian menampilkan **daftar rinci**. Halaman pratinjau dapat dilihat semua pengguna; **unduhan hanya Kepala UKS**. Bawaan tanpa parameter = tahun berjalan. Selain itu ditampilkan **peringkat kategori keluhan** pada periode itu (satu kunjungan dihitung satu kali).
- **FR-13** Ekspor Excel per periode: **tabel murni** - baris kepala di baris 1, baris isi mulai baris 2, tanpa judul atau sel gabungan di atasnya, sehingga berkasnya bisa langsung dipakai sebagai Pivot Table / Filter. 1 baris per kunjungan, obat dan tindakan dipecah ke kolom bernomor. Kolom: Tanggal, Nama, Kelas, Suhu (°C), Keluhan, Kategori, Obat 1..n, Tindakan 1..n, Status, Keterangan. Jumlah kolom obat/tindakan mengikuti kasus terbanyak pada periode itu, minimal 2, sehingga tidak ada data yang hilang. **Kolom Tanggal dikirim sebagai tanggal asli** (bukan teks) berformat Short Date (`dd/mm/yyyy`, mis. `16/06/2026`), jadi bisa diurutkan, disaring, dan dipakai di Pivot Table. **NISN tidak ditampilkan.** Nilai kosong ditulis `-` (dibaca mata), kecuali kolom `Suhu` yang dibiarkan kosong supaya Excel tetap membacanya sebagai kolom angka. Hanya Kepala UKS.
- **FR-14** Ekspor CSV analitik per periode: **empat berkas data + satu kamus data** dalam satu `.zip`, dihubungkan oleh `id_layanan` (`layanan`, `layanan-obat`, `layanan-tindakan`, `pembatalan`) ditambah `kamus-data.txt`. Satu baris = satu kejadian, tanpa baris terduplikasi dan tanpa sel berisi lebih dari satu nilai, termasuk kolom `suhu` dan `kategori_keluhan`. Kolom `kategori_keluhan` cukup ada di berkas `layanan` karena sifatnya tunggal (satu keluhan utama per kunjungan), jadi tidak perlu berkas penghubung seperti obat/tindakan. Berkas `layanan` memuat `siswa_id` (kunci siswa yang selalu ada, termasuk untuk siswa hasil entri cepat yang belum punya NISN) dan menulis `status` sebagai **kode mesin** (`di_uks`/`di_kamar`/`dirujuk`), bukan label tampilan, supaya aman dijadikan kunci pengelompokan. Kolom berkas `layanan`: `id_layanan;siswa_id;tanggal_layanan;nisn;nama;kelas;suhu;keluhan;kategori_keluhan;status`. Berkas `pembatalan` memuat satu baris per layanan yang dibatalkan (`id_layanan;tanggal_layanan;siswa_id;nama;kelas;alasan_void;void_pada;void_oleh`), supaya jejak pembatalan tidak hilang - berkas lain hanya memuat layanan yang sah. Kolom `kelas` adalah kelas **saat layanan terjadi** (bukan kelas terkini), sehingga rekap per kelas tetap benar setelah siswa naik kelas. Pemisah `;`, desimal koma, BOM UTF-8, akhir baris CRLF. **Tanggal tetap ISO (`2026-06-16`)** supaya aman diolah mesin. Nilai kosong dibiarkan kosong (diolah mesin). Berkas rekap tidak ikut dimasukkan karena bisa dihitung ulang dari berkas rinci. Hanya Kepala UKS.

  Selain format tersebut, tombol **CSV Star Schema** menghasilkan snapshot dimensional terpisah: `FACT_KUNJUNGAN` (satu baris per layanan, termasuk void), `FACT_PEMBERIAN_OBAT` (satu baris per pasangan layanan-obat), `FACT_TINDAKAN` (satu baris per pasangan layanan-tindakan), serta dimensi waktu, siswa, kategori, status, obat, dan tindakan. File dihubungkan memakai key alami dari OLTP; NISN dan teks bebas keluhan tidak disertakan. Formatnya UTF-8 tanpa BOM, koma, titik desimal, dan tanggal ISO. CSV lama tetap tersedia tanpa perubahan. Grain, relasi, ukuran, batas interpretasi, dan contoh penggunaannya didokumentasikan di `docs/ANALITIK.md`. Sejak Fase 2, data mentah gejala (`layanan_gejala`) dan penutupan kasus (`hasil_akhir`, `layanan_peristiwa`) sudah tersedia di basis data, tetapi CSV analitik dan CSV Star Schema **belum** membawa kolom/tabel tersebut; penambahannya masuk fase ekspor berikutnya.
- **FR-15** Label "Data digital tersedia sejak <tanggal>".
- **FR-16** Metadata audit: pembuat, waktu dibuat, pengubah terakhir, waktu diubah.

## 7. Kebutuhan nonfungsional

- **NFR-01** Keamanan: PDO prepared statement, `password_hash`, token CSRF tiap POST, escaping output, otorisasi per peran.
- **NFR-02** Performa: pencarian riwayat < 1 menit; skala puluhan layanan/hari.
- **NFR-03** Deployment lokal (XAMPP/Laragon), arsitektur siap LAN.
- **NFR-04** Backup harian (dump) + salinan ke Google Drive; retensi 30 hari; uji restore minimal sekali.
- **NFR-05** Usability: satu form, field opsional jelas, dropdown type-to-search (ramah pengguna non-teknis).
- **NFR-06** Portabilitas: PHP + MySQL, mudah dipindah ke hosting.
- **NFR-07** Transparansi periode data digital.
- **NFR-08** Sesi: auto-logout idle 30 menit + logout manual.

## 8. Aturan bisnis

- **BR-01** 1 catatan = 1 siswa/kejadian; input satu-per-satu.
- **BR-02** Status = keadaan lokasi (Di UKS / Di kamar / Dirujuk), bukan alur proses; diubah via edit catatan yang sama.
- **BR-03** Tanggal layanan ≠ waktu pencatatan; batas hari otomatis, tanpa tombol tutup hari.
- **BR-04** Tanpa hard delete: catatan → void + alasan; siswa → nonaktifkan.
- **BR-05** NISN adalah kunci bisnis yang tidak diubah dari aplikasi; impor awal lewat jalur terkontrol.
- **BR-06** Quick-add memakai baris siswa berflag, direkonsiliasi manual; dilarang gabung otomatis (kasus nama sama/kembar).
- **BR-07** Entri belum terverifikasi tetap ikut laporan dengan penanda.
- **BR-08** Master obat, tindakan & kategori keluhan dikendalikan; tambah-cepat diizinkan.
- **BR-09** Unduh file hanya Kepala UKS; tanpa log ekspor.
- **BR-10** Status = tindak lanjut saat layanan dicatat. Menutup kasus menyimpan `hasil_akhir` terpisah dan **tidak** mengubah status maupun tanggal layanan; `hasil_akhir` bukan diagnosis.
- **BR-11** Riwayat kasus (`layanan_peristiwa`) bersifat append-only: aplikasi hanya menambah, tidak mengubah atau menghapus. Peristiwa ditulis otomatis tanpa input petugas.
- **BR-12** Gejala bersifat opsional dan boleh lebih dari satu; kategori keluhan tetap tunggal per kunjungan.

## 9. Model data (ringkas)

`pengguna` (role) · `siswa` (nisn UNIQUE nullable, kelas, status, terverifikasi) · `layanan` (tanggal_layanan, keluhan, kategori_keluhan_id, suhu, status, keterangan_tindak_lanjut, hasil_akhir, selesai_pada, ditutup_oleh, dicatat_oleh, diubah_oleh, void, alasan_void, void_oleh, void_pada) · `tindakan` (nama, aktif, wajib_obat) + `layanan_tindakan` · `obat` + `layanan_obat` (dosis) · `kategori_keluhan` (nama, aktif, kelompok, waspada_menular) · `gejala` + `layanan_gejala` · `layanan_peristiwa`. Semua foreign key `ON DELETE RESTRICT`.

`suhu` = suhu tubuh dalam derajat Celsius (`DECIMAL(4,1)`), wajib untuk simpan baru/perbaikan dan divalidasi 34.0–42.0. Kolom tetap nullable untuk mempertahankan data lama yang belum lengkap; constraint NOT NULL hanya boleh dipasang setelah data lama dilengkapi.

`kategori_keluhan_id` = kategori utama tiap kunjungan (`INT UNSIGNED`), wajib untuk simpan baru/perbaikan. Kolom tetap nullable untuk mempertahankan data lama yang belum lengkap. **Tunggal**, bukan relasi banyak-ke-banyak: satu kunjungan punya satu kategori supaya saat direkap tidak terhitung dua kali. Teks asli keluhan tetap disimpan di `layanan.keluhan`; kategori hanya menambah kunci pengelompokan.

`kategori_keluhan.kelompok` mengelompokkan kategori untuk dropdown dan rekap tren (sembilan nilai tetap). `kategori_keluhan.waspada_menular` adalah penanda "layak dipantau bila muncul berkelompok", bukan klaim diagnosis menular. `tindakan.wajib_obat` menggantikan pencocokan nama tindakan `Obat` di kode, sehingga mengganti nama tindakan tidak lagi mematikan aturan kewajiban obat. Ketiganya dijelaskan di `docs/PEDOMAN-KATEGORI-KELUHAN.md`.

`hasil_akhir` (`tuntas`/`membaik`/`dirujuk`/`lainnya`, nullable) adalah hasil penutupan kasus, **bukan diagnosis**. `selesai_pada` dan `ditutup_oleh` hanya terisi saat kasus ditutup. Menutup kasus tidak mengubah `status` maupun `tanggal_layanan`. `layanan_peristiwa` menyimpan jejak append-only; data lama tidak di-backfill dan timeline-nya dibentuk virtual dari `created_at`. `layanan_gejala` menghubungkan satu kunjungan ke nol atau lebih gejala tanpa mengubah kategori tunggal. Detail lengkap: `docs/ERD.md`.

Detail lengkap: lihat `docs/ERD.md`.

## 10. Layar

Login · Dashboard · Daftar & Cari Siswa · Detail Siswa + Riwayat (gejala, timeline kasus, tutup/buka kasus) · Pilih Siswa &rarr; Form Catat Layanan (tambah-cepat siswa/obat/tindakan/kategori/gejala) · Perbaiki Catatan Layanan (+ void) · Verifikasi · Laporan (harian/bulanan/tahunan) · Master Obat/Tindakan/Kategori Keluhan/Gejala · Kelola Akun (Kepala UKS) / Akun Saya (Petugas UKS).

## 11. Risiko & kasus khusus

Kerusakan PC (mitigasi: backup) · adopsi pengguna gaptek (form ringkas) · duplikasi quick-add (rekonsiliasi) · nama kembar (manual-sadar) · edit bersamaan (transaksi DB) · ekspektasi riwayat kosong pra-digital (label periode).

## 12. Kriteria penerimaan

- Riwayat siswa ditemukan < 1 menit.
- 100% layanan baru tercatat di sistem selama periode uji.
- Laporan per periode dihasilkan tanpa rekap manual Excel.
- Tren keluhan bisa direkap dari berkas analitik (kolom `kategori_keluhan` terisi dan jumlah kunjungan tetap sama sebelum/sesudah diberi kategori).
- Nol duplikat NISN.
- Uji restore backup berhasil.

## 13. Asumsi & item terbuka

- **TERKONFIRMASI:** NISN unik dan stabil. Terbukti dari daftar resmi kelas 7 (52 siswa: 27 di 7A, 25 di 7B) — NISN terisi 100% dan seluruhnya unik.
- **TERKONFIRMASI:** NISN disimpan sebagai teks (`VARCHAR`) karena banyak nilai berawalan nol.
- **KEPUTUSAN (sudah final):**
  1. Ekspor Excel memakai HTML→`.xls` (tanpa library/Composer).
  2. Tanggal mulai operasional digital: **2026-10-15**.
  3. Data awal obat & tindakan: 2 contoh per master, sisanya menyusul.
  4. Akun: **Rama** (Kepala UKS), **Helmi** (Kepala UKS / admin), **Petugas UKS**.
  5. Jalur impor daftar resmi: membaca `.xlsx` langsung (`tools/import-siswa.php`), idempoten.
  6. Field **suhu** (`DECIMAL(4,1)`, °C) ditambahkan ke `layanan` mengikuti format laporan manual lama (Nama, Suhu, Gejala, Obat). Awalnya opsional; aturan aplikasi saat ini mewajibkan suhu pada simpan baru/perbaikan.
  7. Laporan memakai kolom format lama + identitas/tindakan, **tanpa NISN**: Tanggal, Nama, Kelas, Suhu, Keluhan, Obat 1..n, Tindakan 1..n, Status, Keterangan.
  8. Nama kolom di database tetap `keluhan` (tidak diganti menjadi `gejala`).
  9. Warna suhu pada tampilan: `< 37,5` normal · `37,5 - 37,9` kuning · `>= 38,0` merah tebal. Nilai demam ditebalkan agar tetap terbaca pada cetakan hitam-putih.
  10. Warna kuning pada tren kunjungan = "lebih ramai dari biasanya"; merah disimpan khusus untuk kondisi klinis (rujukan, demam) supaya artinya tidak kabur.
  11. Pada lembar Excel, obat & tindakan tidak digabung dalam satu sel melainkan **dipecah ke kolom bernomor** (`Obat 1`, `Obat 2`, …). Jumlah kolom mengikuti kasus terbanyak pada periode itu, minimal 2. Dengan begitu satu sel selalu berisi satu nilai, dan data tidak ada yang hilang saat seorang siswa menerima lebih dari satu obat.
  12. CSV analitik dipecah menjadi **tiga berkas** (`layanan`, `layanan-obat`, `layanan-tindakan`) yang dihubungkan `id_layanan`, lalu dikemas dalam satu `.zip`. Format "long" yang menyalin baris induk ditolak karena menggandakan baris dan membuat `COUNT(*)` salah; sel gabungan ditolak karena menyulitkan pengolahan. Prinsipnya: **lembar cetak untuk mata manusia** (boleh `-`), **berkas analitik untuk mesin** (kosong tetap kosong, tanpa duplikasi).
  13. Judul kolom pada laporan dan lembar Excel tetap **"Keluhan"**, tidak diubah menjadi "Gejala". Nama kolom di database juga tetap `keluhan`. Istilah "Gejala" pada lembar manual lama hanya berbeda penyebutan, bukan data yang berbeda.
  14. Laporan memakai **satu parameter `periode`** dengan tiga bentuk (`2026`, `2026-10`, `2026-10-15`) dan satu pemilih jenis periode (Harian / Bulanan / Tahunan). Ketiganya sebenarnya hanya berbeda rentang tanggal, jadi tidak perlu tiga modul terpisah. Bawaan = tahun berjalan. Tampilan tahunan sengaja **tidak** memuat daftar rinci (cukup ringkasan + rekap per bulan) supaya halamannya tetap ringan; daftar rincinya ada di berkas unduhan. Angka ringkasan untuk mode tahunan dihitung langsung di basis data dengan `GROUP BY`, bukan dengan memuat semua baris ke halaman.
  15. Ekspor Excel dibuat sebagai **tabel murni** (baris kepala di baris 1, tanpa judul/sel gabungan di atasnya) supaya bisa langsung dijadikan Pivot Table. Kolom Tanggal dikirim sebagai **tanggal asli** berformat Short Date, bukan teks - sudah diuji dengan Excel: sel terbaca sebagai angka seri (mis. `46297`) dan tampil `02/10/2026`. Nilai ditulis `dd/mm/yyyy` agar dikenali Excel berpengaturan wilayah Indonesia; kalau pun gagal dikenali, tampilannya tetap sama bagi mata. Nilai `suhu` yang ditulis `36,7` ternyata juga langsung dikenali Excel sebagai angka (`36.7`), jadi bisa dirata-ratakan tanpa diubah. Tanggal pada CSV tetap ISO dan tidak diubah.
  16. Ditambahkan master **kategori keluhan** (`kategori_keluhan`) dan kolom `layanan.kategori_keluhan_id` sebagai kunci pengelompokan, supaya tren keluhan bisa dianalisis. Teks asli keluhan tetap disimpan apa adanya; kategori hanya menambah kunci. Kategori bersifat **tunggal per kunjungan** (satu keluhan utama), bukan multi seperti tindakan, agar satu kunjungan tidak terhitung dua kali saat direkap. Alasannya konkret: saat kolom ini masih kosong, 13 keluhan contoh seluruhnya unik (100%) sehingga mustahil direkap; setelah diberi kategori menjadi 5 kelompok yang bisa dibaca (3/3/3/3/1). Daftar awal dibatasi **11 kategori** supaya setiap kategori cukup sering terpakai: Demam; Batuk / pilek; Sakit kepala / pusing; Nyeri perut / mual; Luka / lecet / benturan; Terkilir / nyeri otot; Lemas / pingsan; Sesak napas; Alergi / gatal; Sakit gigi / mulut; Lain-lain. Daftar ini kemudian diperluas dan diberi kelompok pada keputusan 37; dua kategori lama (`Nyeri perut / mual`, `Alergi / gatal`) dipertahankan sebagai baris nonaktif agar riwayat lama tetap terbaca. Kategori dipilih lewat dropdown + tambah-cepat, tidak pernah dihapus, hanya dinonaktifkan. Rekap di layar hanya menampilkan **peringkat dalam satu periode**; untuk melihat silang kategori x bulan dipakai Pivot Table dari berkas Excel, jadi layar dan berkas saling melengkapi, bukan mengulang.
  17. NISN (kunci bisnis) **tidak dapat diubah lewat form apa pun**. Jalur terkontrol untuk mengisi/mengoreksinya hanya rekonsiliasi oleh Kepala UKS dan impor daftar resmi. Form "Perbaiki data siswa" tidak lagi menyentuh `nisn`: `Siswa::perbarui()` tidak menulis kolom itu, dan nilai NISN dari POST **diabaikan sepenuhnya di server** - bukan sekadar tidak ditampilkan - supaya tidak bisa dititipkan lewat permintaan buatan. Di form, NISN ditampilkan sebagai bacaan saja. Dasar keputusan: form lama tidak punya field NISN sama sekali, sehingga setiap penekanan "Simpan perubahan" mengosongkan NISN yang sudah terisi. Satu NISN nyata (ABIZAR ZAHRAN EFENDI / 7A) sempat hilang karena itu dan sudah dipulihkan dari daftar resmi. Konsekuensi yang diterima: salah ketik NISN tidak bisa diperbaiki sendiri dari layar.
  18. Form Catat Layanan memakai **dua langkah**: pilih siswa dulu, baru isi catatannya. Kesalahan termahal pada modul ini adalah menempelkan catatan ke siswa yang salah, jadi siswa ditampilkan besar-besarnya di bagian atas form sebelum pengguna mengetik apa pun, dan siswa tidak dapat diganti dari form perbaikan (hanya dari form baru).
  19. Baris obat dan tindakan diberi nama berindeks (`obat[3]`, `dosis[3]`, `tindakan[3]`), bukan urutan (`obat[]`). Alasannya: menghapus satu baris di tengah tidak boleh menggeser pasangan obat-dosisnya. Satu baris kosong selalu tersedia dari server, jadi form tetap bisa dipakai **tanpa JavaScript**; JavaScript hanya menambah kenyamanan (tambah/hapus baris).
  20. Tambah-cepat master dikerjakan **tanpa memuat ulang halaman** (`fetch` ke `POST /layanan/cepat`, jawaban JSON). Kalau memakai POST biasa, seluruh isian yang sudah diketik akan hilang hanya untuk menambah satu obat. Endpoint ini tetap diperiksa CSRF dan mengembalikan entri yang sudah ada bila namanya sama (tanpa membedakan huruf besar/kecil), supaya tidak lahir kembar seperti "Paracetamol" dan "paracetamol".
  21. Pembatalan (void) ditempatkan di **halaman perbaiki catatan**, bukan di daftar riwayat. Void butuh alasan, jadi ia lebih cocok berdampingan dengan catatan lengkapnya daripada sebagai tombol kecil di dalam tabel, dan hanya muncul untuk Kepala UKS.
  22. Tanggal layanan **tidak boleh di masa depan**. Ini menjaga integritas batas hari: catatan bertanggal besok akan langsung terkunci dari penulisnya karena hari layanannya bukan hari ini.
  23. Berkas CSV analitik memuat **`siswa_id`** dan menulis `status` sebagai **kode mesin** (`di_uks`/`di_kamar`/`dirujuk`), bukan label tampilan. Dasar keputusan: siswa hasil entri cepat belum punya NISN, sehingga tanpa `siswa_id` kunjungan mereka tidak bisa ditautkan ke data siswa mana pun; dan label Indonesia tidak cocok dijadikan kunci pengelompokan karena bisa berubah. Excel tetap memakai label Indonesia karena dibaca manusia. Ini memperkuat prinsip yang sudah dipakai: lembar cetak untuk manusia, berkas analitik untuk mesin.
  24. Arsip `.zip` kini memuat **berkas keempat** `kamus-data.txt` (penjelasan tiap berkas, tiap kolom, daftar kode `status`, dan catatan pengolahan). Berkas analitik yang baik menyertakan keterangannya sendiri, supaya penerima tidak perlu menebak arti kolom.
  25. Penanganan galat dan keamanan berkas diperketat. `config/config.php` mendapat `'debug' => false`; `src/bootstrap.php` mematikan `display_errors` di luar mode pengembang, menyalakan `log_errors`, memasang penangkap galat (exception + shutdown) yang menampilkan halaman rapi dan mencatat rincian hanya ke log, serta memasang header keamanan (`nosniff`, `X-Frame-Options`, `Referrer-Policy`, `frame-ancestors`). Ditambahkan pula `.htaccess` di akar repo dan di `public/` supaya `config/`, `sql/`, `DATA/`, dan `src/` tidak bisa diunduh bila `DocumentRoot` salah diarahkan ke akar repo. Kegagalan masuk kini dicatat ke log dan diberi penundaan 0,4 detik. Dasar keputusan: `display_errors` menyala di XAMPP dan tidak ada `.htaccess` sama sekali, sehingga satu galat basis data bisa membocorkan lokasi berkas dan nama tabel, dan salah arah `DocumentRoot` bisa membuka daftar nama + NISN siswa.
  26. **Kelas dibekukan pada tiap baris layanan.** `layanan.kelas_saat_itu` menyimpan salinan kelas siswa pada saat layanan dicatat, diisi otomatis lewat subkueri saat menyimpan dan **tidak pernah diubah** saat catatan diperbaiki. Dasar keputusan: `siswa.kelas` selalu berisi kelas **terkini**, sedangkan laporan menautkannya lewat `JOIN`, sehingga begitu ada kenaikan kelas, rekap "kunjungan per kelas" untuk tahun lalu akan menampilkan kelas tahun ini - angka historis jadi salah tanpa tanda apa pun. Alternatif "tabel riwayat kelas" ditolak karena jauh lebih besar pengerjaannya untuk manfaat yang sama pada kebutuhan sekarang; alternatif "biarkan saja" ditolak karena menyerahkan angka yang salah ke laporan. Baris lama diisi ulang dari kelas terkini lewat migrasi (tebakan terbaik, dan kebetulan tepat untuk data yang baru dibuat). Nilai baca memakai `COALESCE(l.kelas_saat_itu, s.kelas)` supaya baris tanpa salinan tetap tampil.
  27. **Jejak pembatalan dan menu Verifikasi dibuka.** Ekspor CSV menambah berkas `pembatalan-<periode>.csv` (berkas data keempat), karena berkas lain menyaring `void = 0` sehingga catatan yang dibatalkan hilang tanpa jejak dan mutu pencatatan tidak bisa diukur. Sengaja berkas terpisah, bukan kolom tambahan, supaya berkas utama tetap bersih. Bersamaan dengan itu menu **Verifikasi** diaktifkan: rute `/verifikasi` mengalihkan ke `/siswa?verifikasi=belum`, dan halaman itu memakai judul berbeda serta menyorot menu Verifikasi. Dipilih pengalihan, bukan layar baru, supaya tidak ada dua daftar siswa yang harus dijaga tetap sama - dan supaya rekonsiliasi hanya punya satu tempat.

  28. **Halaman Verifikasi dibuat sadar-pekerjaan, bukan sekadar daftar tersaring.** Halaman `/siswa?verifikasi=belum` dulu memakai seluruh tata letak "Daftar Siswa", sehingga yang terlihat pertama justru hal yang salah: empat kartu ringkasan menghitung **seluruh sekolah** (bukan isi antrean), tombol utama "Tambah siswa" menonjol padahal tugasnya mencocokkan data yang sudah ada, tombol "Bersihkan" membuang scope dan melempar pengguna ke daftar biasa, tidak ada satu pun aksi "Verifikasi" di baris (formulir rekonsiliasi baru ketemu setelah membuka detail dan menggulir ke bawah), kolom NISN selalu `-` karena entri cepat memang tanpa NISN, dan saat antrean kosong pesannya "tidak ada siswa yang cocok dengan pencarian" - padahal antrean tuntas adalah kabar baik. Perbaikan: (a) ringkasan diganti **statistik antrean** (Menunggu verifikasi / Sudah terverifikasi / Total siswa) plus **bilah progres** `x dari y` dengan persentase; (b) dropdown "Verifikasi" yang berulang diganti **pemilih scope beruas** (Menunggu / Sudah / Semua) memakai pola yang sudah ada di halaman Laporan; (c) "Bersihkan" mempertahankan scope, hanya membersihkan pencarian dan kelas; (d) kolom antrean menjadi Nama, Kelas, **Ditambahkan**, Layanan, Terakhir, Tindakan - kolom NISN hanya muncul di scope Sudah/Semua; (e) satu tombol per baris: **Verifikasi** (Kepala UKS, menuju formulir rekonsiliasi lewat jangkar `#rekonsiliasi`), **Lihat** (Petugas UKS), atau **Riwayat** (scope Sudah/Semua); (f) penanda "Belum terverifikasi" tidak diulang di antrean karena seluruh barisnya memang belum terverifikasi; (g) pesan saat antrean kosong menjadi "Semua siswa sudah terverifikasi"; (h) untuk Petugas UKS ditampilkan catatan "Hanya Kepala UKS yang dapat menandai siswa terverifikasi" tanpa tombol aksi. Dasar keputusan: menu Verifikasi sudah aktif (keputusan 27) tetapi halamannya belum bisa dipakai bekerja. Sekaligus: di mode Verifikasi saringan **Status bawaannya "Semua status"**, bukan "Aktif", supaya angka antrean sama persis dengan isi tabelnya (siswa nonaktif yang belum pernah dicocokkan tetap perlu diverifikasi). Semua perubahan dibatasi pada tampilan; perilaku `/siswa` biasa tidak berubah.

  29. **Panel "Sedang Ditangani Hari Ini" diganti "Keluhan Terbanyak".** Panel itu berlaku seolah ada papan keadaan padahal tidak ada. Kolom `status` (Di UKS / Di kamar / Dirujuk) adalah hasil sekali catat saat layanan dibuat - aplikasi tidak punya aksi "selesai" atau "pulang", jadi tidak seorang pun siswa pernah dicentang tuntas; daftarnya justru hilang sendiri begitu tanggal layanan berganti walau statusnya masih "Di UKS". Akibatnya petugas tidak paham apa yang sedang dipantau. Isinya pun sudah tercakup di tempat lain: kartu KPI "Di kamar - hari ini" dan "Dirujuk - hari ini" plus tabel "Layanan Terbaru", sehingga menggantinya tidak membuang informasi apa pun.

     Panel baru berisi periode **bulan berjalan tanpa pemilih**, maksimal **5 baris**, tiap baris: nama kategori keluhan, jumlah kunjungan, persentase, dan bar selebar persentase itu. Angka memakai ulang `Laporan::rekapKategori()` yang sudah ada - sengaja dipanggil, bukan ditulis ulang, supaya angka dashboard dan angka halaman Laporan tidak pernah bisa berbeda: satu sumber, bukan dua kueri yang mirip. Pembagil persentase hanya kunjungan terkategori. "Belum dikategorikan" dipisahkan dari peringkat karena itu masalah mutu pencatatan, bukan jenis keluhan, tetapi jumlahnya tetap ditulis sebagai catatan kaki supaya akuntansi angkanya tertutup; sebutannya dikunci di konstanta `Laporan::TANPA_KATEGORI`, supaya Laporan dan Dashboard tidak pernah memakai istilah berbeda untuk hal yang sama.

     Dua kata sengaja ditolak. **"Keluhan", bukan "Penyakit"**: yang dicatat adalah keluhan atau gejala, master-nya pun bernama `kategori_keluhan`, dan sistem ini tidak memiliki kewenangan diagnosis - memakai kata "penyakit" akan salah dibaca bila laporan KP ini ditinjau tenaga kesehatan. **Bulanan, bukan tahunan**: dashboard adalah permukaan pemantauan, jadi harus menjawab "apa yang sedang banyak"; pemilih periode yang leluasa sudah ada di halaman Laporan, sehingga menaruhnya di dashboard berarti dua tempat untuk pekerjaan yang sama. Tautan kecil "Lihat semua periode" mengarahkan ke `/laporan`. Papan "siapa yang masih di UKS sekarang" tidak dibuat pada fase itu karena baru jujur setelah ada aksi Pulangkan/Selesai. Aksi itu kini sudah tersedia lewat **tutup kasus** pada Fase 2 (keputusan 38), tetapi papan kasus terbuka di Dashboard **tetap ditunda** sebagai keputusan produk; yang disediakan adalah aksi tutup/buka kasus dan timeline di halaman detail siswa.

   30. **Kartu "Kunjungan Hari Ini" memakai pembanding rata-rata 14 hari kalender, dan satu konfigurasi mengikatnya ke jendela grafik.** Perbandingan lama menyesatkan karena dua hal. Pertama, jendelanya **tidak sama** dengan grafik: rata-rata dihitung dari H-14 sampai H-1, sedangkan diagram menggambar H-13 sampai H - jadi angka pembanding memasukkan satu hari yang tidak tampak di grafik dan membuang hari terbaru, padahal hari itulah yang sedang dibicarakan; akibatnya angkanya tidak bisa dicocokkan dengan batang mana pun. Kedua, aplikasi menyimpulkan arah ("di atas/di bawah rata-rata", lengkap dengan persentase) yang mengesankan ritme harian - padahal ini **pondok pesantren**: siswanya tinggal 24 jam, setiap hari kalender sama saja, dan Sabtu-Minggu tidak otomatis nol. Perbaikan: pembanding menjadi rata-rata **hari kalender pada jendela grafik itu sendiri** (H-13 sampai H), dan ditampilkan **absolut** - `rata-rata 14 hari: 1,2/hari` - tanpa persentase maupun panah naik/turun. Hari bernilai nol tetap masuk penyebut: dibagi panjang jendela, bukan jumlah hari yang berisi. Panjang jendela grafik dan pembagi rata-rata diikat ke satu kunci konfigurasi, `rata_hari = 14`, supaya keduanya tidak mungkin berbeda diam-diam. Alternatif "tetap pakai jendela sebelumnya" ditolak karena itulah sumber ketidakcocokannya; pilihan "biarkan ada persentase di samping angkanya" ditolak karena menyiratkan kesimpulan naik-turun yang tidak diyakini untuk data seramai ini.

   31. **Repo privat + tarik manual; data siswa tidak pernah masuk repo.** Aplikasi dipasang di komputer UKS lewat repo GitHub **privat**, dan pembaruannya ditarik **manual** (`tools/perbarui.ps1` menjalankan `git pull --ff-only` lalu memastikan server hidup), bukan otomatis - supaya tidak ada perubahan yang masuk tanpa disadari. Penyesuaian per komputer (kredensial basis data) ditaruh di `config/config.local.php` yang **tidak ikut di-commit**: `config()` membacanya bila ada lalu menggabungkannya ke atas `config/config.php`. Perubahan skema setelah aplikasi terisi ditangani lewat berkas di `sql/migrasi/`; **`sql/schema.sql` tidak boleh dijalankan ulang** pada basis data yang sudah terisi karena akan menghapus data. Yang terpenting: `DATA/BERSIH.xlsx` (nama + NISN siswa - data pribadi anak) sebelumnya **terlacak git**; ia kini di-`git rm --cached` dan `DATA/` masuk `.gitignore`, sehingga data siswa tidak akan pernah ter-push ke remote. Berkas impor dipindah ke komputer UKS secara manual. Panduan lengkap di `docs/deploy.md`.

   32. **Sidebar dapat dilipat menjadi rail 80px, dan cara membukanya tidak boleh ikut hilang.** Halaman kerja di aplikasi ini (tabel siswa, laporan, riwayat) butuh lebar, terutama di laptop 1366px; karena itu sidebar boleh dilipat menjadi rail ikon 80px. Status lipat disimpan di `localStorage` (`uks-sidebar-collapsed`) dan dibaca **sebelum** sidebar dirender, supaya tidak ada kedipan 276px → 80px di setiap pindah halaman. Keputusan penting: **logo dan tombol lipat dipisah**. Logo + nama sekolah menjadi tautan ke Dashboard (kebiasaan yang diharapkan pengguna), sedangkan tombol lipat adalah kontrol tersendiri yang **tetap terlihat saat rail** - sebelumnya tombol itu ikut tersembunyi bersama label, sehingga satu-satunya cara membuka kembali adalah menebak bahwa logo dapat diklik.

       Saat rail, label menu disembunyikan **secara visual** tetapi tetap ada di pohon aksesibilitas (pola `sr-only`), sehingga tautan tidak kehilangan nama bagi pembaca layar. Tooltip rail memakai `data-tooltip` dan **bukan** atribut `title`, supaya tidak muncul dua tooltip sekaligus. Tiga cacat teknis yang diperbaiki bersamaan: (a) warna tooltip dan penanda menu aktif memakai `hsl(var(--...))` padahal token proyek berupa HEX (`--color-...`), sehingga seluruh deklarasi itu tidak sah dan tooltip tampil tanpa latar; (b) ikon `panel-left-close`/`panel-left-open` (dan `menu` pada topbar mobile) belum ada di `Icons::PATHS` sehingga jatuh ke ikon `minus` dan tampil sebagai garis datar; (c) pengguna peramban yang memblokir `localStorage` tidak boleh membuat halaman gagal - aksesnya dibungkus `try/catch`. Batasnya: perilaku ini hanya berlaku pada layar ≥1024px; navigasi mobile tetap memakai tombol menu di topbar. Tidak ada perubahan hak akses, rute, atau skema basis data.

   33. **Master tidak pernah dihapus, hanya dinonaktifkan; pengelolaannya milik Kepala UKS, sedangkan Petugas UKS tetap bisa melihat.** Catatan layanan lama menunjuk ke baris master lewat `kategori_keluhan_id`, `layanan_obat`, dan `layanan_tindakan`. Menghapus baris akan memutus riwayat atau memaksa penghapusan data lama, jadi satu-satunya tindakan yang disediakan adalah **nonaktifkan** dan **aktifkan kembali** (`aktif = 0/1`). Baris nonaktif tidak muncul di pilihan form layanan tetapi tetap tampil di tabel Master dengan penanda status, supaya Kepala UKS bisa menemukannya lagi.

       Modul dibuka lewat `/master` dengan tiga jenis: Obat, Tindakan, dan Kategori Keluhan. Rute mutasinya `/master/tambah`, `/master/ubah`, dan `/master/status`; semuanya memeriksa peran **di server** dan CSRF, lalu memakai pola PRG (`flash()` + `redirect()`). Petugas UKS boleh membuka `/master` dalam mode **hanya baca** - bukan disembunyikan - karena daftar ini adalah rujukan yang sama yang mereka pakai saat mencatat layanan; form dan tombol aksi tidak dirender untuk mereka, dan POST mereka tetap ditolak. Jalur tambah cepat di form Catat Layanan **tidak berubah**: bila nama yang diketik sudah ada tetapi nonaktif, tambah cepat mengaktifkannya kembali, bukan membuat baris kembar.

       Nama master unik tanpa membedakan huruf besar/kecil. Sebelum menyimpan, aplikasi memeriksa nama lebih dulu dan menolak duplikat dengan pesan Indonesia yang menyebutkan bila baris itu sedang nonaktif (agar pengguna tahu harus mengaktifkannya, bukan menambah baris baru). Nama dibatasi 120 karakter; dosis hanya untuk obat, opsional, maksimal 100 karakter. Mengubah nama tidak membuat baris baru, sehingga riwayat lama tetap terhubung. Perubahan dipilih lewat tautan `?jenis=...&ubah=ID#form-master` dan dirender sebagai satu form di atas tabel - tanpa modal atau JavaScript - supaya tetap sederhana dan bisa dipakai tanpa skrip tambahan. Data modul ditangani `src/Master.php`; tidak ada perubahan skema basis data.

   34. **Kata sandi wajib diganti saat masuk pertama; akun tidak pernah dihapus.** Kolom baru `pengguna.harus_ganti_sandi` (`TINYINT(1) NOT NULL DEFAULT 1`) menjadi penanda. Akun baru dan akun yang direset Kepala UKS selalu mendapat nilai `1`, lalu aplikasi mengubahnya menjadi `0` setelah pemiliknya mengganti sandi sendiri. Basis data yang sudah terisi diperbarui lewat `sql/migrasi/001-wajib-ganti-sandi.sql`; migrasi ini **wajib dijalankan sebelum rilis dipakai**, karena seluruh akun lama ikut ditandai wajib ganti - memang disengaja, sebab semuanya masih memakai sandi bawaan.

       Login membaca status akun dari basis data, bukan hanya dari sesi. Selama `harus_ganti_sandi = 1`, pengguna hanya boleh membuka `/akun`, `/akun/sandi`, dan `/logout`; alamat lain dialihkan ke `/akun?wajib=1` dengan pesan. Penjaga yang sama mengeluarkan sesi yang akunnya dinonaktifkan, sehingga penonaktifan oleh Kepala UKS berlaku pada permintaan berikutnya tanpa menunggu pengguna keluar-masuk. Keputusan ini menutup KE-4: sandi bawaan di repo hanya cukup untuk masuk pertama, tidak untuk memakai modul lain.

       Aturan sandi baru: 8-72 karakter, harus diulang dan cocok, tidak sama dengan sandi saat ini, tidak sama dengan nama pengguna, dan tidak boleh memakai sandi bawaan `uks12345`. Pengguna mengganti sandinya sendiri dengan memasukkan sandi lama; Kepala UKS tidak perlu tahu sandi lama saat mereset akun lain. Halaman `/akun` menampilkan form ganti sandi untuk semua peran, sedangkan ringkasan, form tambah akun, reset, dan tabel akun hanya dirender untuk Kepala UKS. Rute mutasi `/akun/tambah`, `/akun/reset`, dan `/akun/status` memeriksa peran **di server** dan CSRF; POST Petugas UKS ditolak. Akun tidak pernah dihapus - hanya `aktif = 0/1` - dan akun sendiri tidak dapat dinonaktifkan supaya Kepala UKS tidak mengunci dirinya keluar. Sandi disimpan dengan `password_hash()`; tidak ada sandi teks asli di basis data.

   35. **Analitik adalah tampilan BI terpisah, bukan Dashboard kedua.** Dashboard tetap menjawab "apa yang terjadi hari ini"; halaman `/dashboard/analitik` menjawab "apa yang berubah, mengapa, dan apa tindak lanjutnya". Urutan bacaannya sengaja dibuat kesimpulan lebih dulu, baru bukti: Kesimpulan utama -> KPI -> arah kunjungan -> pola hari -> Pareto kategori -> kelas -> kunjungan berulang -> status & suhu -> obat & tindakan -> mutu data -> metodologi. Halaman dapat dibuka Kepala UKS maupun Petugas UKS, tanpa perubahan skema dan tanpa pustaka grafik baru (grafik dirender sebagai SVG di server).

       Pengguna memilih pengelompokan periode kalender: bulan, semester, atau tahun, lalu memilih periode spesifik yang tersedia. Semester ganjil mencakup Juli-Desember dan semester genap Januari-Juni; periode yang belum selesai ditandai berjalan. Pembanding memakai periode sejenis sebelumnya. Filter kategori, kelas, dan status memakai form GET biasa dengan tombol **Terapkan** dan **Reset** - bukan dropdown yang langsung berpindah halaman - supaya pengguna bisa mengatur beberapa filter sebelum satu kali muat. Opsi **Tanpa kategori** disediakan karena data lama memang bisa belum berkategori; keadaan kosong dibedakan antara "periode ini memang kosong" dan "tidak ada yang cocok dengan filter", lengkap dengan tombol hapus filter.

       Seluruh angka hanya memakai layanan sah (`void = 0`) dan tanggal layanan (`tanggal_layanan`), bukan `created_at`. Dimensi yang ditampilkan hanya yang ada di skema: kategori, kelas saat layanan, status, suhu, obat, dan tindakan; jenis kelamin, usia, dan jam kunjungan tidak dikarang. Bila rentang pembanding belum tercakup penuh oleh data, arah tren dan persentasenya ditahan. Di bawah 20 kunjungan, kesimpulan arah juga ditahan dan halaman menampilkan "data belum cukup". Tanpa filter, angka kategori mengikuti rekap Laporan; dengan filter, angkanya adalah subset dan bisa berbeda. Data contoh untuk mencoba halaman dihasilkan oleh seeder terpisah yang deterministik, ditandai di `_seed_demo`, dan menolak mencampur dengan layanan non-demo tanpa izin eksplisit.

   36. **Aplikasi disajikan Apache sebagai layanan Windows, bukan `php -S`.** Server bawaan PHP hanya mendengarkan `localhost`, sehingga perangkat lain di jaringan sekolah tidak mungkin membuka aplikasi; ia juga harus dinyalakan ulang lewat `perbarui.ps1` setiap komputer menyala. Sekali menjalankan `tools/pasang-apache.ps1` (sebagai Administrator) mengubah itu selamanya: Apache XAMPP melayani folder `public/` lewat VirtualHost di port 80 (jatuh ke port yang sudah didengarkan Apache bila 80 dipakai program lain), Apache dan MariaDB dipasang sebagai **layanan Windows dengan startup Otomatis** sehingga web menyala sendiri saat komputer dinyalakan, dan rule firewall dibuka untuk port itu sehingga HP/laptop di WiFi yang sama bisa membuka `http://<IP komputer UKS>`. Skrip idempoten (blok konfigurasi ditandai dan ditulis ulang, bukan menumpuk), mencadangkan `httpd.conf`/`httpd-vhosts.conf` sebelum menyunting, **tidak menyentuh basis data sama sekali**, dan punya mode `-Periksa` untuk melihat rencana tanpa mengubah apa pun. Keamanan jaringan tetap dijaga: `DocumentRoot` tetap hanya `public/` (kredensial dan berkas NISN tidak bisa diunduh), phpMyAdmin serta halaman XAMPP lain tetap `Require local` - satu-satunya yang terbuka dari jaringan adalah SI UKS. `perbarui.ps1` ikut disesuaikan: kini mendeteksi server lewat penanda "SI UKS" pada respons (supaya halaman XAMPP lain tidak salah dianggap aplikasi), menyalakan layanan Windows bila berhenti, dan hanya jatuh ke `php -S` lama bila komputer belum pernah dikonversi. Panduan lengkap di `docs/deploy.md` bagian F.

   37. **Master keluhan diberi kelompok dan penanda, tanpa menambah beban input petugas.** Fase 1 menyiapkan data mentah yang lebih bersih untuk analis/BI dengan tiga kolom baru yang semuanya punya nilai bawaan: `kategori_keluhan.kelompok` (sembilan kelompok tetap), `kategori_keluhan.waspada_menular` (0/1), dan `tindakan.wajib_obat` (0/1). Basis data yang sudah terisi diperbarui lewat `sql/migrasi/002-master-keluhan.sql`; migrasi tidak mengubah satu baris `layanan` pun, sehingga angka Dashboard/Laporan/Analitik harus identik sebelum dan sesudahnya. `sql/schema.sql` dan `sql/seed.sql` hanya berubah untuk instalasi baru.

       Keputusan penting: **kewajiban obat tidak lagi ditebak dari nama tindakan.** Kode PHP, template, JavaScript, dan seeder kini membaca `tindakan.wajib_obat`. Satu-satunya pencocokan nama `Obat` yang disengaja ada di dalam migrasi, untuk mengisi penanda pada baris yang sudah ada. Kategori lama yang dipecah (`Nyeri perut / mual`, `Alergi / gatal`) **tidak dihapus**; keduanya dinonaktifkan agar riwayat layanan tetap utuh. Kategori baru: `Sakit tenggorokan`, `Nyeri perut / maag`, `Mual / muntah`, `Diare`, `Ruam / gatal kulit`, `Alergi`, `Sakit mata / telinga`.

       Regresi yang dicegah: catatan lama yang memakai kategori nonaktif harus tetap bisa diedit tanpa dipaksa mengganti kategori. Karena itu `Layanan::masterKategoriForm()` menyertakan kategori nonaktif hanya bila kategori itu sudah melekat pada catatan yang sedang dibuka, dan `Layanan::validasi()` menerima kategori nonaktif hanya bila id-nya sama dengan kategori melekat tersebut. Dropdown form memakai `<optgroup>` per kelompok; tambah cepat kategori otomatis masuk kelompok `Lain` dengan `waspada_menular = 0`, lalu dapat dirapikan Kepala UKS di halaman Master. `waspada_menular` adalah penanda pemantauan, **bukan** diagnosis dan **bukan** peringatan wabah otomatis. Pedoman lengkap di `docs/PEDOMAN-KATEGORI-KELUHAN.md`.

   38. **Siklus kasus dan gejala terstruktur (Fase 2) melengkapi data mentah tanpa menambah beban input petugas.** Migrasi `sql/migrasi/003-siklus-kasus-gejala.sql` menambah kolom `layanan.hasil_akhir` (`ENUM('tuntas','membaik','dirujuk','lainnya')`, nullable), `layanan.selesai_pada`, dan `layanan.ditutup_oleh`; tabel `layanan_peristiwa` (append-only); master `gejala`; serta relasi `layanan_gejala`. Tidak ada backfill data lama: semua kolom baru nullable/berdefault, dan migrasi tidak mengubah satu baris `layanan` pun sehingga angka Dashboard/Laporan/Analitik harus identik sebelum dan sesudahnya. `sql/schema.sql` dan `sql/seed.sql` hanya berubah untuk instalasi baru.

       Keputusan penting: **`hasil_akhir` adalah hasil penutupan kasus, bukan diagnosis.** Artinya: `tuntas` = tertangani dan kembali beraktivitas, `membaik` = keluhan berkurang dan masih dipantau, `dirujuk` = diteruskan ke fasilitas/pihak lain, `lainnya` = penutupan lain. Menutup kasus **tidak** mengubah `status` maupun `tanggal_layanan`, sehingga arti enum status tetap "tindak lanjut saat layanan dicatat". Tutup kasus boleh dilakukan semua pengguna login; hasil awal diusulkan dari status (`dirujuk` → `dirujuk`, `di_kamar` → `membaik`, `di_uks` → `tuntas`) dan boleh diubah. Buka kembali hanya Kepala UKS. Catatan yang sudah dibatalkan (void) tidak dapat ditutup atau dibuka kembali.

       `layanan_peristiwa` ditulis **otomatis** oleh aplikasi untuk `dibuat`, `status_diubah`, `selesai`, `dibuka_kembali`, dan `dibatalkan`; tidak ada input manual dan tidak ada fitur ubah/hapus. Data lama tidak di-backfill, timeline-nya dibentuk virtual dari `layanan.created_at`. Gejala memakai master baru `gejala` dan relasi `layanan_gejala`: **opsional**, boleh lebih dari satu, sedangkan kategori tetap tunggal. Gejala nonaktif hanya boleh dipertahankan bila sudah melekat pada catatan yang sedang diperbaiki - pola regresi yang sama dengan kategori. Papan "kasus terbuka" dan penambahan kolom Fase 2 ke ekspor **belum** dikerjakan; Fase 2 hanya menyiapkan data mentah, dan Dashboard tetap memakai panel "Keluhan Terbanyak".

- **OPEN / TO-CONFIRM:**
  1. Daftar lengkap obat & tindakan yang sering dipakai (baru terisi 2 contoh).
  2. Berkas daftar resmi kelas 8 & 9.
  3. Sandi bawaan `uks12345` masih menjadi kredensial masuk pertama di `sql/seed.sql`, tetapi sekarang **wajib diganti saat masuk pertama** (keputusan 34). Saat serah terima, pastikan ketiga akun sudah melewati langkah itu. Lihat `docs/AUDIT.md` butir KE-4.
  4. Pembatas percobaan masuk yang sebenarnya (tabel + kunci sementara) hanya perlu bila aplikasi kelak diakses dari luar jaringan sekolah. Lihat KE-3.
  5. Pemecahan `public/index.php` menjadi pengendali per modul, dan penambahan rangkaian uji di `tests/`. Lihat ST-1 dan ST-3.

Diselesaikan setelah audit: riwayat kelas (DA-6, keputusan 26), jejak pembatalan (DA-4, keputusan 27), menu Verifikasi (UX-3, keputusan 27), halaman Verifikasi jadi halaman kerja (UX-6, keputusan 28), panel dashboard diganti Keluhan Terbanyak (UX-7, keputusan 29), rail sidebar (keputusan 32), modul Master (keputusan 33), modul Akun + wajib ganti sandi (keputusan 34), halaman Analitik (keputusan 35), master keluhan berkelompok + penanda wajib obat (keputusan 37), dan siklus kasus + gejala terstruktur (keputusan 38).
- **STAKEHOLDER CONFIRMATION:**
  1. ~~Kebutuhan rekap bulanan untuk kepala sekolah.~~ Sudah tercakup: laporan punya pemilih periode Harian / Bulanan / Tahunan.
  2. Kebijakan privasi sekolah atas data kesehatan siswa.

## 14. Tahapan rilis (6 hari)

| Hari | Fokus |
|---|---|
| H-6 | Kerangka proyek, skema DB, auth, layout (Tailwind lokal/vendored), design brief + layar Lovable |
| H-5 | Siswa (list/cari/tambah/detail), master obat/tindakan/kategori keluhan, quick-add |
| H-4 | Form catat layanan (multi-tindakan/obat), simpan, edit-sendiri, ubah status |
| H-3 | Riwayat siswa, koreksi lintas hari, void, rekonsiliasi |
| H-2 | Laporan per periode, ekspor Excel, CSV analitik |
| H-1 | Uji acceptance, perbaikan bug, backup ke Google Drive, dokumentasi KP |
