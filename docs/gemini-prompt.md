# Gemini Prompt Pack — untuk menghasilkan prompt Lovable

> Tujuan: karena saya (opencode) tidak bisa melihat gambar, kita pakai **Gemini**
> (yang bisa melihat gambar) untuk membaca screenshot referensi di `refs/` dan
> menghasilkan **prompt siap-tempel ke Lovable**, memakai prinsip skill
> `design-taste-frontend`.
>
> Catatan: di Lovable ada 3 mode chat — **Rencana / Bangun / Chat**.
> Untuk menghasilkan/mengubah tampilan, pakai mode **Bangun**.

---

## A. Cara Pakai

1. Buka Gemini (web/app) yang mendukung unggah gambar.
2. **Unggah isi skill** (sekali saja, sudah kamu lakukan):
   `C:\Users\Mirafme\.config\opencode\skills\design-taste-frontend\SKILL.md`
   → salin seluruh isinya, tempel di akhir perintah Bagian B.
   (Kalau malas menempel 90 KB, pakai **Bagian C: versi ringkas**.)
3. **Lampirkan screenshot referensi** dari folder `refs/`.
4. Tempel **perintah Bagian B** di bawah ini.
5. Hasil dari Gemini = prompt Lovable. Tempel ke **Lovable (mode Bangun)**.
6. Iterasi: kalau belum pas, minta Gemini membandingkan hasil vs gambar lalu revisi.

Saran: **satu gambar per permintaan** agar hasil paling rapi.

---

## B. Perintah untuk Gemini (copy-paste)

```
Kamu adalah senior design engineer. Di bawah ini saya tempelkan sebuah "skill"
desain bernama design-taste-frontend. Bacalah dan patuhi prinsipnya
(brief inference, tiga dial, anti-default/anti-slop, pre-flight check).

CATATAN PENTING:
Skill ini aslinya untuk LANDING PAGE / PORTFOLIO, sedangkan proyek saya adalah
APLIKASI ADMIN / DASHBOARD (tabel data, form, banyak state). Jadi:
- AMBIL prinsipnya: anti-slop, kunci palet, kunci radius, cek kontras,
  state loading/kosong/error, label di atas input, tanpa em-dash.
- ABAIKAN aturan khusus landing: hero, bento, marquee, logo wall,
  scroll-hijack, animasi sinematik, GSAP.

=== KONTEKS APLIKASI ===
Aplikasi: SI UKS (Sistem Informasi Unit Kesehatan Sekolah), Bahasa Indonesia.
Pengguna: staf UKS sekolah, banyak yang NON-TEKNIS (butuh tombol besar,
label jelas, minim klik). Dipakai di PC UKS, siap LAN.
Stack akhir: PHP + Tailwind (Lovable hanya dipakai untuk merancang UI).

PALET (WAJIB, jangan bikin warna baru selain warna status):
- Latar #F6F9F5, kartu #FFFFFF
- Primer #264541, hover #1C3432
- Aksen sage #B4C7B4 / #C3D0B6
- Panel lembut #F5EAF1
- Teks utama #1F2E2B, sekunder #6F746C, border #E2E8E0
- Status: Di UKS (#E1EDEA / teks #264541),
  Di kamar (#F7EEDD / teks #8A6D1F),
  Dirujuk (#F6E3DE / teks #9B3B2A),
  belum terverifikasi (outline putus-putus + titik amber)

TIPOGRAFI: Plus Jakarta Sans (UI), JetBrains Mono (khusus NISN).
RADIUS: kartu 16px, input/tombol 10px, chip & badge pill.
SHADOW: lembut & bernuansa latar, tanpa hitam pekat.

DAFTAR LAYAR: Login, Dashboard, daftar/cari Siswa, Detail Siswa + riwayat,
Form Catat Layanan, Verifikasi siswa, Laporan harian.

ISTILAH DOMAIN (jangan diubah): Di UKS / Di kamar / Dirujuk,
belum terverifikasi, quick-add, CSV Analitik.

=== TUGAS ===
Saya lampirkan gambar referensi (screenshot Pinterest) untuk layar ini.
Lakukan:
1. Tulis "Design Read" satu baris + nilai tiga dial
   (DESIGN_VARIANCE / MOTION_INTENSITY / VISUAL_DENSITY), dengan alasan singkat.
2. Tulis satu prompt SIAP-TEMPEL untuk Lovable (Bahasa Indonesia) yang:
   a. Mengikuti tata letak & gaya komponen gambar referensi SEDEKAT MUNGKIN
      (ini acuan utama, jangan pakai gaya defaultmu sendiri).
   b. Menerapkan prinsip anti-slop: tanpa ungu AI, tanpa glassmorphism,
      tanpa 3 kartu identik, sertakan state loading/kosong/error.
   c. Memakai palet, tipografi, dan radius di atas.
   d. Menyebut komponen konkret (sidebar/topbar, tabel, chip, badge,
      modal, toast, dsb).
   e. Memakai HANYA tanda hubung biasa (-), tanpa em-dash (—).
3. Sebutkan 3 hal yang paling menentukan kemiripan dengan gambar.

Format keluaran: blok kode berisi prompt Lovable, dipisah jelas dari analisis.

=== SKILL design-taste-frontend (tempel seluruh isinya di sini) ===
[PASTE ISI SKILL.md DI SINI]
```

