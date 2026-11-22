# ERD — Sistem Informasi Pengelolaan UKS

Dokumen ini memuat rancangan relasi database dan beberapa cara mengubahnya menjadi **diagram tabel** (visual) untuk laporan KP.

Nama tabel dan kolom di sini **harus sama** dengan `sql/schema.sql`.

## 1. Ringkasan relasi

| Relasi | Kardinalitas | Keterangan |
|---|---|---|
| `siswa` → `layanan` | 1 : N | Satu siswa memiliki banyak catatan layanan |
| `pengguna` → `layanan` (`dicatat_oleh`) | 1 : N | Petugas yang mencatat layanan |
| `pengguna` → `layanan` (`diubah_oleh`) | 1 : N | Petugas yang terakhir mengubah catatan |
| `pengguna` → `layanan` (`void_oleh`) | 1 : N | Kepala UKS yang membatalkan catatan |
| `kategori_keluhan` → `layanan` | 1 : N | Kategori wajib untuk catatan baru/perbaikan; data lama boleh `NULL` |
| `layanan` ↔ `tindakan` | N : N | Lewat tabel `layanan_tindakan` |
| `layanan` ↔ `obat` | N : N | Lewat tabel `layanan_obat` (menyimpan `dosis`) |

Semua foreign key memakai `ON DELETE RESTRICT`. `siswa.nisn` `UNIQUE` tetapi boleh `NULL` (untuk hasil entri cepat yang belum terverifikasi).

`layanan.kategori_keluhan_id` **tunggal**, bukan relasi banyak-ke-banyak. Satu kunjungan punya satu keluhan utama, supaya saat direkap satu kunjungan tidak terhitung dua kali. Teks asli keluhan tetap disimpan di `layanan.keluhan`; kategori hanya menambah kunci pengelompokan agar "Sakit perut", "Nyeri perut", dan "Mual" bisa dihitung sebagai satu kelompok.

## 2. Mermaid — tampil langsung di Markdown

Diagram di bawah ini dirender otomatis di editor yang mendukung Mermaid (mis. VS Code dengan ekstensi, GitHub, Typora, Notion).

```mermaid
erDiagram
    PENGGUNA ||--o{ LAYANAN : "mencatat / mengubah / membatalkan"
    SISWA    ||--o{ LAYANAN : "memiliki"
    LAYANAN  ||--o{ LAYANAN_TINDAKAN : "mencakup"
    TINDAKAN ||--o{ LAYANAN_TINDAKAN : "dipakai"
    LAYANAN  ||--o{ LAYANAN_OBAT : "memberi"
    OBAT     ||--o{ LAYANAN_OBAT : "diberikan"
    KATEGORI_KELUHAN |o--o{ LAYANAN : "mengelompokkan"

    PENGGUNA {
        int      id PK
        varchar  nama
        varchar  username UK
        varchar  password_hash
        enum     role "kepala_uks | petugas_uks"
        tinyint  aktif
        tinyint  harus_ganti_sandi "wajib ganti sandi saat masuk"
        datetime created_at
        datetime updated_at
    }

    SISWA {
        int      id PK
        varchar  nisn UK "NULL bila hasil entri cepat"
        varchar  nama
        varchar  kelas "rombel, mis. 7A"
        enum     status "aktif | lulus | pindah | nonaktif"
        tinyint  terverifikasi "0 = belum diverifikasi Kepala UKS"
        datetime created_at
        datetime updated_at
    }

    LAYANAN {
        int      id PK
        int      siswa_id FK
        date     tanggal_layanan "kapan layanan terjadi"
        varchar  kelas_saat_itu "salinan kelas saat dicatat, dibekukan"
        text     keluhan "NULL, teks asli"
        int      kategori_keluhan_id FK "wajib pada catatan baru/perbaikan; NULL untuk data lama"
        decimal  suhu "wajib 34.0–42.0 pada catatan baru/perbaikan; NULL untuk data lama"
        enum     status "di_uks | di_kamar | dirujuk"
        text     keterangan_tindak_lanjut "NULL"
        int      dicatat_oleh FK
        int      diubah_oleh FK "NULL"
        tinyint  void "1 = dibatalkan, bukan dihapus"
        text     alasan_void "NULL"
        int      void_oleh FK "NULL"
        datetime void_pada "NULL"
        datetime created_at "kapan dicatat"
        datetime updated_at
    }

    TINDAKAN {
        int      id PK
        varchar  nama UK
        tinyint  aktif
        tinyint  wajib_obat "1 = memilih tindakan ini mewajibkan minimal satu obat"
        datetime created_at
    }

    LAYANAN_TINDAKAN {
        int layanan_id PK, FK
        int tindakan_id PK, FK
    }

    OBAT {
        int      id PK
        varchar  nama UK
        varchar  dosis "NULL, bawaan master"
        tinyint  aktif
        datetime created_at
    }

    KATEGORI_KELUHAN {
        int      id PK
        varchar  nama UK
        varchar  kelompok "Demam | Pernapasan | ... | Lain"
        tinyint  waspada_menular "layak dipantau bila berkelompok, bukan diagnosis"
        tinyint  aktif
        datetime created_at
    }

    LAYANAN_OBAT {
        int     layanan_id PK, FK
        int     obat_id PK, FK
        varchar dosis "NULL, boleh beda untuk layanan ini"
    }
```

