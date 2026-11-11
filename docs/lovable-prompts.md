# Lovable Prompts — SI UKS

> Cara pakai: **Lovable bisa menerima lampiran gambar langsung.**
> Upload screenshot Pinterest yang sesuai ke Lovable, lalu tempel **prompt per layar** di
> bawah ini. Prompt dasar cukup ditempel **sekali di awal proyek**.
>
> Catatan referensi:
> - Layar **05 (form layanan)** dan **06 (verifikasi)** belum punya screenshot →
>   prompt-nya disusun dari nol (lihat bagian 6 & 7).
> - File `refs/01-login.png.jpg` berekstensi ganda. Jika Lovable tidak bisa membacanya,
>   rename menjadi `01-login.jpg`.

---

## 1. Prompt Dasar (tempel sekali di awal proyek)

```
Bangun aplikasi web SI UKS berbahasa Indonesia, gaya kalem & natural, memakai Tailwind.

PALET:
- Latar #F6F9F5, kartu #FFFFFF
- Primer #264541 (hover #1C3432), aksen sage #B4C7B4 / #C3D0B6
- Panel lembut #F5EAF1
- Teks utama #1F2E2B, teks sekunder #6F746C, border #E2E8E0

TIPOGRAFI:
- UI: Plus Jakarta Sans (400/500/600/700)
- Data kode (NISN): JetBrains Mono

BENTUK:
- Kunci radius: kartu 16px, input/tombol 10px, chip & badge pill
- Shadow lembut: 0 1px 2px rgba(38,69,65,.06), 0 4px 12px rgba(38,69,65,.05)

WARNA STATUS LAYANAN:
- Di UKS: latar #E1EDEA, teks #264541
- Di kamar: latar #F7EEDD, teks #8A6D1F
- Dirujuk: latar #F6E3DE, teks #9B3B2A
- Belum terverifikasi: outline putus-putus + titik amber

TATA LETAK: sidebar kiri + area konten.

PENGGUNA NON-TEKNIS: tombol besar (min 40px), label di atas input,
tanda "(opsional)" untuk field opsional, sertakan state loading/kosong/error,
feedback berhasil/gagal berupa toast.

HINDARI: ungu AI, glassmorphism, gradien pelangi, animasi berlebihan,
tiga kartu statistik identik berdempet.

Seluruh teks UI dalam Bahasa Indonesia.
```

---

## 2. Layar: Login

*Lampirkan `refs/01-login.jpg`*

```
Halaman Login SI UKS.
- Kartu terpusat di latar #F6F9F5, radius 16px, shadow lembut.
- Di atas kartu: logo/nama "SI UKS" (dark teal).
- Field Username dan Password (label di atas input, ikon mata untuk lihat password).
- Tombol primer "Masuk" dark teal, lebar penuh, tinggi ≥ 44px.
- Pesan error inline di bawah field (teks #9B3B2A) saat gagal login.
- Tanpa login sosial, tanpa "daftar akun", tanpa "lupa password" (reset oleh Kepala UKS).
```

---

## 3. Layar: Dashboard

*Lampirkan `refs/02-dashboard.jpg`*

```
Dashboard SI UKS setelah login.
- Sidebar kiri: menu Dashboard, Siswa, Catat Layanan, Laporan, Verifikasi
  (Verifikasi hanya tampil untuk Kepala UKS). Item aktif diberi latar dark teal.
- Area atas: sapaan "Selamat datang, {nama}" + tanggal hari ini.
- Ringkasan: kartu utama besar "Layanan hari ini" + kartu lebih kecil
  "Menunggu verifikasi" (dengan badge jumlah), "Di kamar", "Dirujuk".
  Buat komposisi bervariasi (satu besar + beberapa kecil), bukan 3 kartu identik.
- Tombol aksi utama besar: "Catat Layanan".
- Bawah: daftar "Layanan terbaru" (nama siswa, keluhan singkat, chip status, waktu).
- Sertakan state kosong: "Belum ada layanan hari ini".
```

---

## 4. Layar: Daftar & Cari Siswa

*Lampirkan `refs/03-siswa-list-a.jpg` dan `refs/03-siswa-list-b.jpg`*

```
Halaman Siswa.
- Kolom pencarian menonjol di atas (cari berdasarkan Nama atau NISN), dengan ikon cari.
- Tabel: NISN (font monospace) · Nama · Kelas · Status (chip) · Aksi.
- Siswa hasil quick-add diberi badge "belum terverifikasi"
  (outline putus-putus + titik amber).
- Tombol "Tambah Siswa" (hanya untuk input resmi terkendali).
- Paginasi di bawah tabel, informasi jumlah data.
- State: loading (skeleton baris), kosong ("Belum ada data siswa"),
  tidak ditemukan ("Tidak ada siswa yang cocok dengan pencarian").
- Baris bisa diklik menuju Detail Siswa.
```

---

## 5. Layar: Detail Siswa + Riwayat

*Lampirkan `refs/04-siswa-detail-a.jpg` dan `refs/04-siswa-detail-b.jpg`*

