# Daftar Gambar untuk Laporan KP

Berkas di bawah ini siap disisipkan ke laporan
`laporan kp kelompok 55 - revisi_EDITORIAL.docx`. Seluruh gambar memakai
latar putih, garis hitam, dan isian abu-abu sangat muda; judul gambar tidak
ditanam di dalam berkas, melainkan ditulis sebagai caption di Word. Lembar
kontak seluruh gambar tersedia di `pratinjau.html`.

## Konvensi

- Ukuran cetak mengacu pada halaman A4 dengan margin kiri 4 cm, atas 4 cm,
  kanan 3 cm, dan bawah 3 cm.
- Area teks portrait: **14,0 x 22,7 cm**. Area teks landscape:
  **22,7 x 14,0 cm**.
- Untuk diagram, sisipkan berkas **SVG** (`svg/`) agar tetap tajam saat
  diperbesar. Berkas **PNG 300 DPI** (`png/`) disediakan sebagai cadangan.
- Untuk wireframe dan tangkapan layar, sisipkan **PNG**.
- Caption ditulis di bawah gambar, rata tengah, dengan format
  `Gambar X.Y Judul Gambar` dan sumber `Sumber: Hasil Pengembangan (2026)`.
- Jangan mengubah ukuran gambar secara manual setelah disisipkan; gunakan
  ukuran pada kolom “Ukuran sisip” agar proporsi tetap.

---

## BAB III — Tinjauan Umum

| No | Caption | Berkas sumber | PNG / SVG | Ukuran sisip (cm) | Orientasi | Letak |
| --- | --- | --- | --- | --- | --- | --- |
| 3.1 | Tahapan Pelaksanaan Kerja Praktek | `sumber/01-flowchart-tahapan.puml` | `png/01-flowchart-tahapan.png`<br>`svg/01-flowchart-tahapan.svg` | 8,2 x 22,7 | Portrait | BAB III A.1 (sudah ada) |
| 3.2 | Diagram Konteks SI UKS | `sumber/02-dfd-konteks.puml` | `png/02-dfd-konteks.png`<br>`svg/02-dfd-konteks.svg` | 14,1 x 14,0 | Landscape | BAB III D.5 |
| 3.3 | DFD Level 1 — Proses Pencatatan Layanan (P1–P4) | `sumber/02-dfd-level-1a.puml` | `png/02-dfd-level-1a.png`<br>`svg/02-dfd-level-1a.svg` | 22,7 x 12,2 | Landscape | BAB III D.5 |
| 3.4 | DFD Level 1 — Proses Presensi dan Laporan Harian (P5–P6) | `sumber/02-dfd-level-1b.puml` | `png/02-dfd-level-1b.png`<br>`svg/02-dfd-level-1b.svg` | 22,7 x 11,0 | Landscape | BAB III D.5 |
| 3.5 | DFD Level 1 — Proses Master Data dan Pelaporan (P7–P8) | `sumber/02-dfd-level-1c.puml` | `png/02-dfd-level-1c.png`<br>`svg/02-dfd-level-1c.svg` | 22,7 x 13,2 | Landscape | BAB III D.5 |
| 3.6 | Entity Relationship Diagram Basis Data SI UKS | `sumber/03-erd.puml` | `png/03-erd.png`<br>`svg/03-erd.svg` | 22,7 x 11,9 | Landscape | BAB III D.5–D.6 |
| 3.7 | State Diagram Akun dan Sesi | `sumber/04-state-akun-sesi.puml` | `png/04-state-akun-sesi.png`<br>`svg/04-state-akun-sesi.svg` | 22,7 x 6,8 | Landscape | BAB III D.6 |
| 3.8 | State Diagram Layanan | `sumber/04-state-layanan.puml` | `png/04-state-layanan.png`<br>`svg/04-state-layanan.svg` | 14,7 x 14,0 | Landscape | BAB III D.5 |
| 3.9 | Arsitektur Logis SI UKS | `sumber/09-arsitektur-logis.puml` | `png/09-arsitektur-logis.png`<br>`svg/09-arsitektur-logis.svg` | 22,7 x 13,9 | Landscape | BAB III D.4 |

---

## BAB IV — Pembahasan

### B.1 Pemodelan Perangkat Lunak — Use Case

| No | Caption | Berkas sumber | PNG / SVG | Ukuran sisip (cm) | Orientasi | Letak |
| --- | --- | --- | --- | --- | --- | --- |
| 4.1 | Use Case Diagram SI UKS | `sumber/05-use-case.puml` | `png/05-use-case.png`<br>`svg/05-use-case.svg` | 18,2 x 14,0 | Landscape | BAB IV B.1 |

