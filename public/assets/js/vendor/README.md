# Library Gerak (vendor)

Berkas di folder ini disimpan lokal agar aplikasi tetap berjalan di jaringan
sekolah tanpa akses internet. Jangan memuat ulang dari CDN saat produksi.

| Berkas | Paket | Versi | Lisensi | Sumber |
|---|---|---|---|---|
| `motion.min.js` | [`motion`](https://www.npmjs.com/package/motion) | 11.18.2 | MIT | `https://cdn.jsdelivr.net/npm/motion@11.18.2/dist/motion.js` |
| `lenis.min.js` | [`lenis`](https://www.npmjs.com/package/lenis) | 1.3.30 | MIT | `https://cdn.jsdelivr.net/npm/lenis@1.3.30/dist/lenis.min.js` |

## Lisensi

Keduanya dirilis di bawah MIT License. Salinan teks lisensi tersedia di
repositori masing-masing:

- Motion: <https://github.com/motiondivision/motion/blob/main/LICENSE.md>
- Lenis: <https://github.com/darkroomengineering/lenis/blob/main/LICENSE>

## Memperbarui

1. Unduh versi baru dari CDN ke nama berkas yang sama.
2. Perbarui nomor versi di tabel ini dan di `docs/design-brief.md`.
3. Uji ulang `public/assets/js/gerak.js` di peramban: entrance, reveal saat
   menggulir, scrollspy analitik, dan mode `prefers-reduced-motion`.
