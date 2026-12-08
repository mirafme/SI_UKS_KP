# Aset Diagram Laporan KP — SI UKS

Folder ini berisi seluruh gambar dan dokumen pendukung untuk laporan Kerja
Praktek kelompok 55 (SI UKS Kafila IIS). Tidak ada kode aplikasi yang diubah
dari folder ini.

## Isi Folder

| Lokasi | Isi |
| --- | --- |
| `sumber/` | 22 berkas sumber PlantUML (`.puml`) dan tema bersama `tema-akademik.puml`. |
| `png/` | 22 diagram hasil render PNG 300 DPI. |
| `svg/` | 22 diagram hasil render SVG (disarankan untuk disisipkan ke Word). |
| `screenshot/` | 10 tangkapan layar aplikasi dari basis data uji `uks_uji_kp`. |
| `wireframe/` | 6 berkas HTML rancangan antarmuka dan CSS bersama. |
| `wireframe/png/` | 6 hasil render wireframe 2560 x 1600 px. |
| `tool/` | `unduh-plantuml.ps1` (pengunduh JAR) dan skrip Node untuk render ulang. `plantuml.jar` tidak disimpan di git. |
| `DAFTAR-GAMBAR.md` | Nomor gambar, caption, ukuran sisip, orientasi, dan letak di laporan. |
| `skenario-use-case.md` | 10 tabel skenario use case inti. |
| `pratinjau.html` | Lembar kontak seluruh gambar; buka di peramban untuk memeriksa hasil. |

## Aturan Gaya

- Latar putih, garis dan teks hitam, isian abu-abu sangat muda (`#F2F2F2`).
- Tanpa gradasi, bayangan, efek 3D, atau emoji.
- Jenis huruf Arial untuk seluruh diagram, wireframe, dan label.
- Aktor hanya **Petugas UKS** dan **Kepala UKS**.
- Judul gambar tidak ditanam di dalam berkas; caption ditulis di Word.

## Merender Ulang Diagram

Prasyarat: Java 17 atau lebih baru. JAR PlantUML **tidak** dilacak git; unduh
sekali dengan skrip (versi dipin dan SHA-256 diverifikasi):

```powershell
cd <repo>\laporan
.\tool\unduh-plantuml.ps1
```

Bila ingin memaksa unduh ulang, tambahkan `-Paksa`. Skrip mencoba GitHub
Releases lalu Maven Central, memakai SHA-256 yang cocok untuk masing-masing
sumber, dan menolak berkas yang hash-nya tidak dikenal.

Setelah JAR tersedia, render dari folder `sumber/`:

```powershell
cd <repo>\laporan\sumber

# PNG
java -DPLANTUML_LIMIT_SIZE=16384 -jar ..\tool\plantuml.jar -tpng -charset UTF-8 -o ..\png *.puml

# SVG
java -DPLANTUML_LIMIT_SIZE=16384 -jar ..\tool\plantuml.jar -tsvg -charset UTF-8 -o ..\svg *.puml
```

Tema `tema-akademik.puml` akan memunculkan peringatan “no image” karena hanya
berisi definisi gaya; peringatan itu aman dan bukan kegagalan render.

## Merender Ulang Wireframe

Prasyarat: Node.js dan puppeteer-core (skrip memakai pemasangan puppeteer-core
di cache npm lokal; sesuaikan jalur bila berpindah komputer).

```powershell
node <repo>\laporan\tool\tangkap-wireframe.js
```

Hasil ditulis ke `wireframe/png/` pada ukuran 2560 x 1600 px.

## Mengambil Ulang Tangkapan Layar

Tangkapan layar **wajib** memakai basis data uji, bukan basis data produksi.

1. Siapkan basis data uji `uks_uji_kp` beserta data demo.
2. Jalankan server lokal dari folder aplikasi:

   ```powershell
   cd C:\Users\Mirafme\Pictures\KP\ukskp
   $env:UKS_DB_NAME='uks_uji_kp'
   php -S 127.0.0.1:8099 -t public
   ```

3. Jalankan skrip:

   ```powershell
   node <repo>\laporan\tool\tangkap-layar.js
   ```

Skrip memakai Chrome pada `C:\Program Files\Google\Chrome\Application\chrome.exe`
dan menulis hasil ke `screenshot/`. Lebar CSS 1440 px dengan skala 2x; tinggi
bidikan disesuaikan agar sidebar tetap penuh.

## Catatan Privasi

Nama siswa dan NISN pada tangkapan layar berasal dari data demo yang
dianonimkan sementara. Setelah pengambilan gambar, basis data uji dipulihkan
ke data semula. Jangan memakai tangkapan layar dari basis data produksi.

## Pemeriksaan Sebelum Diserahkan

- [ ] Buka `pratinjau.html` dan pastikan seluruh gambar tampil.
- [ ] Cocokkan nomor gambar dengan `DAFTAR-GAMBAR.md`.
- [ ] Pastikan caption di Word memakai format `Gambar X.Y Judul` dan sumber.
- [ ] Periksa kembali tidak ada nama siswa asli pada tangkapan layar.
- [ ] Simpan dokumen Word sebagai PDF dan periksa gambar tidak terpotong.