Tabel skenario use case ditulis sebagai tabel biasa (bukan gambar). Isinya
tersedia di `skenario-use-case.md` dan mencakup UC01, UC06, UC08, UC09, UC10,
UC13/UC14/UC15, UC16, UC20, UC21, dan UC22.

### B.2 Activity Diagram

| No | Caption | Berkas sumber | PNG / SVG | Ukuran sisip (cm) | Orientasi | Letak |
| --- | --- | --- | --- | --- | --- | --- |
| 4.2 | Activity Diagram Masuk | `sumber/06-activity-login.puml` | `png/06-activity-login.png`<br>`svg/06-activity-login.svg` | 17,2 x 14,0 | Landscape | BAB IV B.2 |
| 4.3 | Activity Diagram Catat Layanan — Bagian 1 | `sumber/06-activity-catat-layanan-1.puml` | `png/06-activity-catat-layanan-1.png`<br>`svg/06-activity-catat-layanan-1.svg` | 14,0 x 22,7 | Portrait | BAB IV B.2 |
| 4.4 | Activity Diagram Catat Layanan — Bagian 2 | `sumber/06-activity-catat-layanan-2.puml` | `png/06-activity-catat-layanan-2.png`<br>`svg/06-activity-catat-layanan-2.svg` | 14,0 x 16,8 | Portrait | BAB IV B.2 |
| 4.5 | Activity Diagram Presensi Kerja | `sumber/06-activity-presensi.puml` | `png/06-activity-presensi.png`<br>`svg/06-activity-presensi.svg` | 9,1 x 22,7 | Portrait | BAB IV B.2 |
| 4.6 | Activity Diagram Laporan Harian | `sumber/06-activity-laporan-harian.puml` | `png/06-activity-laporan-harian.png`<br>`svg/06-activity-laporan-harian.svg` | 12,1 x 22,7 | Portrait | BAB IV B.2 |

### B.3 Sequence Diagram

| No | Caption | Berkas sumber | PNG / SVG | Ukuran sisip (cm) | Orientasi | Letak |
| --- | --- | --- | --- | --- | --- | --- |
| 4.7 | Sequence Diagram Masuk | `sumber/07-sequence-login.puml` | `png/07-sequence-login.png`<br>`svg/07-sequence-login.svg` | 12,9 x 19,1 | Portrait | BAB IV B.3 |
| 4.8 | Sequence Diagram Catat Layanan | `sumber/07-sequence-catat-layanan.puml` | `png/07-sequence-catat-layanan.png`<br>`svg/07-sequence-catat-layanan.svg` | 14,0 x 16,5 | Portrait | BAB IV B.3 |
| 4.9 | Sequence Diagram Presensi Kerja | `sumber/07-sequence-presensi.puml` | `png/07-sequence-presensi.png`<br>`svg/07-sequence-presensi.svg` | 15,0 x 14,0 | Landscape | BAB IV B.3 |
| 4.10 | Sequence Diagram Laporan Harian | `sumber/07-sequence-laporan-harian.puml` | `png/07-sequence-laporan-harian.png`<br>`svg/07-sequence-laporan-harian.svg` | 14,0 x 16,7 | Portrait | BAB IV B.3 |

### B.4 Class Diagram

| No | Caption | Berkas sumber | PNG / SVG | Ukuran sisip (cm) | Orientasi | Letak |
| --- | --- | --- | --- | --- | --- | --- |
| 4.11 | Class Diagram Logika — Bagian 1 | `sumber/08-class-logika-1.puml` | `png/08-class-logika-1.png`<br>`svg/08-class-logika-1.svg` | 11,0 x 16,5 | Portrait | BAB IV B.4 |
| 4.12 | Class Diagram Logika — Bagian 2 | `sumber/08-class-logika-2.puml` | `png/08-class-logika-2.png`<br>`svg/08-class-logika-2.svg` | 14,0 x 14,7 | Portrait | BAB IV B.4 |
| 4.13 | Class Diagram Entitas | `sumber/08-class-entitas.puml` | `png/08-class-entitas.png`<br>`svg/08-class-entitas.svg` | 14,0 x 17,4 | Portrait | BAB IV B.4 |

### B.5 Perancangan Antarmuka (Wireframe)

Wireframe memakai kanvas 1280 x 800 px dan dirender 2x menjadi 2560 x 1600 px.
Sisipkan pada ukuran 22,4 x 14,0 cm (landscape) agar label tetap terbaca.
Berkas HTML sumber berada di `wireframe/`, hasil render di `wireframe/png/`.