## 3. DBML — untuk dbdiagram.io (paling cepat jadi diagram cantik)

Buka <https://dbdiagram.io>, tempel kode berikut, lalu **Export → PNG/SVG** untuk lampiran laporan.

```dbml
Table pengguna {
  id            int      [pk, increment]
  nama          varchar
  username      varchar  [unique]
  password_hash varchar
  role          varchar  [note: 'kepala_uks | petugas_uks']
  aktif         tinyint  [default: 1]
  harus_ganti_sandi tinyint [default: 1, note: '1 = wajib ganti sandi saat masuk']
  created_at    datetime
  updated_at    datetime
}

Table siswa {
  id             int      [pk, increment]
  nisn           varchar  [unique, note: 'NULL bila hasil entri cepat']
  nama           varchar
  kelas          varchar  [note: 'rombel, mis. 7A']
  status         varchar  [note: 'aktif | lulus | pindah | nonaktif', default: 'aktif']
  terverifikasi  tinyint  [default: 1, note: '0 = belum diverifikasi Kepala UKS']
  created_at     datetime
  updated_at     datetime
}

Table layanan {
  id                        int      [pk, increment]
  siswa_id                  int      [ref: > siswa.id]
  tanggal_layanan           date     [note: 'kapan layanan terjadi, terpisah dari created_at']
  kelas_saat_itu            varchar  [null, note: 'salinan kelas siswa saat layanan dicatat; dibekukan agar rekap per kelas tidak berubah setelah kenaikan kelas']
  keluhan                   text     [null, note: 'teks asli apa adanya']
  kategori_keluhan_id       int      [ref: > kategori_keluhan.id, null, note: 'wajib pada catatan baru/perbaikan; nullable untuk data lama']
  suhu                      decimal  [null, note: '34.0–42.0 °C wajib pada catatan baru/perbaikan; nullable untuk data lama']
  status                    varchar  [note: 'di_uks | di_kamar | dirujuk', default: 'di_uks']
  keterangan_tindak_lanjut  text     [null]
  dicatat_oleh              int      [ref: > pengguna.id]
  diubah_oleh               int      [ref: > pengguna.id, null]
  void                      tinyint  [default: 0, note: '1 = dibatalkan, bukan dihapus']
  alasan_void               text     [null]
  void_oleh                 int      [ref: > pengguna.id, null]
  void_pada                 datetime [null]
  created_at                datetime [note: 'kapan dicatat']
  updated_at                datetime
}

Table tindakan {
  id         int      [pk, increment]
  nama       varchar  [unique]
  aktif      tinyint  [default: 1]
  wajib_obat tinyint  [default: 0, note: '1 = memilih tindakan ini mewajibkan minimal satu obat']
  created_at datetime
}

Table layanan_tindakan {
  layanan_id  int [ref: > layanan.id]
  tindakan_id int [ref: > tindakan.id]
  indexes { (layanan_id, tindakan_id) [pk] }
}

Table obat {
  id         int      [pk, increment]
  nama       varchar  [unique]
  dosis      varchar  [null, note: 'bawaan master']
  aktif      tinyint  [default: 1]
  created_at datetime
}

Table layanan_obat {
  layanan_id int     [ref: > layanan.id]
  obat_id    int     [ref: > obat.id]
  dosis      varchar [null, note: 'boleh beda untuk layanan ini']
  indexes { (layanan_id, obat_id) [pk] }
}

Table kategori_keluhan {
  id               int      [pk, increment]
  nama             varchar  [unique]
  kelompok         varchar  [null, note: 'Demam | Pernapasan | Pencernaan | Neurologis/umum | Kulit | Cedera | Mata & telinga | Gigi | Lain']
  waspada_menular  tinyint  [default: 0, note: 'layak dipantau bila muncul berkelompok; bukan klaim diagnosis menular']
  aktif            tinyint  [default: 1]
  created_at       datetime
}
```

