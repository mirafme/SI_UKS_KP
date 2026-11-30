# Diagram SI UKS - Kode Sumber & Tutor Render

Folder ini berisi kode diagram untuk **Sistem Informasi UKS Kafila IIS**.
Semua nama tabel, kolom, rute, class, dan status diambil dari kode yang benar-benar
dipakai di repo ini (`sql/schema.sql`, `src/*.php`, `public/index.php`, `PRD.md`).

## Mulai cepat (5 menit)

1. Buka `diagram/DIAGRAM.md` di VS Code, tekan `Ctrl+Shift+V`; semua diagram langsung tampil.
2. Atau buka <https://mermaid.live>, tempel isi salah satu berkas `.mmd`, lalu **Actions -> Download PNG/SVG**.
3. Untuk semua diagram sekaligus: jalankan `.\diagram\render.ps1 -Format png`.
4. Masukkan hasil gambar ke laporan Word, dan lampirkan kode `.mmd` di lampiran.
5. Butuh ERD rapi untuk dbdiagram.io? Tempel `diagram/02-erd.dbml` di sana
   (langkahnya di bagian 6).

## 1. Isi folder

| No | Berkas | Jenis diagram | Sumber kebenaran |
|---|---|---|---|
| 1 | `01-dfd-konteks.mmd` | DFD Konteks (Level 0) | `PRD.md` bagian 4-5 |
| 1 | `01-dfd-level-1.mmd` | DFD Level 1 (8 proses, 12 data store utama) | `public/index.php`, `sql/schema.sql` |
| 2 | `02-erd.mmd` | ERD (15 tabel produk) | `sql/schema.sql`, migrasi `004` |
| 2 | `02-erd.dbml` | ERD versi DBML untuk dbdiagram.io | `sql/schema.sql` |
| 3 | `03-state-layanan.mmd` | State diagram siklus catatan layanan | `src/Layanan.php`, PRD BR-02/BR-04 |
| 3 | `03-state-akun-sesi.mmd` | State diagram akun & sesi | `src/Auth.php`, `src/Akun.php`, `public/index.php` |
| 4 | `04-use-case.mmd` | Use case diagram | `PRD.md` bagian 4-6 |
| 5 | `05-activity-catat-layanan-1.mmd` | Activity diagram catat layanan 1/2: pilih siswa & isi form | `public/index.php` rute `/layanan/baru`, `/layanan/cepat` |
| 5 | `05-activity-catat-layanan-2.mmd` | Activity diagram catat layanan 2/2: validasi & simpan | `public/index.php` baris 912-936, `src/Layanan.php` |
| 6 | `06-sequence-catat-layanan.mmd` | Sequence diagram catat layanan | `public/index.php`, `src/Layanan.php` |
| 7 | `07-class.mmd` | Class diagram | `src/*.php` |
| - | `DIAGRAM.md` | Semua diagram dalam satu Markdown | - |
| - | `render.ps1` | Render massal ke PNG/SVG/PDF | - |

Semua berkas `.mmd` sudah diuji parse dengan `@mermaid-js/mermaid-cli`.
`02-erd.dbml` memuat 15 tabel, 6 enum, dan 22 relasi (termasuk empat tabel revisi dosen). Parsing `@dbml/core` belum dijalankan ulang setelah revisi ini.
Hasil render tidak disimpan di repo; jalankan sendiri saat dibutuhkan.

## 2. Cara tercepat: Mermaid Live Editor

1. Buka <https://mermaid.live>.
2. Hapus contoh di panel kiri.
3. Buka salah satu berkas `.mmd` (mis. `01-dfd-level-1.mmd`), salin seluruh isinya,
   lalu tempel ke panel kiri.
4. Pratinjau muncul di panel kanan. Bila ada error, pesannya menyebut baris yang salah.
5. Klik **Actions** -> **Download PNG** atau **Download SVG**.
   - Untuk laporan cetak, pilih PNG dengan skala 2-3, atau SVG agar tidak pecah.
   - Untuk latar putih, pilih background putih (bukan transparan).