```
Halaman Detail Siswa.
- Kartu identitas: NISN (monospace), Nama, Kelas, Status siswa (chip).
  Jika belum terverifikasi, tampilkan badge + tombol kecil "Verifikasi".
- Tombol aksi utama "Catat Layanan".
- Riwayat Layanan (kronologis, terbaru di atas), tiap entri berupa kartu/list:
    - Tanggal layanan (tebalkan) + waktu pencatatan (teks sekunder)
    - Keluhan (teks)
    - Chip tindakan (beberapa) dan chip obat (beberapa, plus dosis bila ada)
    - Badge status: Di UKS / Di kamar / Dirujuk
    - Petugas pencatat (teks sekunder) + keterangan tindak lanjut bila ada
- Record yang di-void ditandai jelas (mis. teks dicoret + label "Dibatalkan").
- State kosong: "Belum ada riwayat layanan untuk siswa ini".
```

---

## 6. Layar: Form Catat Layanan

*Belum ada screenshot referensi — prompt disusun dari nol.*

```
Form Catat Layanan (satu halaman, satu form).
- Pilih Siswa: field pencarian (nama/NISN) dengan dropdown hasil. Sertakan tombol
  "Siswa baru" untuk quick-add (cukup Nama + Kelas); hasilnya berstatus
  "belum terverifikasi".
- Tanggal layanan: date picker, default hari ini.
- Suhu tubuh: angka desimal dengan titik, 34.0–42.0 °C.
- Kategori keluhan: wajib memilih salah satu dari master, termasuk "Lain-lain".
- Keluhan: textarea (opsional).
- Tindakan: wajib pilih minimal satu, boleh beberapa (dari master tindakan) +
  tombol "+ tambah baru" cepat.
- Obat: chip multi-pilih (dari master obat) + input Dosis opsional per obat
  + tombol "+ tambah baru" cepat. Obat wajib dipilih jika tindakan "Obat"
  dipilih.
- Status: segmented control dengan pilihan Di UKS / Di kamar / Dirujuk,
  wajib dipilih tanpa pilihan default.
- Keterangan tindak lanjut: input teks (opsional).
- Validasi: wajib Siswa, Tanggal layanan, Suhu tubuh, Kategori keluhan, Status,
  dan minimal satu Tindakan. Dosis tetap opsional. Tampilkan tanda wajib dan
  pesan error per field. Keluhan dan Keterangan tindak lanjut tetap opsional.
- Tombol utama "Simpan Layanan" (dark teal), tombol "Batal" sekunder.
- Setelah simpan: toast sukses + arahkan ke Detail Siswa.
```

---

## 7. Layar: Verifikasi

*Belum ada screenshot referensi — prompt disusun dari nol. Hanya untuk Kepala UKS.*

```
Halaman Verifikasi Siswa (khusus Kepala UKS).
- Daftar entri siswa berstatus "belum terverifikasi"
  (dari quick-add saat layanan): tampilkan Nama, Kelas, jumlah layanan terkait,
  dan tanggal input.
- Untuk tiap entri, dua aksi:
    [Cocokkan ke siswa]  -> cari & pilih siswa resmi yang sudah ada (matching manual,
                            tanpa auto-merge otomatis).
    [Jadikan siswa resmi] -> isi NISN untuk menjadikan entri ini siswa resmi.
- Konfirmasi sebelum menggabungkan, karena bisa ada nama kembar.
- State kosong: "Tidak ada data yang menunggu verifikasi".
```

---

## 8. Layar: Laporan Harian

*Lampirkan `refs/07-laporan.jpg`*

```
Halaman Laporan Harian SI UKS.
- Pemilih tanggal (default hari ini) untuk menentukan periode laporan.
- Ringkasan jumlah layanan per status: Di UKS / Di kamar / Dirujuk,
  plus jumlah "belum terverifikasi".
- Tabel 1 baris per layanan: Tanggal · NISN · Nama · Kelas · Keluhan ·
  Tindakan · Obat (digabung satu sel) · Status · Petugas.
- Baris dari siswa "belum terverifikasi" diberi penanda khusus.
- Tombol "Ekspor Excel" dan "Ekspor CSV Analitik"
  (tampil HANYA untuk Kepala UKS).
- Catatan kecil di bawah tabel: label data digital tersedia sejak tanggal mulai,
  dan penjelasan penanda "belum terverifikasi".
- State kosong: "Belum ada layanan pada tanggal ini".
```

---

## 9. Ringkasan Alur untuk Lovable

1. Tempel **Prompt Dasar** saat membuat proyek.
2. Buat tiap layar berurutan: Login → Dashboard → Siswa → Detail Siswa →
   Form Layanan → Verifikasi → Laporan.
3. Setiap layar: **lampirkan gambar referensi** yang relevan lalu tempel promptnya.
4. Setelah selesai di Lovable, hasilnya (React) **tidak dipakai apa adanya** —
   desainnya direplikasi ke PHP + Tailwind saat implementasi produksi.