---

## C. Versi Ringkas Skill (kalau tidak mau menempel 90 KB)

Ganti bagian `[PASTE ISI SKILL.md]` dengan ringkasan ini. Ini sudah cukup untuk
konteks dashboard, meski tidak selengkap file aslinya.

```
PRINSIP design-taste-frontend (versi ringkas, diadaptasi untuk dashboard):

1) DESIGN READ dulu. Sebelum mendesain, tulis satu baris:
   "Membaca ini sebagai: <jenis layar> untuk <pengguna>, dengan bahasa <nuansa>,
   mengarah ke <sistem/gaya>."
   Nyatakan 3 dial: DESIGN_VARIANCE, MOTION_INTENSITY, VISUAL_DENSITY.
   Untuk aplikasi trust-first/non-teknis: VARIANCE 3, MOTION 2, DENSITY 5.

2) ANTI-DEFAULT. Jangan pakai: gradien ungu AI, three equal cards,
   glassmorphism, Inter + slate-900, animasi berlebihan.

3) WARNA. Maksimal 1 warna aksen. Saturasi < 80%. Tidak ada pure black
   (#000000) - pakai off-black. Kunci palet: sekali dipilih, dipakai di
   SELURUH halaman, tidak berubah-ubah antar komponen.

4) BENTUK. Kunci satu sistem radius untuk seluruh halaman. Kalau campur,
   harus ada aturan terdokumentasi (mis. tombol pill, kartu 16px, input 8px).
   Shadow ditint ke warna latar, bukan hitam pekat.

5) KONTRAS (WAJIB, a11y). Teks tombol vs latar >= 4.5:1. Label form,
   placeholder, focus ring, teks error semua lolos WCAG AA di atas latar.

6) FORM. Label DI ATAS input. Bantuan opsional di markup. Error DI BAWAH input.
   Dilarang placeholder-sebagai-label.

7) STATE LENGKAP. Selalu ada: loading (skeleton yang menyerupai layout akhir,
   bukan spinner generik), empty state yang rapi + cara mengisinya, error
   state inline/kontakstual. Umpan balik taktil saat :active (scale 0.98).

8) LAYOUT & DATA. Kartu hanya bila elevasi benar-benar menunjukkan hierarki,
   kalau tidak pakai border/divider/ruang kosong. Untuk DENSITY tinggi, hindari
   kartu generik. Tidak ada 3 kartu fitur identik berjejer. Daftar panjang
   (>5) jangan pakai <ul> bullet polos.

9) TIPOGRAFI. Hindari Inter sebagai default. Hierarki lewat bobot & warna,
   bukan skala raksasa. Serif tidak untuk dashboard.

10) IKON. Dari satu pustaka saja (mis. Phosphor/Tabler/Radix), jangan
    menggambar SVG ikon sendiri, jangan campur keluarga ikon.

11) GERAK. Setiap animasi harus beralasan (hierarki/feedback/transisi state).
    Hormati reduced-motion.

12) KONTEN. Jangan pakai nama generik ("John Doe"), angka palsu sempurna
    ("99.99%"), atau nama brand palsu ("Acme"). Data contoh pakai nama
    Indonesia yang wajar (mis. "Nadia Rahmawati", "Bagas Prasetyo").

13) EM-DASH DILARANG TOTAL (— maupun –). Pakai tanda hubung biasa (-).
    Berlaku di semua teks yang tampak ke pengguna: judul, label, tombol,
    isi, caption.

14) LARANGAN TELL (jangan dipakai): label versi di hero (v0.6/BETA),
    eyebrow bernomor (00 / INDEX), titik status dekoratif, cue "Scroll",
    strip lokasi/waktu/cuaca dekoratif, "Quietly trusted by", pill/label
    menempel di atas gambar, strip teks dekoratif di bawah hero.

15) PRE-FLIGHT. Sebelum menyerahkan hasil, cek: design read ada? dial
    disebut? em-dash nol? satu tema (light/dark) konsisten? satu aksen warna?
    satu sistem radius? kontras tombol lolos? tidak ada em-dash? state
    loading/kosong/error ada? ikon dari satu pustaka? Bila ada yang gagal,
    perbaiki dulu.
```

---

## D. Selanjutnya

- Hasil prompt dari Gemini boleh kamu tempel **balik ke sini** — saya bantu
  rapikan, selaraskan dengan istilah domain, atau sesuaikan dengan rancangan
  PHP + Tailwind yang akan kita bangun.
- Setelah desain Lovable jadi, tahap produksi tetap **PHP + MySQL + Tailwind**;
  tampilan direplika, bukan kodenya.