Cara ini tidak perlu memasang apa pun dan paling aman bila Node.js belum tersedia.

## 3. Preview di VS Code

Pasang salah satu ekstensi:

- **Markdown Preview Mermaid Support** (`bierner.markdown-mermaid`) - untuk `DIAGRAM.md`.
- **Mermaid Preview** (`vstirbu.vscode-mermaid-preview`) - untuk berkas `.mmd`.

Langkah:

1. Buka folder proyek di VS Code.
2. Buka `diagram/DIAGRAM.md`.
3. Tekan `Ctrl+Shift+V` (Markdown Preview).
4. Semua blok ` ```mermaid ` dirender. Untuk berkas `.mmd`, klik kanan -> **Preview**.

Bila pratinjau kosong, pastikan ekstensi aktif dan VS Code sudah di-reload.

## 4. Render dari terminal (PNG/SVG/PDF)

Prasyarat: **Node.js 18+** dan koneksi internet pada pemakaian pertama
(karena `mermaid-cli` mengunduh Chromium untuk render).

### 4.1 Satu berkas

```powershell
npx -y @mermaid-js/mermaid-cli `
  -i "diagram\01-dfd-level-1.mmd" `
  -o "diagram\gambar\01-dfd-level-1.png" `
  --size 1920 -b white -s 2 -t neutral
```

Keterangan opsi:

| Opsi | Arti |
|---|---|
| `-i` | berkas input `.mmd` |
| `-o` | berkas output; ekstensi menentukan format |
| `--size` | ukuran maksimum gambar (piksel); untuk SVG menjadi `max-width` |
| `-b` | warna latar; pakai `white` untuk laporan, `transparent` untuk slide |
| `-s` | skala PNG (2 = dua kali lipat, tajam saat dicetak) |
| `-t` | tema Mermaid: `default`, `neutral`, `forest`, `dark` |
| `--pdf-paper-format` | ukuran kertas PDF, mis. `A4` |

Ganti ekstensi output untuk format lain:

```powershell
# SVG (vektor, tajam di Word/PDF)
npx -y @mermaid-js/mermaid-cli -i "diagram\04-use-case.mmd" -o "diagram\gambar\04-use-case.svg" --size 1920 -b white -t neutral

# PDF A4 (langsung jadi lampiran)
npx -y @mermaid-js/mermaid-cli -i "diagram\06-sequence-catat-layanan.mmd" -o "diagram\gambar\06-sequence.pdf" --pdf-paper-format A4 -t neutral
```

### 4.2 Semua berkas sekaligus

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File ".\diagram\render.ps1" -Format png
```

Contoh lain:

```powershell
# SVG untuk semua diagram
powershell -NoProfile -ExecutionPolicy Bypass -File ".\diagram\render.ps1" -Format svg

# Hanya diagram yang namanya mengandung "layanan"
powershell -NoProfile -ExecutionPolicy Bypass -File ".\diagram\render.ps1" -Only layanan

# Ukuran dan tema lain
powershell -NoProfile -ExecutionPolicy Bypass -File ".\diagram\render.ps1" -Format png -Width 2400 -Scale 3 -Theme forest
```

Hasil masuk ke `diagram/gambar/`. Folder itu tidak perlu di-commit bila gambar
hanya dipakai sementara; simpan hasil final di tempat laporan Anda.

### 4.3 Bila unduhan Chromium gagal

Di komputer tanpa internet, gunakan Mermaid Live Editor atau ekstensi VS Code.
Alternatif lain: arahkan Puppeteer ke Chrome/Edge yang sudah terpasang.

```powershell
$env:PUPPETEER_EXECUTABLE_PATH = "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
npx -y @mermaid-js/mermaid-cli -i "diagram\02-erd.mmd" -o "diagram\gambar\02-erd.png" --size 1920 -b white -s 2
```

## 5. Render otomatis di platform lain

- **GitHub/GitLab**: blok ` ```mermaid ` di `DIAGRAM.md` langsung dirender di halaman repo.
- **Notion**: buat blok kode, pilih bahasa `Mermaid`.
- **Typora/Obsidian**: mendukung blok `mermaid` (di Obsidian perlu aktif di setelan).
- **Draw.io/diagrams.net**: bisa memakai Mermaid lewat menu **Arrange -> Insert -> Advanced -> Mermaid**.

