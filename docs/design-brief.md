# Design Brief — SI UKS

> Ringkasan arah desain untuk aplikasi **Sistem Informasi UKS (SI UKS)**.
> Disusun dari `refs/palette.txt` + prinsip anti-slop skill `design-taste-frontend`.
> Catatan: skill tersebut sebenarnya ditujukan untuk *landing page/portfolio*, **bukan**
> dashboard/tabel data. Karena itu hanya **prinsip anti-slop**-nya yang dipakai, sedangkan
> aturan khusus landing (hero, bento, marquee, scroll-hijack) dibuang.

---

## 1. Design Read

| Aspek | Bacaan |
|---|---|
| Jenis halaman | Aplikasi **admin/dashboard internal** (tabel data, form, banyak state) — **bukan** landing page |
| Audiens | Staf UKS sekolah, **banyak yang non-teknis (gaptek)** → trust-first, aksesibilitas kritis |
| Nuansa | Kalem, natural, bersih, "kesehatan" — bukan korporat kaku, bukan playful berlebihan |
| Stack | Tailwind (via CDN untuk produksi PHP) |
| Referensi | Screenshot Pinterest di `refs/` + palet di `refs/palette.txt` |

**Dials:**

| Dial | Nilai | Alasan |
|---|---|---|
| `DESIGN_VARIANCE` | **3** | Alat kerja; konsistensi > eksperimen visual |
| `MOTION_INTENSITY` | **3** | Pengguna non-teknis; gerak halus untuk hierarki dan feedback, tanpa scroll-jacking |
| `VISUAL_DENSITY` | **5** | Banyak data (tabel riwayat, laporan) → perlu rapi & padat tapi terbaca |

---

## 2. Design System

### 2.1 Warna

Warna dasar diambil dari `refs/palette.txt`; **warna status ditambahkan** karena palet asli
tidak memiliki warna semantik (merah/kuning/biru).

| Peran | Hex | Catatan |
|---|---|---|
| Latar aplikasi | `#F6F9F5` | Porcelain — near-white, sedikit kehangatan |
| Permukaan / kartu | `#FFFFFF` | Kartu di atas latar |
| **Primer** | `#264541` | Dark teal — tombol utama, nav aktif, aksen heading |
| Primer (hover) | `#1C3432` | Versi lebih gelap |
| Aksen sekunder | `#B4C7B4` | Sage — chip terpilih, tint section |
| Aksen sekunder 2 | `#C3D0B6` | Sage varian |
| Panel lembut | `#F5EAF1` | Lavender Blush — latar info/toast |
| Teks utama | `#1F2E2B` | Mendekati `#264541` namun lebih netral |
| Teks sekunder | `#6F746C` | Dim Grey — metadata, helper text |
| Border | `#E2E8E0` | Turunan sage, lembut |

**Warna status layanan** (baru — wajib ada):

| Status | Latar | Teks |
|---|---|---|
| **Di UKS** | `#E1EDEA` | `#264541` |
| **Di kamar** | `#F7EEDD` | `#8A6D1F` |
| **Dirujuk** | `#F6E3DE` | `#9B3B2A` |
| **Belum terverifikasi** | transparan | outline putus-putus + titik amber |

> Alasan "Dirujuk" memakai terracotta/marah: ini memang status yang serius/peringatan,
> jadi warna hangat **dibenarkan** (bukan sekadar dekorasi). Tetap hindari merah menyala.

### 2.2 Tipografi

| Peran | Font | Bobot | Ukuran |
|---|---|---|---|
| UI | **Plus Jakarta Sans** | 400 / 500 / 600 / 700 | Heading 20–28 · Body 14–16 · Label 12–13 · Tabel 14 |
| Data kode (NISN) | **JetBrains Mono** | 400 / 500 | 13–14 |

Aturan: **label di atas input** (bukan placeholder-sebagai-label). Hindari Inter sebagai
default generik.

### 2.3 Radius (kunci satu sistem)

