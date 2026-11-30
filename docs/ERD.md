# ERD — Sistem Informasi Pengelolaan UKS

Dokumen ini memuat rancangan relasi database dan beberapa cara mengubahnya menjadi **diagram tabel** (visual) untuk laporan KP.

Nama tabel dan kolom di sini **harus sama** dengan `sql/schema.sql`.

## 1. Ringkasan relasi

| Relasi | Kardinalitas | Keterangan |
|---|---|---|
| `siswa` → `layanan` | 1 : N | Satu siswa memiliki banyak catatan layanan |
| `pengguna` → `layanan` (`dicatat_oleh`) | 1 : N | Petugas yang mencatat layanan |
| `pengguna` → `layanan` (`diubah_oleh`) | 1 : N | Petugas yang terakhir mengubah catatan |
| `pengguna` → `layanan` (`void_oleh`) | 1 : N | Pengguna yang membatalkan catatan (Kepala UKS kapan saja; petugas sebelum pulang) |
| `pengguna` → `layanan` (`ditutup_oleh`) | 1 : N | Pengguna yang menutup kasus |
| `kategori_keluhan` → `layanan` | 1 : N | Kategori wajib untuk catatan baru/perbaikan; data lama boleh `NULL` |
| `layanan` ↔ `tindakan` | N : N | Lewat tabel `layanan_tindakan` |
| `layanan` ↔ `obat` | N : N | Lewat tabel `layanan_obat` (menyimpan `dosis`) |
| `layanan` ↔ `gejala` | N : N | Lewat tabel `layanan_gejala` (opsional, boleh lebih dari satu) |
| `layanan` → `layanan_peristiwa` | 1 : N | Jejak append-only: dibuat, status diubah, ditutup, dibuka kembali, dibatalkan |
| `pengguna` → `layanan_peristiwa` | 1 : N | Pengguna yang menulis peristiwa |
| `pengguna` → `presensi_kerja` (`pengguna_id`) | 1 : N | Presensi Kerja UKS, satu baris per pegawai per tanggal |
| `pengguna` → `presensi_kerja` (`kunci_dibuka_oleh`) | 1 : N | Kepala UKS yang membuka kunci pulang |
| `pengguna` → `laporan_harian` (`pengguna_id`) | 1 : N | Laporan Kerja Harian, satu baris per pegawai per tanggal |
| `pengguna` → `laporan_harian` (`dibuka_kembali_oleh`) | 1 : N | Kepala UKS yang membuka kembali laporan |
| `presensi_kerja` → `presensi_kerja_peristiwa` | 1 : N | Jejak append-only: datang, pulang, kunci, status hari |
| `laporan_harian` → `laporan_harian_peristiwa` | 1 : N | Jejak append-only: submit, buka kembali, kembali ke draf |
| `pengguna` → kedua tabel peristiwa (`oleh`) | 1 : N | Pelaku setiap peristiwa |

Semua foreign key memakai `ON DELETE RESTRICT`. `siswa.nisn` `UNIQUE` tetapi boleh `NULL` (untuk hasil entri cepat yang belum terverifikasi).

`layanan.kategori_keluhan_id` **tunggal**, bukan relasi banyak-ke-banyak. Satu kunjungan punya satu keluhan utama, supaya saat direkap satu kunjungan tidak terhitung dua kali. Teks asli keluhan tetap disimpan di `layanan.keluhan`; kategori hanya menambah kunci pengelompokan agar "Sakit perut", "Nyeri perut", dan "Mual" bisa dihitung sebagai satu kelompok.

**Gejala terstruktur** ditambahkan sebagai relasi banyak-ke-banyak yang **opsional**: satu kunjungan boleh punya nol sampai banyak gejala, sedangkan kategori tetap tunggal. Ini memberi data mentah yang lebih kaya tanpa mengubah arti `kategori_keluhan_id`.

**Siklus kasus** disimpan pada `layanan` (`hasil_akhir`, `selesai_pada`, `ditutup_oleh`) dan `layanan_peristiwa`. Menutup kasus **tidak** mengubah `status` maupun `tanggal_layanan`; `status` tetap berarti tindak lanjut saat layanan dicatat. `hasil_akhir` bukan diagnosis. Peristiwa ditulis otomatis oleh aplikasi dan tidak pernah diubah/dihapus (append-only); data lama tidak di-backfill, timeline-nya dibentuk virtual dari `layanan.created_at`.