## 6. dbdiagram.io (khusus ERD)

dbdiagram.io **tidak membaca Mermaid**; tool itu memakai **DBML**. Karena itu hanya
ERD yang punya versi DBML, yaitu `diagram/02-erd.dbml`. Diagram lain tetap Mermaid.

1. Buka <https://dbdiagram.io> -> **New Diagram**.
2. Hapus isi contoh di panel kiri.
3. Buka `diagram/02-erd.dbml`, salin seluruh isinya, lalu tempel ke panel kiri.
4. Diagram muncul di panel kanan. Atur posisi tabel dengan drag; klik tabel atau
   kolom untuk membaca note.
5. **Export** -> PNG/PDF/SVG untuk lampiran. Ketersediaan format tertentu
   tergantung paket yang sedang dipakai.
6. Simpan tautan diagram bila ingin dicantumkan di laporan digital.

Isi `02-erd.dbml`:

- 15 tabel produk, tanpa `_seed_demo` (termasuk `presensi_kerja`, `laporan_harian`, dan dua tabel peristiwa dari migrasi `004`);
- 6 `Enum`: `role_pengguna`, `status_siswa`, `status_layanan`, `hasil_akhir`, `status_hari`, `status_laporan_harian`;
- 22 relasi dengan `delete: restrict` dan `update: cascade`;
- 4 `TableGroup`: Pengguna & Siswa, Master, Transaksi, dan Presensi & Laporan Harian;
- note bahasa Indonesia pada kolom rawan (`kelas_saat_itu`, `suhu`, `void`,
  `kategori_keluhan_id`, dan lain-lain).

Batasan yang perlu diketahui:

- Hanya ERD. DFD, state, use case, activity, sequence, dan class tidak bisa
  diimpor ke dbdiagram.io.
- Label relasi tidak tampil seperti di Mermaid (`"dicatat_oleh"`). Nama kolom
  dan note yang menjelaskan maksudnya.
- Tiga relasi `pengguna -> layanan` (`dicatat_oleh`, `diubah_oleh`, `void_oleh`)
  tampil sebagai tiga garis. Beri posisi atau warna berbeda saat menata.
- `nisn` tetap `unique`; MySQL mengizinkan banyak `NULL`, jadi entri cepat aman.
- Index non-unik (`idx_*`) tidak digambar. Definisinya tetap ada di
  `sql/schema.sql`.

Alternatif tanpa file DBML: **Import -> From SQL**, lalu tempel isi
`sql/schema.sql`. Hasilnya juga 15 tabel, 6 enum, dan 22 relasi, tetapi note bahasa
Indonesia tidak ikut karena komentar SQL tidak diimpor.

## 7. Memasukkan ke laporan Word