## 4. MySQL Workbench — EER Diagram dari database sungguhan

Cara paling otentik untuk laporan KP (diagram dibuat dari database yang benar-benar jalan):

1. Buat database dari `sql/schema.sql` di MySQL/MariaDB (XAMPP/Laragon).
2. Buka **MySQL Workbench** → sambungkan ke server lokal.
3. Menu **Database → Reverse Engineer**.
4. Pilih schema `uks` → ikuti wizard sampai selesai.
5. Workbench membuat **EER Diagram**; atur tata letak lalu **File → Export → PNG/PDF**.

## 5. Alternatif lain

- **draw.io / diagrams.net** — impor DBML via ekstensi "DBML" atau gambar manual.
- **DBeaver** — tab **ER Diagram** pada schema, ekspor gambar.
- **Mermaid Live Editor** (<https://mermaid.live>) — tempel blok Mermaid di atas, ekspor PNG/SVG.

## 6. Catatan

- Tabel `_seed_demo` **bukan** bagian skema produk. Itu tabel pembukuan yang dibuat `tools/seed-demo.php` untuk menandai data contoh, dan dibuang sebelum aplikasi dipakai untuk data sungguhan.
- `suhu` dan `kategori_keluhan_id` diwajibkan aplikasi untuk catatan baru/perbaikan. Kolom tetap nullable untuk mempertahankan data lama yang belum lengkap; constraint database belum dipasang.
- Kategori yang tidak dipakai lagi **dinonaktifkan** lewat kolom `aktif`, tidak dihapus, karena `ON DELETE RESTRICT`.
- `kategori_keluhan.kelompok` dan `kategori_keluhan.waspada_menular` ditambahkan lewat migrasi `002`. `kelompok` boleh `NULL` hanya untuk baris yang belum sempat dirapikan; migrasi mengisi kategori yang sudah ada dan aplikasi selalu mengisi nilai untuk kategori baru. `waspada_menular` adalah penanda pemantauan, bukan diagnosis. Artinya ada di `docs/PEDOMAN-KATEGORI-KELUHAN.md`.
- `tindakan.wajib_obat` menggantikan deteksi nama tindakan `Obat`. Bila bernilai `1`, memilih tindakan itu di form layanan mewajibkan minimal satu obat; dosis tetap opsional.
- `kelas_saat_itu` pada `layanan` adalah salinan kelas siswa **pada saat layanan dicatat**, sengaja diduplikasi dari `siswa.kelas`. Tanpanya, rekap "kunjungan per kelas" akan menampilkan kelas terkini dan jadi salah begitu ada kenaikan kelas. Baris lama diisi ulang satu kali lewat migrasi; baris baru diisi otomatis saat menyimpan dan **tidak pernah** diubah saat catatan diperbaiki, karena nilainya harus tetap menggambarkan keadaan saat layanan terjadi.

## 7. Rekomendasi

- Untuk dokumen markdown/laporan digital: **Mermaid** (bagian 2).
- Untuk diagram visual cepat + ekspor: **dbdiagram.io** (bagian 3).
- Untuk bukti "database nyata" di lampiran KP: **MySQL Workbench EER** (bagian 4).