| No | Caption | Berkas | Ukuran sisip (cm) | Orientasi | Letak |
| --- | --- | --- | --- | --- | --- |
| 4.14 | Rancangan Antarmuka Halaman Masuk | `wireframe/png/01-login.png` | 22,4 x 14,0 | Landscape | BAB IV B.5 |
| 4.15 | Rancangan Antarmuka Dashboard Petugas UKS | `wireframe/png/02-dashboard-petugas.png` | 22,4 x 14,0 | Landscape | BAB IV B.5 |
| 4.16 | Rancangan Antarmuka Daftar Siswa | `wireframe/png/03-daftar-siswa.png` | 22,4 x 14,0 | Landscape | BAB IV B.5 |
| 4.17 | Rancangan Antarmuka Formulir Catat Layanan | `wireframe/png/04-form-layanan.png` | 22,4 x 14,0 | Landscape | BAB IV B.5 |
| 4.18 | Rancangan Antarmuka Detail dan Riwayat Siswa | `wireframe/png/05-detail-siswa.png` | 22,4 x 14,0 | Landscape | BAB IV B.5 |
| 4.19 | Rancangan Antarmuka Laporan dan Analitik | `wireframe/png/06-laporan-analitik.png` | 22,4 x 14,0 | Landscape | BAB IV B.5 |

### B.6 Tampilan Layar (Screenshot Aplikasi)

Tangkapan layar memakai lebar 1440 CSS px dengan skala 2x (2880 px). Seluruh
data berasal dari basis data uji `uks_uji_kp` dengan data demo, bukan data
produksi. Sisipkan pada lebar 14,0 cm; tinggi mengikuti proporsi gambar.

| No | Caption | Berkas | Ukuran sisip (cm) | Orientasi | Letak |
| --- | --- | --- | --- | --- | --- |
| 4.20 | Tampilan Layar Halaman Masuk | `screenshot/layar-01-login.png` | 14,0 x 8,8 | Portrait | BAB IV B.6 |
| 4.21 | Tampilan Layar Dashboard Petugas UKS | `screenshot/layar-02-dashboard-petugas.png` | 14,0 x 21,5 | Portrait | BAB IV B.6 |
| 4.22 | Tampilan Layar Daftar Siswa | `screenshot/layar-03-daftar-siswa.png` | 14,0 x 17,2 | Portrait | BAB IV B.6 |
| 4.23 | Tampilan Layar Formulir Catat Layanan | `screenshot/layar-04-form-layanan.png` | 14,0 x 19,6 | Portrait | BAB IV B.6 |
| 4.24 | Tampilan Layar Detail dan Riwayat Siswa | `screenshot/layar-05-detail-siswa.png` | 14,0 x 17,2 | Portrait | BAB IV B.6 |
| 4.25 | Tampilan Layar Presensi Kerja | `screenshot/layar-06-presensi.png` | 14,0 x 9,1 | Portrait | BAB IV B.6 |
| 4.26 | Tampilan Layar Laporan Harian | `screenshot/layar-07-laporan-harian.png` | 14,0 x 19,6 | Portrait | BAB IV B.6 |
| 4.27 | Tampilan Layar Analitik | `screenshot/layar-08-analitik.png` | 14,0 x 16,1 | Portrait | BAB IV B.6 |
| 4.28 | Tampilan Layar Verifikasi Siswa | `screenshot/layar-09-verifikasi.png` | 14,0 x 12,6 | Portrait | BAB IV B.6 |
| 4.29 | Tampilan Layar Master Data | `screenshot/layar-10-master.png` | 14,0 x 9,2 | Portrait | BAB IV B.6 |

---

## Catatan Penomoran

- Nomor 3.1 sudah dipakai laporan untuk flowchart tahapan KP; gambar lain di
  BAB III melanjutkan dari 3.2.
- Bila laporan memindahkan DFD/ERD ke BAB IV, cukup ubah awalan nomor menjadi
  `4.x` dan geser nomor UML setelahnya; isi dan caption tidak berubah.
- Jangan menaruh dua gambar landscape berurutan tanpa teks pengantar. Setiap
  gambar sebaiknya dirujuk minimal satu kali di paragraf sebelumnya
  (mis. “Alur data antar-entitas ditunjukkan pada Gambar 3.6”).
- Sumber data tangkapan layar: basis data uji `uks_uji_kp`; nama siswa pada
  gambar demo sudah dianonimkan.