**Presensi Kerja UKS dan Laporan Kerja Harian** (migrasi `004`) adalah kontrol SOP pelaporan, bukan sistem kepegawaian. `presensi_kerja` dan `laporan_harian` masing-masing unik per `(pengguna_id, tanggal)`. Pulang hanya boleh tercatat bila laporan hari itu `submitted`, kecuali `kunci_digunakan_pada` masih kosong dan `kunci_dibuka_oleh` terisi; kunci habis sekali pakai setelah pulang. `laporan_harian.jumlah_layanan` adalah **salinan saat submit**, dihitung dari `layanan` (`void = 0`), bukan angka yang dihitung ulang otomatis. Kolom `pengguna.shift_mulai`/`shift_selesai` sengaja nullable: selama belum diatur, penanda `terlambat`/`pulang_awal` tidak dihitung.

Kedua tabel peristiwa bersifat **append-only** seperti `layanan_peristiwa`: aplikasi hanya menambah baris. Mereka menyimpan alasan pembukaan kunci, pembukaan kembali laporan, pulang awal, dan perubahan status hari — termasuk setelah kunci terpakai atau status laporan berubah, sehingga jejak lama tidak ikut hilang.

## 2. Mermaid — tampil langsung di Markdown

Diagram di bawah ini dirender otomatis di editor yang mendukung Mermaid (mis. VS Code dengan ekstensi, GitHub, Typora, Notion).