| Elemen | Radius |
|---|---|
| Kartu / panel | 12px |
| Input & tombol | 10px |
| Chip & badge status | **pill** (9999px) |

### 2.4 Shadow dan garis

Garis 1px adalah pemisah utama. Shadow hanya untuk permukaan yang benar-benar
mengambang (mis. tooltip sidebar), bukan untuk setiap kartu:

```
--shadow-card: 0 1px 2px rgba(38, 69, 65, .04)
--shadow-soft: 0 1px 2px rgba(38, 69, 65, .05), 0 2px 6px rgba(38, 69, 65, .04)
```

Aturan praktis:

- Ringkasan angka (KPI, total, progres) memakai **satu pita** dengan garis
  pemisah tipis, bukan empat kartu kembar yang masing-masing punya bayangan.
- Kartu dipakai untuk blok yang perlu ditegaskan atau memang interaktif (form,
  tabel, panel tindakan). Bagian informasi biasa cukup dipisah garis dan jarak.
- Jangan memakai efek angkat (`hover:-translate-y`) pada kartu statis. Angkat 1px
  hanya untuk elemen interaktif (tombol, tautan berbentuk kartu).
- Angka penting memakai JetBrains Mono agar mudah dibandingkan antarbaris.

### 2.5 Gerak (motion)

Alat bantu hierarki, bukan dekorasi. Batasnya:

| Lapisan | Perilaku |
|---|---|
| Entrance di atas lipatan | Header dan blok pertama fade-up 6px, 320ms, CSS murni |
| Reveal saat menggulir | Blok ketiga dan seterusnya fade-up 8px, 350ms, sekali, Motion `inView` |
| Jaring gulir | Lompatan instan (anchor sentuh, Home/End) yang melewati blok langsung menampilkannya |
| Judul | Login dan sapaan dashboard muncul per kata dari server, 40ms stagger |
| Hover/press | Angkat 1px dan `scale(.995)`, 180ms, hanya pointer presisi |
| Navigasi analitik | Scrollspy `aria-current="location"` pada nav sticky |
| Smooth scroll | Lenis di desktop berpointer presisi; perangkat sentuh tetap native |

**Dilarang:** parallax, pinning, horizontal scroll, marquee, count-up angka,
animasi pada baris tabel atau field input, dan scroll listener untuk animasi.
Scroll listener hanya dipakai sebagai jaring pengaman sekali pakai yang mati
sendiri setelah semua blok tampil.

**Guardrail:** hormati `prefers-reduced-motion: reduce` (semua gerak berhenti,
Lenis tidak diinisialisasi). Tanpa JavaScript, konten tetap terlihat karena
tidak ada opacity awal di CSS. Hanya `transform` dan `opacity` yang dianimasikan.

Library: `motion@11.18.2` dan `lenis@1.3.30`, disimpan lokal di
`public/assets/js/vendor/`. Controller: `public/assets/js/gerak.js`.

---

## 3. Prinsip Wajib

1. Kontras teks tombol **≥ 4.5:1**.
2. Label **di atas** input; tanda "(opsional)" eksplisit untuk field opsional.
3. **Target sentuh ≥ 40px** — tombol besar, jarak antar-elemen lapang.
4. Sertakan state **loading / kosong / error** untuk setiap daftar & form.
5. **Jangan** pakai ungu AI, glassmorphism, atau gradien pelangi.
6. Satu aksen warna utama (dark teal) dipakai konsisten di seluruh aplikasi.
7. Bahasa UI: **Indonesia**, istilah mengikuti domain: "Di UKS / Di kamar / Dirujuk",
   "belum terverifikasi", "Quick-add", "CSV Analitik".

---

## 4. Yang Sengaja Dihindari

- Tiga kartu statistik identik berdempet (default AI) → buat bervariasi.
- Placeholder sebagai pengganti label.
- Ikon dekoratif berlebihan tanpa makna.
- Animasi yang memperlambat alur kerja.