1. Render ke **SVG** (paling tajam) atau **PNG skala 2-3**.
2. Di Word: **Insert -> Pictures -> This Device**, pilih berkas.
3. Sesuaikan ukuran gambar dengan tabel berikut. Ukuran sumber adalah `viewBox`
   SVG hasil render (piksel), jadi bisa dipakai untuk memprediksi ketajaman teks.

   | Diagram | Ukuran sumber | Saran cetak |
   |---|---|---|
   | DFD Konteks | 962 x 153 | A4 portrait, lebar 15 cm |
   | DFD Level 1 | 6456 x 2190 | A2 landscape atau lampiran digital; A4 terlalu kecil |
   | ERD | 1602 x 1510 | A3 portrait, atau A4 untuk dibaca di layar |
   | State Layanan | 746 x 1111 | A4 portrait |
   | State Akun & Sesi | 1215 x 1170 | A4 portrait |
   | Use Case | 1902 x 2634 | A3 portrait |
   | Activity 1/2 | 251 x 1242 | A4 portrait, tinggi ±22 cm |
   | Activity 2/2 | 501 x 1530 | A4 portrait, tinggi ±22 cm |
   | Sequence | 1685 x 2111 | A3 portrait, atau A4 landscape |
   | Class | 2314 x 4324 | A3 portrait |

   Catatan:
   - **Activity 1/2 dan 2/2** sebaiknya di dua halaman terpisah. Bila ingin
     berdampingan, letakkan 1/2 di kiri dan 2/2 di kanan; teks akan mengecil,
     jadi cek hasil cetaknya.
   - **DFD Level 1** memuat 6 proses dan 8 data store dengan banyak aliran;
     memaksakannya ke A4 membuat label tidak terbaca. Cetak A2, atau lampirkan
     versi digital dan tampilkan versi ringkas di badan laporan.
   - Semua ukuran bisa diperbesar dengan menaikkan `--size` saat render PNG,
     tetapi ukuran kertas tetap penentu utama keterbacaan.
4. Klik kanan gambar -> **Insert Caption**. Contoh: `Gambar 4.1 DFD Level 1 SI UKS`
   dan `Gambar 4.5a Activity Diagram Catat Layanan (1/2)`.
5. Cantumkan kode sumber diagram di lampiran (lampiran kode), bukan di badan laporan,
   supaya laporan tetap rapi.
6. Untuk hasil akhir PDF, ekspor Word ke PDF; SVG tetap vektor.

## 8. Troubleshooting

| Gejala | Penyebab umum | Perbaikan |
|---|---|---|
| `Parse error ... Expecting ...` | tanda kutip, kurung, atau `end` tidak seimbang | periksa baris yang ditunjuk; tutup kutip/kurawal; jangan menaruh kata `end` di label flowchart |
| Label terpotong / aneh | karakter `#`, `;`, `&`, `<`, `>` di label | bungkus label dengan tanda kutip, ganti `&` dengan `dan` |
| ERD gagal render | komentar atribut mengandung tanda kutip ganda | gunakan satu pasang kutip dan hindari kutip di dalamnya |
| Diagram sangat lebar | terlalu banyak node sejajar | ubah `flowchart LR` menjadi `TB`, pecah menjadi dua diagram, atau render dengan `--size 2400` |
| Gambar putih/kosong | latar transparan atau tema gelap | pakai `-b white`, cek output SVG di browser |
| `npx` tidak dikenal | Node.js belum terpasang | pasang Node.js LTS, atau pakai mermaid.live |
| Unduhan Chromium gagal | tidak ada internet / proxy | pakai mermaid.live, atau set `PUPPETEER_EXECUTABLE_PATH` |
| Preview VS Code kosong | ekstensi belum aktif | reload VS Code, cek ekstensi Markdown Preview Mermaid Support |
| Font berbeda dari contoh | font sistem tidak tersedia | biarkan font bawaan; konsistensi isi lebih penting daripada font |

## 9. Checklist kualitas sebelum dikumpulkan

- [ ] Nama tabel dan kolom sama persis dengan `sql/schema.sql`.
- [ ] Nama aktor konsisten: **Petugas UKS** dan **Kepala UKS**.
- [ ] Nama status konsisten: `di_uks`, `di_kamar`, `dirujuk`.
- [ ] Arah panah DFD = arah aliran data, bukan arah kontrol.
- [ ] `include` dipakai untuk perilaku wajib; `extend` untuk perilaku opsional.
- [ ] Tidak ada node yatim (tidak terhubung ke apa pun).
- [ ] Setiap diagram punya judul/gambar dan caption di laporan.
- [ ] Kode sumber diagram dilampirkan.
- [ ] Hasil render dicek pada ukuran cetak, bukan hanya di layar.

## 10. Catatan pemodelan penting