```mermaid
erDiagram
    PENGGUNA ||--o{ LAYANAN : "mencatat / mengubah / membatalkan"
    PENGGUNA |o--o{ LAYANAN : "menutup kasus"
    SISWA    ||--o{ LAYANAN : "memiliki"
    LAYANAN  ||--o{ LAYANAN_TINDAKAN : "mencakup"
    TINDAKAN ||--o{ LAYANAN_TINDAKAN : "dipakai"
    LAYANAN  ||--o{ LAYANAN_OBAT : "memberi"
    OBAT     ||--o{ LAYANAN_OBAT : "diberikan"
    KATEGORI_KELUHAN |o--o{ LAYANAN : "mengelompokkan"
    LAYANAN  ||--o{ LAYANAN_GEJALA : "memiliki"
    GEJALA   ||--o{ LAYANAN_GEJALA : "dipakai"
    LAYANAN  ||--o{ LAYANAN_PERISTIWA : "mencatat peristiwa"
    PENGGUNA ||--o{ LAYANAN_PERISTIWA : "menulis"
    PENGGUNA ||--o{ PRESENSI_KERJA : "presensi harian"
    PENGGUNA |o--o{ PRESENSI_KERJA : "membuka kunci"
    PENGGUNA ||--o{ LAPORAN_HARIAN : "menyusun laporan"
    PENGGUNA |o--o{ LAPORAN_HARIAN : "membuka kembali"
    PRESENSI_KERJA ||--o{ PRESENSI_KERJA_PERISTIWA : "mencatat peristiwa"
    LAPORAN_HARIAN ||--o{ LAPORAN_HARIAN_PERISTIWA : "mencatat peristiwa"
    PENGGUNA ||--o{ PRESENSI_KERJA_PERISTIWA : "menulis"
    PENGGUNA ||--o{ LAPORAN_HARIAN_PERISTIWA : "menulis"

    PENGGUNA {
        int      id PK
        varchar  nama
        varchar  username UK
        varchar  password_hash
        enum     role "kepala_uks | petugas_uks"
        tinyint  aktif
        tinyint  harus_ganti_sandi "wajib ganti sandi saat masuk"
        time     shift_mulai "NULL bila belum diatur"
        time     shift_selesai "NULL bila belum diatur"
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
        enum     status "di_uks | di_kamar | dirujuk; tindak lanjut saat dicatat"
        text     keterangan_tindak_lanjut "NULL"
        enum     hasil_akhir "tuntas | membaik | dirujuk | lainnya; NULL bila belum ditutup"
        datetime selesai_pada "NULL bila kasus masih terbuka"
        int      ditutup_oleh FK "NULL bila belum ditutup"
        int      dicatat_oleh FK
        int      diubah_oleh FK "NULL"
        tinyint  void "1 = dibatalkan, bukan dihapus"
        text     alasan_void "NULL"
        int      void_oleh FK "NULL; Kepala kapan saja, petugas sebelum pulang"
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

    GEJALA {
        int      id PK
        varchar  nama UK
        tinyint  aktif
        datetime created_at
    }

    LAYANAN_GEJALA {
        int layanan_id PK, FK
        int gejala_id PK, FK
    }

    LAYANAN_PERISTIWA {
        bigint   id PK
        int      layanan_id FK
        enum     jenis "dibuat | status_diubah | selesai | dibuka_kembali | dibatalkan"
        enum     dari_status "NULL bila tidak relevan"
        enum     ke_status "NULL bila tidak relevan"
        varchar  keterangan "NULL"
        int      dicatat_oleh FK
        datetime terjadi_pada
        datetime created_at
    }

    PRESENSI_KERJA {
        int      id PK
        int      pengguna_id FK
        date     tanggal "unik dengan pengguna_id"
        enum     status_hari "bertugas | tidak_bertugas"
        varchar  keterangan_tidak_bertugas "NULL"
        datetime jam_datang "NULL"
        datetime jam_pulang "NULL"
        tinyint  terlambat "hanya dihitung bila shift diatur"
        tinyint  pulang_awal "hanya dihitung bila shift diatur"
        varchar  alasan_pulang_awal "NULL, wajib bila pulang_awal = 1"
        int      kunci_dibuka_oleh FK "NULL"
        datetime kunci_dibuka_pada "NULL"
        varchar  alasan_buka_kunci "NULL"
        datetime kunci_digunakan_pada "NULL, kunci sekali pakai"
        datetime created_at
        datetime updated_at
    }

    LAPORAN_HARIAN {
        int      id PK
        int      pengguna_id FK
        date     tanggal "unik dengan pengguna_id"
        enum     status "draf | submitted"
        tinyint  nihil "konfirmasi eksplisit bila tanpa kunjungan"
        int      jumlah_layanan "salinan saat submit, bukan hitungan ulang"
        text     catatan "NULL"
        datetime submitted_at "NULL"
        int      dibuka_kembali_oleh FK "NULL"
        datetime dibuka_kembali_pada "NULL"
        varchar  alasan_dibuka_kembali "NULL"
        datetime created_at
        datetime updated_at
    }

    PRESENSI_KERJA_PERISTIWA {
        bigint   id PK
        int      presensi_id FK
        enum     jenis "datang | pulang | kunci_dibuka | kunci_digunakan | tidak_bertugas | bertugas_kembali"
        int      oleh FK
        varchar  alasan "NULL"
        datetime terjadi_pada
        datetime created_at
    }

    LAPORAN_HARIAN_PERISTIWA {
        bigint   id PK
        int      laporan_id FK
        enum     jenis "disubmit | dibuka_kembali | dikembali_draf"
        int      oleh FK
        varchar  alasan "NULL"
        datetime terjadi_pada
        datetime created_at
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
  shift_mulai   varchar  [null, note: 'HH:MM:SS; NULL bila belum diatur oleh Kepala UKS']
  shift_selesai varchar  [null, note: 'HH:MM:SS; NULL bila belum diatur oleh Kepala UKS']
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
  status                    varchar  [note: 'di_uks | di_kamar | dirujuk; tindak lanjut saat dicatat', default: 'di_uks']
  keterangan_tindak_lanjut  text     [null]
  hasil_akhir               varchar  [null, note: 'tuntas | membaik | dirujuk | lainnya; NULL bila kasus belum ditutup']
  selesai_pada              datetime [null, note: 'NULL bila kasus masih terbuka']
  ditutup_oleh              int      [ref: > pengguna.id, null, note: 'NULL bila belum ditutup']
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

Table gejala {
  id         int      [pk, increment]
  nama       varchar  [unique]
  aktif      tinyint  [default: 1, note: '0 = tidak dipakai untuk catatan baru, tetap tampil pada riwayat lama']
  created_at datetime
}

Table layanan_gejala {
  layanan_id int [ref: > layanan.id]
  gejala_id  int [ref: > gejala.id]
  indexes { (layanan_id, gejala_id) [pk] }
}

Table layanan_peristiwa {
  id            bigint   [pk, increment]
  layanan_id    int      [ref: > layanan.id]
  jenis         varchar  [note: 'dibuat | status_diubah | selesai | dibuka_kembali | dibatalkan']
  dari_status   varchar  [null, note: 'di_uks | di_kamar | dirujuk']
  ke_status     varchar  [null, note: 'di_uks | di_kamar | dirujuk']
  keterangan    varchar  [null]
  dicatat_oleh  int      [ref: > pengguna.id]
  terjadi_pada  datetime
  created_at    datetime
  indexes {
    (layanan_id, terjadi_pada) [name: 'idx_peristiwa_layanan']
    (jenis) [name: 'idx_peristiwa_jenis']
  }
}

Table presensi_kerja [note: 'Presensi Kerja UKS - kontrol SOP pelaporan'] {
  id                        int      [pk, increment]
  pengguna_id               int      [ref: > pengguna.id]
  tanggal                   date     [note: 'unik dengan pengguna_id']
  status_hari               varchar  [note: 'bertugas | tidak_bertugas', default: 'bertugas']
  keterangan_tidak_bertugas varchar  [null, note: 'wajib bila status_hari = tidak_bertugas']
  jam_datang                datetime [null]
  jam_pulang                datetime [null]
  terlambat                 tinyint  [default: 0, note: 'hanya dihitung bila shift diatur']
  pulang_awal               tinyint  [default: 0, note: 'hanya dihitung bila shift diatur']
  alasan_pulang_awal        varchar  [null, note: 'wajib bila pulang_awal = 1']
  kunci_dibuka_oleh         int      [ref: > pengguna.id, null]
  kunci_dibuka_pada         datetime [null]
  alasan_buka_kunci         varchar  [null, note: 'wajib saat Kepala UKS membuka kunci']
  kunci_digunakan_pada      datetime [null, note: 'kunci darurat sekali pakai']
  created_at                datetime
  updated_at                datetime
  indexes {
    (pengguna_id, tanggal) [name: 'uq_presensi_kerja_pengguna_tanggal', unique]
  }
}

Table laporan_harian [note: 'Laporan Kerja Harian; ringkasan dihitung dari layanan, bukan diketik ulang'] {
  id                    int      [pk, increment]
  pengguna_id           int      [ref: > pengguna.id]
  tanggal               date     [note: 'unik dengan pengguna_id']
  status                varchar  [note: 'draf | submitted', default: 'draf']
  nihil                 tinyint  [default: 0, note: 'konfirmasi eksplisit bila tanpa kunjungan']
  jumlah_layanan        int      [default: 0, note: 'salinan saat submit, BUKAN hitungan ulang otomatis']
  catatan               text     [null]
  submitted_at          datetime [null]
  dibuka_kembali_oleh   int      [ref: > pengguna.id, null]
  dibuka_kembali_pada   datetime [null]
  alasan_dibuka_kembali varchar  [null, note: 'wajib saat Kepala UKS membuka kembali']
  created_at            datetime
  updated_at            datetime
  indexes {
    (pengguna_id, tanggal) [name: 'uq_laporan_harian_pengguna_tanggal', unique]
  }
}

Table presensi_kerja_peristiwa [note: 'Jejak presensi append-only; tidak pernah diubah/dihapus'] {
  id           bigint   [pk, increment]
  presensi_id  int      [ref: > presensi_kerja.id]
  jenis        varchar  [note: 'datang | pulang | kunci_dibuka | kunci_digunakan | tidak_bertugas | bertugas_kembali']
  oleh         int      [ref: > pengguna.id]
  alasan       varchar  [null]
  terjadi_pada datetime
  created_at   datetime
}

Table laporan_harian_peristiwa [note: 'Jejak laporan append-only; tidak pernah diubah/dihapus'] {
  id           bigint   [pk, increment]
  laporan_id   int      [ref: > laporan_harian.id]
  jenis        varchar  [note: 'disubmit | dibuka_kembali | dikembali_draf']
  oleh         int      [ref: > pengguna.id]
  alasan       varchar  [null]
  terjadi_pada datetime
  created_at   datetime
}
```

## 4. MySQL Workbench — EER Diagram dari database sungguhan

Cara paling otentik untuk laporan KP (diagram dibuat dari database yang benar-benar jalan):

1. Buat database dari `sql/schema.sql` di MySQL/MariaDB (XAMPP/Laragon).
2. Buka **MySQL Workbench** → sambungkan ke server lokal.
3. Menu **Database → Reverse Engineer**.
4. Pilih schema `uks_kp` (proyek ini) → ikuti wizard sampai selesai.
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
- Penutupan kasus (`hasil_akhir`, `selesai_pada`, `ditutup_oleh`), tabel `layanan_peristiwa`, master `gejala`, dan relasi `layanan_gejala` ditambahkan lewat migrasi `003`. Migrasi tidak mengubah satu baris `layanan` pun: semua kolom baru nullable, dan data lama tidak di-backfill. Timeline data lama dibentuk virtual dari `layanan.created_at`.
- `hasil_akhir` **bukan diagnosis**. Artinya: `tuntas` = tertangani dan kembali beraktivitas, `membaik` = keluhan berkurang dan masih dipantau, `dirujuk` = diteruskan ke fasilitas/pihak lain, `lainnya` = penutupan lain. Menutup kasus tidak mengubah `status` maupun `tanggal_layanan`.
- `layanan_peristiwa` bersifat **append-only**: aplikasi hanya menambah baris, tidak pernah mengubah atau menghapusnya. Peristiwa ditulis otomatis, tanpa input manual dari petugas.
- `kelas_saat_itu` pada `layanan` adalah salinan kelas siswa **pada saat layanan dicatat**, sengaja diduplikasi dari `siswa.kelas`. Tanpanya, rekap "kunjungan per kelas" akan menampilkan kelas terkini dan jadi salah begitu ada kenaikan kelas. Baris lama diisi ulang satu kali lewat migrasi; baris baru diisi otomatis saat menyimpan dan **tidak pernah** diubah saat catatan diperbaiki, karena nilainya harus tetap menggambarkan keadaan saat layanan terjadi.
- Presensi kerja dan laporan harian ditambahkan lewat migrasi `004`. Kedua tabel induk unik per `(pengguna_id, tanggal)`; tidak ada hard delete, dan semua FK `ON DELETE RESTRICT`.
- `pengguna.shift_mulai`/`shift_selesai` sengaja dibiarkan `NULL` oleh migrasi. Bila belum diatur, `terlambat` dan `pulang_awal` tidak dihitung dan halaman `/kepatuhan` menampilkan peringatan. Jam mulai dan selesai wajib diisi berdua atau keduanya kosong.
- `presensi_kerja.kunci_digunakan_pada` menandai pemakaian kunci darurat yang **hanya sekali** untuk satu pegawai per tanggal. Kolom `kunci_dibuka_oleh`, `kunci_dibuka_pada`, dan `alasan_buka_kunci` sengaja tidak dikosongkan saat kunci habis dipakai, supaya jejak permanen.
- `laporan_harian.jumlah_layanan` adalah salinan saat submit, bukan angka yang dihitung ulang otomatis. Layanan baru/perbaikan/**void** petugas pada hari yang sama mengembalikan status ke `draf` hanya sebelum pulang tercatat; void oleh Kepala UKS tidak memicu draf. `Layanan::batalkan()` memanggil `LaporanHarian::setelahLayananDibatalkan()` di dalam transaksi yang sama, jadi aturan ini berlaku juga bila void dipanggil dari luar rute HTTP.
- Wewenang void mengikuti wewenang koreksi, dengan tambahan batas pulang: Kepala UKS kapan saja; petugas hanya catatannya sendiri, pada `tanggal_layanan` hari ini, dan sebelum `presensi_kerja.jam_pulang` tercatat. Alasan wajib (maksimal 255 karakter), dan peristiwa `dibatalkan` ditulis ke `layanan_peristiwa` tanpa mengubah `status` maupun `tanggal_layanan`. Tombol di riwayat siswa hanya kenyamanan; penolakan tetap dilakukan di model.
- `presensi_kerja_peristiwa` dan `laporan_harian_peristiwa` bersifat **append-only** seperti `layanan_peristiwa`: aplikasi hanya menambah baris, tidak pernah mengubah atau menghapusnya. Keduanya menyimpan alasan untuk setiap aksi sensitif (buka kunci, buka kembali laporan, pulang awal, tidak bertugas).
- Ini adalah kontrol SOP pelaporan, bukan sistem kepegawaian. Fingerprint, penggajian/penilaian kepegawaian, dan peringatan menjelang akhir hari berada di luar lingkup revisi.

## 7. Rekomendasi

- Untuk dokumen markdown/laporan digital: **Mermaid** (bagian 2).
- Untuk diagram visual cepat + ekspor: **dbdiagram.io** (bagian 3).
- Untuk bukti "database nyata" di lampiran KP: **MySQL Workbench EER** (bagian 4).