1. **Status layanan bukan state proses.** PRD BR-02 menyatakan `di_uks`, `di_kamar`,
   dan `dirujuk` adalah keadaan lokasi, bukan alur. Karena itu status tersebut
   digambarkan sebagai atribut pada `03-state-layanan.mmd`, bukan sebagai transisi
   state. State diagram hanya memodelkan siklus catatan: dicatat -> diperbaiki ->
   dibatalkan (void). Tidak ada hard delete (BR-04).
2. **Use case Mermaid adalah pendekatan.** Mermaid tidak punya notasi resmi UML
   use case. `04-use-case.mmd` memakai aktor berbentuk stadium, batas sistem berupa
   subgraph, dan use case berbentuk elips. Bila dosen menuntut notasi UML ketat,
   versi PlantUML bisa dibuat terpisah. Dua batasan penting: **Perbaiki Layanan**
   untuk Petugas UKS hanya berlaku pada catatan sendiri di hari yang sama,
   sedangkan Kepala UKS dapat mengoreksi catatan siapa pun; dan **Lihat Master**
   terbuka untuk kedua peran, tetapi tombol tambah/ubah/nonaktifkan hanya untuk
   Kepala UKS (Petugas UKS hanya baca).
3. **Activity diagram dipecah dua bagian.** Versi satu diagram dengan tiga lane
   (subgraph) menghasilkan gambar 3963 x 693 piksel; terlalu lebar dan teksnya
   mengecil saat dicetak. Karena itu alurnya dipotong menjadi
   `...-1.mmd` (pilih siswa dan isi form) dan `...-2.mmd` (validasi dan simpan),
   dengan simpul penghubung "Lanjut ke bagian 2" dan "Dari bagian 1". Mermaid tidak
   punya swimlane resmi, jadi pembagian ini lebih jujur daripada memaksa lane.
   Bagian 2 meringkas `INSERT layanan`, `layanan_obat`, dan `layanan_tindakan`
   menjadi satu simpul transaksi; rinciannya ada di sequence diagram.
4. **ERD tidak menampilkan `ON DELETE RESTRICT`.** Mermaid ERD tidak punya notasi
   untuk aksi foreign key. Aturan itu ada di `sql/schema.sql` dan dicatat di
   `docs/ERD.md`.
5. **`_seed_demo` tidak digambar.** Tabel itu hanya pembukuan data demo dari
   `tools/seed-demo.php`, bukan bagian skema produk.
6. **Class diagram memakai akhiran `Data`.** `Layanan` adalah class layanan PHP,
   sedangkan `LayananData` adalah representasi baris tabel. Aplikasi mengembalikan
   baris sebagai array, bukan objek ORM, jadi pemisahan ini disengaja.
7. **Sequence diagram menyederhanakan PDO.** Partisipan `Database` mewakili
   `Database::pdo()`; eksekusi SQL sebenarnya terjadi di MySQL.
8. **DBML adalah turunan, bukan sumber kedua.** `02-erd.dbml` mengikuti
   `sql/schema.sql`; bila skema berubah, perbarui `02-erd.mmd` dan `02-erd.dbml`
   bersamaan. Mermaid tetap dipakai untuk Markdown, DBML hanya untuk dbdiagram.io.

## 11. Cara memperbarui diagram

1. Ubah `sql/schema.sql` lebih dulu bila ada perubahan data.
2. Perbarui `02-erd.mmd`, `02-erd.dbml`, dan `07-class.mmd` (bagian entity)
   mengikuti kolom baru.
3. Bila ada rute atau modul baru, perbarui DFD, use case, activity, dan sequence.
4. Jalankan pemeriksaan parse:

```powershell
Get-ChildItem diagram -Filter *.mmd | ForEach-Object {
  npx -y @mermaid-js/mermaid-cli -i $_.FullName -o "$env:TEMP\$($_.BaseName).svg"
  if ($LASTEXITCODE -ne 0) { Write-Host "GAGAL: $($_.Name)" }
}
```

5. Render ulang `DIAGRAM.md` atau gambar laporan.
