# Diagram SI UKS - Semua Diagram

Dokumen ini menggabungkan seluruh kode diagram Mermaid untuk **Sistem Informasi UKS Kafila IIS**.
Nama tabel, kolom, rute, class, dan status mengikuti kode di repo ini.

Cara render, ekspor PNG/SVG/PDF, dan troubleshooting ada di [README.md](README.md).
Semua berkas `.mmd` sudah diuji parse dengan `@mermaid-js/mermaid-cli`.

## Daftar diagram

1. DFD Konteks (Level 0)
2. DFD Level 1
3. ERD
4. State Diagram - Siklus Catatan Layanan
5. State Diagram - Akun & Sesi
6. Use Case Diagram
7. Activity Diagram - Catat Layanan (1/2 dan 2/2)
8. Sequence Diagram - Catat Layanan
9. Class Diagram

---

## 1. DFD Konteks (Level 0)

**Berkas sumber:** `diagram/01-dfd-konteks.mmd`

Entitas luar hanya Petugas UKS dan Kepala UKS. Guru/wali tidak punya akun, jadi berada di luar batas sistem. Aliran revisi dosen mencakup datang/submit/pulang serta shift, buka kunci, dan daftar kepatuhan; WhatsApp bukan lagi kanal laporan.

```mermaid
%% DFD KONTEKS (LEVEL 0) - SI UKS Kafila IIS
%% Sumber kebenaran: PRD.md bagian 4-5 dan public/index.php
%% Entitas luar: Petugas UKS dan Kepala UKS. Guru/wali tidak punya akun,
%% sehingga tidak digambar sebagai entitas sistem.
%% Revisi dosen: presensi/laporan harian adalah kontrol SOP pelaporan,
%% bukan sistem kepegawaian. WhatsApp tidak lagi menjadi kanal laporan.

flowchart LR
    E1["Petugas UKS"]
    E2["Kepala UKS"]
    P0(("SI UKS"))

    E1 -->|"login, data siswa, catatan layanan,<br/>parameter laporan, datang/submit/pulang"| P0
    P0 -->|"sesi, daftar/riwayat siswa,<br/>konfirmasi simpan, rekap, status laporan harian"| E1

    E2 -->|"data akun, verifikasi siswa,<br/>void + alasan, data master, shift & buka kunci"| P0
    P0 -->|"kelola akun, antrean verifikasi,<br/>rekap, Excel/CSV, daftar kepatuhan + jejak"| E2

    classDef entitas fill:#e8f1fb,stroke:#2f5d8a,stroke-width:1.5px,color:#12324f
    classDef proses fill:#fff4e5,stroke:#b26a00,stroke-width:2px,color:#4a2b00
    class E1,E2 entitas
    class P0 proses
```

---

## 2. DFD Level 1

**Berkas sumber:** `diagram/01-dfd-level-1.mmd`

Delapan proses dan dua belas data store utama (dari 15 tabel produk). Proses 7.0 dan 8.0 adalah revisi dosen: Presensi Kerja/Laporan Harian serta Kepatuhan. Panah dua arah berarti baca/tulis; arah teks menjelaskan operasinya. Karena cukup lebar, cetak di A3 landscape atau jadikan lampiran lipat.

```mermaid
%% DFD LEVEL 1 - SI UKS Kafila IIS
%% Proses mengikuti modul nyata di public/index.php dan src/.
%% Data store mengikuti sql/schema.sql (15 tabel produk setelah revisi dosen;
%% 12 data store utama digambar; gejala, layanan_gejala, dan layanan_peristiwa
%% sengaja tidak digambar supaya diagram tetap terbaca).
%% Aliran "baca/tulis" digambar sebagai satu panah dua arah agar tidak
%% memenuhi bidang gambar; arah teks menjelaskan operasinya.

flowchart TB
    E1["Petugas UKS"]
    E2["Kepala UKS"]

    P1(("1.0<br/>Autentikasi<br/>& Akun"))
    P2(("2.0<br/>Kelola Siswa<br/>& Verifikasi"))
    P3(("3.0<br/>Catat, Perbaiki,<br/>& Void Layanan"))
    P4(("4.0<br/>Master Obat,<br/>Tindakan, Kategori"))
    P5(("5.0<br/>Dashboard<br/>& Analitik"))
    P6(("6.0<br/>Laporan<br/>& Ekspor"))
    P7(("7.0<br/>Presensi Kerja<br/>& Laporan Harian"))
    P8(("8.0<br/>Kepatuhan<br/>(Kepala UKS)"))

    subgraph DATA["Data Store"]
        direction TB
        D1[("D1 pengguna")]
        D2[("D2 siswa")]
        D3[("D3 layanan")]
        D4[("D4 layanan_obat")]
        D5[("D5 layanan_tindakan")]
        D6[("D6 obat")]
        D7[("D7 tindakan")]
        D8[("D8 kategori_keluhan")]
        D9[("D9 presensi_kerja")]
        D10[("D10 laporan_harian")]
        D11[("D11 presensi_kerja_peristiwa")]
        D12[("D12 laporan_harian_peristiwa")]
    end

    %% 1.0 Autentikasi & akun
    E1 <-->|"kredensial / sesi"| P1
    E2 -->|"data akun, reset sandi"| P1
    P1 <-->|"baca / tulis pengguna"| D1
    P1 -->|"hak akses sesuai peran"| E1
    P1 -->|"hak akses sesuai peran"| E2

    %% 2.0 Siswa
    E1 -->|"data siswa baru"| P2
    E2 -->|"koreksi data + verifikasi + NISN resmi"| P2
    P2 <-->|"baca / tulis siswa"| D2
    P2 -->|"daftar, detail, riwayat"| E1
    P2 -->|"antrean belum terverifikasi"| E2

    %% 3.0 Layanan
    E1 -->|"catatan layanan baru"| P3
    E2 -->|"koreksi lintas hari, void + alasan"| P3
    D2 -->|"siswa_id, kelas_saat_itu"| P3
    P3 <-->|"baca / tulis layanan"| D3
    P3 <-->|"baca / tulis relasi obat"| D4
    P3 <-->|"baca / tulis relasi tindakan"| D5
    D6 -->|"pilihan obat + dosis"| P3
    D7 -->|"pilihan tindakan"| P3
    D8 -->|"pilihan kategori keluhan"| P3
    P3 -->|"konfirmasi simpan / galat validasi"| E1
    P3 -->|"konfirmasi koreksi / void"| E2

    %% 4.0 Master
    E2 -->|"tambah / ubah / aktifkan"| P4
    P4 <-->|"baca / tulis obat"| D6
    P4 <-->|"baca / tulis tindakan"| D7
    P4 <-->|"baca / tulis kategori"| D8
    P4 -->|"daftar master untuk form"| E1

    %% 5.0 Dashboard & analitik
    E1 -->|"filter periode / kategori / kelas"| P5
    E2 -->|"filter periode / kategori / kelas"| P5
    D2 -->|"dimensi siswa & kelas"| P5
    D3 -->|"fakta kunjungan"| P5
    D4 -->|"pemakaian obat"| P5
    D5 -->|"pemakaian tindakan"| P5
    D6 -->|"dimensi obat"| P5
    D7 -->|"dimensi tindakan"| P5
    D8 -->|"dimensi kategori"| P5
    P5 -->|"KPI, tren, Pareto, grafik"| E1
    P5 -->|"KPI, tren, Pareto, grafik"| E2

    %% 6.0 Laporan & ekspor
    E1 -->|"parameter periode"| P6
    E2 -->|"parameter periode + permintaan unduh"| P6
    D2 -->|"identitas & kelas siswa"| P6
    D3 -->|"layanan sah + baris void untuk pembatalan"| P6
    D4 -->|"rincian obat"| P6
    D5 -->|"rincian tindakan"| P6
    D6 -->|"nama obat"| P6
    D7 -->|"nama tindakan"| P6
    D8 -->|"nama kategori keluhan"| P6
    P6 -->|"pratinjau laporan"| E1
    P6 -->|"rekap + Excel + CSV analitik"| E2

    %% 7.0 Presensi & laporan harian (kontrol SOP pelaporan)
    E1 -->|"datang, submit laporan, pulang"| P7
    D3 -->|"ringkasan layanan pegawai pada tanggal itu"| P7
    P7 <-->|"baca / tulis presensi"| D9
    P7 <-->|"baca / tulis laporan harian"| D10
    P7 -->|"tulis jejak datang/pulang/kunci"| D11
    P7 -->|"tulis jejak submit / kembali draf"| D12
    P7 -->|"status tiga langkah + pesan galat"| E1

    %% 8.0 Kepatuhan (Kepala UKS)
    E2 -->|"atur shift, tidak bertugas, buka kunci, buka laporan"| P8
    P8 <-->|"baca / tulis shift pegawai"| D1
    P8 <-->|"baca / tulis presensi"| D9
    P8 <-->|"baca / tulis laporan harian"| D10
    P8 -->|"tulis jejak + alasan wajib"| D11
    P8 -->|"tulis jejak + alasan wajib"| D12
    P8 -->|"daftar kepatuhan + penanda"| E2

    classDef entitas fill:#e8f1fb,stroke:#2f5d8a,stroke-width:1.5px,color:#12324f
    classDef proses fill:#fff4e5,stroke:#b26a00,stroke-width:2px,color:#4a2b00
    classDef store fill:#eaf7ee,stroke:#2e7d4f,stroke-width:1.5px,color:#123d27
    class E1,E2 entitas
    class P1,P2,P3,P4,P5,P6,P7,P8 proses
    class D1,D2,D3,D4,D5,D6,D7,D8,D9,D10,D11,D12 store
```

---

## 3. ERD

**Berkas sumber:** `diagram/02-erd.mmd`

15 tabel produk: 11 tabel lama + 4 tabel revisi dosen (`presensi_kerja`, `laporan_harian`, dan dua tabel peristiwa append-only). Tabel _seed_demo tidak digambar karena bukan skema produk. Aturan ON DELETE RESTRICT ada di sql/schema.sql. Versi DBML untuk dbdiagram.io ada di `diagram/02-erd.dbml` (lihat README bagian 6). Kolom shift pada `pengguna` dan empat tabel revisi dosen ditambahkan lewat `sql/migrasi/004-presensi-laporan-harian.sql`.

```mermaid
%% ERD - SI UKS Kafila IIS
%% Sumber kebenaran: sql/schema.sql
%% Semua foreign key ON DELETE RESTRICT dan ON UPDATE CASCADE.
%% Tabel _seed_demo sengaja tidak digambar karena bukan bagian skema produk;
%% tabel itu hanya dipakai tools/seed-demo.php untuk menandai data contoh.

erDiagram
    PENGGUNA ||--o{ LAYANAN : "dicatat_oleh"
    PENGGUNA |o--o{ LAYANAN : "diubah_oleh"
    PENGGUNA |o--o{ LAYANAN : "void_oleh"
    PENGGUNA |o--o{ LAYANAN : "ditutup_oleh"
    SISWA ||--o{ LAYANAN : "memiliki"
    KATEGORI_KELUHAN |o--o{ LAYANAN : "mengelompokkan"
    LAYANAN ||--o{ LAYANAN_TINDAKAN : "mencakup"
    TINDAKAN ||--o{ LAYANAN_TINDAKAN : "dipakai"
    LAYANAN ||--o{ LAYANAN_OBAT : "memberi"
    OBAT ||--o{ LAYANAN_OBAT : "diberikan"
    LAYANAN ||--o{ LAYANAN_GEJALA : "memiliki"
    GEJALA ||--o{ LAYANAN_GEJALA : "dipakai"
    LAYANAN ||--o{ LAYANAN_PERISTIWA : "mencatat peristiwa"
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
        tinyint  harus_ganti_sandi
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
        int      kategori_keluhan_id FK "wajib pada catatan baru; NULL untuk data lama"
        decimal  suhu "wajib 34.0-42.0 pada catatan baru; NULL untuk data lama"
        enum     status "di_uks | di_kamar | dirujuk"
        text     keterangan_tindak_lanjut "NULL"
        enum     hasil_akhir "tuntas | membaik | dirujuk | lainnya; NULL bila belum ditutup"
        datetime selesai_pada "NULL bila kasus masih terbuka"
        int      ditutup_oleh FK "NULL bila belum ditutup"
        int      dicatat_oleh FK
        int      diubah_oleh FK "NULL"
        tinyint  void "1 = dibatalkan, bukan dihapus"
        text     alasan_void "NULL"
        int      void_oleh FK "NULL"
        datetime void_pada "NULL"
        datetime created_at "kapan dicatat"
        datetime updated_at
    }

    OBAT {
        int      id PK
        varchar  nama UK
        varchar  dosis "NULL, dosis bawaan master"
        tinyint  aktif
        datetime created_at
    }

    TINDAKAN {
        int      id PK
        varchar  nama UK
        tinyint  aktif
        tinyint  wajib_obat "1 = mewajibkan minimal satu obat"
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

    LAYANAN_TINDAKAN {
        int layanan_id PK, FK
        int tindakan_id PK, FK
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
        varchar  alasan_pulang_awal "NULL"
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
        int      jumlah_layanan "salinan saat submit"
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

---

## 4. State Diagram - Siklus Catatan Layanan

**Berkas sumber:** `diagram/03-state-layanan.mmd`

Status di_uks/di_kamar/dirujuk adalah atribut lokasi, bukan state proses (PRD BR-02). Tidak ada hard delete (BR-04).

```mermaid
%% STATE DIAGRAM - siklus catatan layanan
%% Aturan bisnis: BR-02 (status = keadaan lokasi, bukan alur proses),
%% BR-04 (tanpa hard delete: catatan dibatalkan lewat void + alasan).
%% Status lokasi (di_uks / di_kamar / dirujuk) adalah ATRIBUT catatan,
%% bukan state proses. Perubahan status dilakukan lewat edit catatan yang sama.

stateDiagram-v2
    [*] --> Dicatat : simpan layanan baru

    Dicatat --> Diperbaiki : edit oleh pembuat pada hari yang sama
    Dicatat --> Diperbaiki : edit oleh Kepala UKS
    Diperbaiki --> Diperbaiki : edit ulang

    Dicatat --> Dibatalkan : void + alasan oleh Kepala UKS
    Diperbaiki --> Dibatalkan : void + alasan oleh Kepala UKS

    Dibatalkan --> [*]

    note right of Dicatat
        Field status berisi di_uks, di_kamar, atau dirujuk.
        Nilainya boleh diubah lewat edit, tanpa state baru.
    end note

    note right of Dibatalkan
        Baris tidak dihapus. void = 1, alasan_void, void_oleh,
        dan void_pada tetap tersimpan sebagai jejak audit.
    end note
```

---

## 5. State Diagram - Akun & Sesi

**Berkas sumber:** `diagram/03-state-akun-sesi.mmd`

Akun tidak pernah dihapus. Selama harus_ganti_sandi = 1, hanya halaman Akun, Ganti Sandi, dan Logout yang boleh dibuka.

```mermaid
%% STATE DIAGRAM - siklus akun dan sesi pengguna
%% Sumber: src/Auth.php, src/Akun.php, public/index.php (penjaga sesi).
%% Akun tidak pernah dihapus; hanya diaktifkan/dinonaktifkan (aktif = 0/1).

stateDiagram-v2
    [*] --> WajibGantiSandi : akun dibuat / sandi direset

    state "Wajib ganti sandi" as WajibGantiSandi
    state "Aktif" as Aktif
    state "Nonaktif" as Nonaktif
    state "Belum masuk" as BelumMasuk

    WajibGantiSandi --> Aktif : ganti sandi berhasil
    WajibGantiSandi --> BelumMasuk : keluar tanpa mengganti sandi

    BelumMasuk --> Aktif : login, sandi sudah diganti
    BelumMasuk --> WajibGantiSandi : login saat harus_ganti_sandi = 1

    Aktif --> BelumMasuk : logout / idle 30 menit
    Aktif --> WajibGantiSandi : Kepala UKS mereset sandi
    Aktif --> Nonaktif : Kepala UKS menonaktifkan

    Nonaktif --> Aktif : Kepala UKS mengaktifkan

    note right of WajibGantiSandi
        Selama harus_ganti_sandi = 1, hanya /akun, /akun/sandi,
        dan /logout yang boleh dibuka.
    end note

    note right of Nonaktif
        Login ditolak. Sesi yang masih berjalan juga ditolak
        pada permintaan berikutnya. Baris akun tetap ada.
    end note
```

---

## 6. Use Case Diagram

**Berkas sumber:** `diagram/04-use-case.mmd`

Mermaid tidak punya notasi resmi UML use case; diagram ini memakai aktor, batas sistem, dan elips. Kepala UKS mewarisi kemampuan Petugas UKS, **kecuali** presensi dan laporan harian petugas (UC20/UC21): Kepala UKS dikecualikan dari keduanya dan sebaliknya mengelola kepatuhan (UC22). Perbaiki Layanan untuk Petugas hanya catatan sendiri di hari yang sama; Kepala UKS dapat mengoreksi semua catatan. Lihat Master terbuka untuk kedua peran, tetapi mutasi master hanya untuk Kepala UKS. Tidak ada use case WhatsApp — fitur itu dihapus pada revisi dosen.

```mermaid
%% USE CASE DIAGRAM - SI UKS Kafila IIS
%% Mermaid tidak punya notasi resmi UML use case; diagram ini memakai
%% flowchart dengan aktor (stadium), batas sistem (subgraph), dan use case
%% (lingkaran/elips). Arti panah:
%%   ---        asosiasi aktor dengan use case
%%   -.->       include / extend
%%   mewarisi   Kepala UKS dapat melakukan semua use case Petugas UKS,
%%              KECUALI presensi dan laporan harian petugas (UC20/UC21).
%% Fitur WhatsApp dihapus; tidak ada use case chat.

flowchart LR
    P(["Petugas UKS"])
    K(["Kepala UKS"])

    K -.->|"mewarisi"| P

    subgraph SISTEM["SI UKS"]
        direction TB

        subgraph AKUN["Akun & Akses"]
            direction TB
            UC01((Masuk))
            UC02((Keluar))
            UC03((Ganti Sandi))
            UC18((Kelola Akun))
        end

        subgraph SISWA["Data Siswa"]
            direction TB
            UC04((Cari Siswa))
            UC05((Tambah Siswa))
            UC06((Verifikasi Siswa))
            UC07((Lihat Riwayat))
        end

        subgraph PELAYANAN["Pelayanan UKS"]
            direction TB
            UC08((Catat Layanan))
            UC09((Perbaiki Layanan))
            UC10((Void Layanan))
            UC17((Tambah Cepat Master))
        end

        subgraph KENDALI["Presensi & Kepatuhan (revisi dosen)"]
            direction TB
            UC20((Catat Presensi Datang/Pulang))
            UC21((Submit Laporan Harian))
            UC22((Kelola Kepatuhan))
        end

        subgraph LAPORAN["Dashboard, Master & Laporan"]
            direction TB
            UC11((Lihat Dashboard))
            UC12((Lihat Analitik))
            UC13((Lihat Laporan))
            UC14((Ekspor Excel))
            UC15((Ekspor CSV))
            UC16((Kelola Master))
            UC19((Lihat Master))
        end
    end

    %% Petugas UKS
    P --- UC01
    P --- UC02
    P --- UC03
    P --- UC04
    P --- UC05
    P --- UC07
    P --- UC08
    P --- UC09
    P --- UC11
    P --- UC12
    P --- UC13
    P --- UC17
    P --- UC19
    P --- UC20
    P --- UC21

    %% Kepala UKS: tambahan di luar kemampuan Petugas
    K --- UC06
    K --- UC10
    K --- UC14
    K --- UC15
    K --- UC16
    K --- UC18
    K --- UC22

    %% Relasi include / extend
    UC08 -.->|"«include»"| UC04
    UC17 -.->|"«extend»"| UC08
    UC14 -.->|"«extend»"| UC13
    UC15 -.->|"«extend»"| UC13
    UC20 -.->|"«include»"| UC21
    UC22 -.->|"«extend»"| UC20

    classDef aktor fill:#e8f1fb,stroke:#2f5d8a,stroke-width:1.5px,color:#12324f
    classDef usecase fill:#fff4e5,stroke:#b26a00,stroke-width:1.5px,color:#4a2b00
    class P,K aktor
    class UC01,UC02,UC03,UC04,UC05,UC06,UC07,UC08,UC09,UC10,UC11,UC12,UC13,UC14,UC15,UC16,UC17,UC18,UC19,UC20,UC21,UC22 usecase
```

---

## 7a. Activity Diagram - Catat Layanan (1/2)

**Berkas sumber:** `diagram/05-activity-catat-layanan-1.mmd`

Bagian pertama: login, pilih siswa, tambah cepat bila siswa belum ada, lalu isi form layanan. Alur berakhir di simpul "Lanjut ke bagian 2".

```mermaid
%% ACTIVITY DIAGRAM 1/2 - Catat Layanan: pilih siswa & isi form
%% Sumber: public/index.php rute GET /layanan/baru dan /layanan/cepat,
%% src/Siswa.php, src/Auth.php.
%% Diagram dipecah dua bagian supaya bisa dicetak berdampingan di A4.
%% Warna: biru = Petugas UKS, oranye = keputusan sistem, hijau = basis data.

flowchart TD
    A([Mulai]) --> B[Login]
    B --> C[Pilih menu Catat Layanan]
    C --> D[Cari / pilih siswa]
    D --> E{Siswa ditemukan?}
    E -- tidak --> F[Tambah cepat:<br/>nama + kelas]
    F --> G[(Simpan siswa<br/>terverifikasi = 0)]
    G --> H[Isi form layanan:<br/>tanggal, suhu, kategori,<br/>status, tindakan, obat]
    E -- ya --> H
    H --> I[Klik Simpan]
    I --> J([Lanjut ke bagian 2])

    classDef petugas fill:#e8f1fb,stroke:#2f5d8a,stroke-width:1.5px,color:#12324f
    classDef keputusan fill:#fff4e5,stroke:#b26a00,stroke-width:1.5px,color:#4a2b00
    classDef db fill:#eaf7ee,stroke:#2e7d4f,stroke-width:1.5px,color:#123d27
    classDef mulai fill:#e8f1fb,stroke:#2f5d8a,stroke-width:2px,color:#12324f
    class A,J mulai
    class B,C,D,F,H,I petugas
    class E keputusan
    class G db
```

---

## 7b. Activity Diagram - Catat Layanan (2/2)

**Berkas sumber:** `diagram/05-activity-catat-layanan-2.mmd`

Bagian kedua: validasi CSRF dan validasi server, simpan dalam transaksi, lalu commit atau rollback. Jalur galat mengembalikan pengguna ke form. Cetak 1/2 dan 2/2 di halaman terpisah agar teks tetap terbaca.

```mermaid
%% ACTIVITY DIAGRAM 2/2 - Catat Layanan: validasi & simpan
%% Sumber: public/index.php baris 912-936, src/Layanan.php simpan().
%% Diagram dipecah dua bagian supaya bisa dicetak di halaman terpisah.
%% Warna: oranye = sistem PHP, hijau = basis data, merah = jalur galat.

flowchart TD
    A([Dari bagian 1]) --> B{Token CSRF<br/>valid?}
    B -- tidak --> C[Tampilkan pesan galat<br/>dan muat ulang form]
    B -- ya --> D{Validasi server valid?<br/>termasuk obat wajib<br/>bila tindakan Obat}
    D -- tidak --> C
    D -- ya --> F[(Simpan dalam transaksi:<br/>layanan + layanan_obat<br/>+ layanan_tindakan)]
    F --> G{Commit<br/>berhasil?}
    G -- gagal --> H[Rollback transaksi]
    H --> C
    G -- sukses --> I[Flash sukses + redirect<br/>ke detail siswa]
    I --> J([Selesai])

    classDef sistem fill:#fff4e5,stroke:#b26a00,stroke-width:1.5px,color:#4a2b00
    classDef db fill:#eaf7ee,stroke:#2e7d4f,stroke-width:1.5px,color:#123d27
    classDef galat fill:#fdecec,stroke:#b03a3a,stroke-width:1.5px,color:#5a1717
    classDef mulai fill:#e8f1fb,stroke:#2f5d8a,stroke-width:2px,color:#12324f
    class A,J mulai
    class B,D,G,I sistem
    class F db
    class C,H galat
```

---

## 8. Sequence Diagram - Catat Layanan

**Berkas sumber:** `diagram/06-sequence-catat-layanan.mmd`

Menampilkan jalur sukses, sesi tidak valid, CSRF gagal, dan validasi server gagal. Nama method mengikuti src/Layanan.php.

```mermaid
%% SEQUENCE DIAGRAM - Catat Layanan
%% Sumber: public/index.php baris 912-936, src/Layanan.php simpan/validasi,
%% src/Auth.php, src/Database.php.
%% Diagram ini menunjukkan jalur sukses dan dua jalur gagal yang nyata:
%% token CSRF tidak valid dan validasi server gagal.

sequenceDiagram
    autonumber
    actor P as Petugas UKS
    participant B as Browser
    participant I as public/index.php
    participant A as Auth
    participant L as Layanan
    participant D as Database
    participant M as MySQL

    P->>B: Isi form catat layanan
    B->>I: POST /layanan/baru + token CSRF
    I->>A: status()
    A->>D: pdo()
    D->>M: SELECT pengguna WHERE id = ?
    M-->>D: baris pengguna
    D-->>A: status akun
    A-->>I: sesi valid

    alt Sesi tidak valid atau wajib ganti sandi
        I-->>B: redirect /login atau /akun?wajib=1
    else Sesi valid
        I->>I: csrf_verify()
        alt Token CSRF tidak valid
            I-->>B: flash galat + redirect /layanan/baru
        else Token valid
            I->>L: rapikan($_POST)
            L-->>I: array bersih
            I->>L: validasi(bersih)
            L->>D: pdo()
            D->>M: SELECT siswa, obat, tindakan, kategori
            M-->>D: baris referensi
            D-->>L: data
            L-->>I: daftar galat

            alt Ada galat validasi
                I-->>B: render form + pesan galat
            else Valid
                I->>L: simpan(bersih, id_pengguna)
                L->>D: beginTransaction()
                L->>M: INSERT layanan (kelas_saat_itu via subquery)
                M-->>L: lastInsertId
                L->>M: INSERT layanan_obat / layanan_tindakan
                L->>D: commit()
                L-->>I: id layanan
                I-->>B: flash sukses + redirect /siswa/id

                B->>I: GET /siswa/id
                I->>D: Siswa::detail + Siswa::riwayat
                D->>M: SELECT siswa + layanan
                M-->>D: data
                D-->>I: data
                I-->>B: HTML detail + riwayat
            end
        end
    end

    Note over I,L: Validasi dan otorisasi dilakukan di server,<br/>bukan hanya di form.
```

---

## 9. Class Diagram

**Berkas sumber:** `diagram/07-class.mmd`

Class layanan adalah class PHP sungguhan. Class bertanda entity adalah representasi baris tabel (dikembalikan sebagai array, bukan objek ORM), sehingga diberi akhiran Data. Revisi dosen menambah `Presensi` dan `LaporanHarian` serta menghapus `LaporanWhatsApp`; `Layanan` memanggil `LaporanHarian` lewat hook di dalam transaksi.

```mermaid
%% CLASS DIAGRAM - SI UKS Kafila IIS
%% Sumber: src/*.php dan public/index.php.
%% Kelas layanan (Auth, Akun, Siswa, dst.) adalah class PHP sungguhan.
%% Kelas <<entity>> adalah representasi baris tabel; di aplikasi ini data
%% dikembalikan sebagai array, bukan objek ORM. Nama diberi akhiran Data
%% supaya tidak bentrok dengan class layanan bernama sama.

classDiagram
    direction LR

    class IndexPhp {
        <<front controller>>
    }

    class Database {
        +pdo() PDO
    }

    class Auth {
        +attempt(username, password) bool
        +user() array
        +id() int
        +check() bool
        +status() array
        +isKepala() bool
        +roleLabel(role) string
        +logout() void
    }

    class Akun {
        +daftar() array
        +ringkasan() array
        +cari(id) array
        +ubahSandiSendiri(id, lama, baru, ulangi) void
        +resetSandi(id, baru, ulangi) void
        +tambah(nama, username, role, sandi, ulangi) int
        +setAktif(id, aktif, olehId) void
    }

    class Siswa {
        +daftar(filter, halaman) array
        +detail(id) array
        +riwayat(siswaId) array
        +kelasTersedia() array
        +ringkasan() array
        +tambah(data) int
        +perbarui(id, data) void
        +verifikasi(id, nisn) void
        +ubahStatus(id, status) void
        +rapikan(input) array
        +validasi(bersih, idKecuali) array
        +galatNisn(nisn, idKecuali) string
        +nisnDipakaiOleh(nisn, idKecuali) array
        +kandidatDuplikat(nama, idKecuali) array
        +statusLabel(status) string
    }

    class Layanan {
        +masterObat(hanyaAktif) array
        +masterTindakan(hanyaAktif) array
        +masterKategori(hanyaAktif) array
        +detail(id) array
        +obatCatatan(layananId) array
        +tindakanCatatan(layananId) array
        +bolehUbah(layanan, penggunaId, kepala) bool
        +alasanTidakBolehUbah(layanan, penggunaId, kepala) string
        +rapikan(input) array
        +validasi(bersih, periksaSiswa) array
        +simpan(bersih, oleh) int
        +perbarui(id, bersih, oleh) void
        +batalkan(id, oleh, alasan) void
        +tambahCepat(jenis, nama, dosis) array
    }

    class Master {
        +jenisValid(jenis) bool
        +label(jenis) string
        +labelTunggal(jenis) string
        +punyaDosis(jenis) bool
        +daftar(jenis) array
        +ringkasan(jenis) array
        +cari(jenis, id) array
        +tambah(jenis, nama, dosis) int
        +ubah(jenis, id, nama, dosis) void
        +setAktif(jenis, id, aktif) void
    }

    class Laporan {
        +periode(awal, akhir) array
        +ringkasPeriode(awal, akhir) array
        +rekapKategori(awal, akhir) array
        +tahunTersedia() array
        +rekapBulanan(awal, akhir) array
    }

    class Presensi {
        +shift(penggunaId) array
        +aturShift(penggunaId, mulai, selesai, kepalaId) void
        +data(penggunaId, tanggal) array
        +statusHari(penggunaId, tanggal) array
        +datang(penggunaId, tanggal, jam) void
        +pulang(penggunaId, tanggal, alasanPulangAwal, jam) void
        +bukaKunci(presensiId, kepalaId, alasan) void
        +tandaiTidakBertugas(presensiId, kepalaId, keterangan) void
        +tandaiBertugasKembali(presensiId, kepalaId, alasan) void
        +daftarKepatuhan(tanggal) array
        +peristiwa(presensiId) array
        +ambilAtauBuat(penggunaId, tanggal) array
    }

    class LaporanHarian {
        +data(penggunaId, tanggal) array
        +status(penggunaId, tanggal) string
        +ringkasan(penggunaId, tanggal) array
        +submit(penggunaId, tanggal, nihil, catatan) void
        +bukaKembali(laporanId, kepalaId, alasan) void
        +setelahLayananBaru(penggunaId, tanggal, oleh) void
        +setelahLayananDiubah(penggunaId, tanggalLama, tanggalBaru, oleh) void
        +peristiwa(laporanId) array
    }

    class Ekspor {
        +excelPeriode(data, periode) string
        +zipAnalitik(data, periode) string
        +zipStarSchema(data, periode) string
        +csvPembatalan(data) string
        +kamus(periode) string
        +csvLayanan(data) string
        +csvObat(data) string
        +csvTindakan(data) string
        +kirim(namaBerkas, isi, tipe) never
        +judul(periode) string
    }

    class Analitik {
        +periode(jenis, nilai) array
        +opsiPeriode(periode) array
        +all(jenis, nilai, filters) array
        +filterOptions() array
    }

    class Dashboard {
        +all() array
    }

    class Chart {
        +bars(series, average, steps) string
        +columns(series, average, steps, judul) string
    }

    class Xlsx {
        +readSheets(path) array
    }

    class SiswaImport {
        +extract(sheets) array
        +save(records, dryRun) array
    }

    class Icons {
        +render(name, class) string
        +has(name) bool
    }

    class Pengguna {
        <<entity>>
        +int id
        +string nama
        +string username
        +string role
        +bool aktif
        +bool harus_ganti_sandi
        +time shift_mulai
        +time shift_selesai
    }

    class SiswaData {
        <<entity>>
        +int id
        +string nisn
        +string nama
        +string kelas
        +string status
        +bool terverifikasi
    }

    class LayananData {
        <<entity>>
        +int id
        +int siswa_id
        +date tanggal_layanan
        +string kelas_saat_itu
        +string keluhan
        +int kategori_keluhan_id
        +decimal suhu
        +string status
        +string keterangan_tindak_lanjut
        +int dicatat_oleh
        +int diubah_oleh
        +bool void
    }

    class ObatData {
        <<entity>>
        +int id
        +string nama
        +string dosis
        +bool aktif
    }

    class TindakanData {
        <<entity>>
        +int id
        +string nama
        +bool aktif
    }

    class KategoriKeluhanData {
        <<entity>>
        +int id
        +string nama
        +bool aktif
    }

    class LayananObat {
        <<entity>>
        +int layanan_id
        +int obat_id
        +string dosis
    }

    class LayananTindakan {
        <<entity>>
        +int layanan_id
        +int tindakan_id
    }

    class PresensiData {
        <<entity>>
        +int id
        +int pengguna_id
        +date tanggal
        +string status_hari
        +datetime jam_datang
        +datetime jam_pulang
        +bool terlambat
        +bool pulang_awal
        +datetime kunci_digunakan_pada
    }

    class LaporanHarianData {
        <<entity>>
        +int id
        +int pengguna_id
        +date tanggal
        +string status
        +bool nihil
        +int jumlah_layanan
        +datetime submitted_at
    }

    class PresensiPeristiwa {
        <<entity>>
        +bigint id
        +int presensi_id
        +string jenis
        +int oleh
        +string alasan
        +datetime terjadi_pada
    }

    class LaporanPeristiwa {
        <<entity>>
        +bigint id
        +int laporan_id
        +string jenis
        +int oleh
        +string alasan
        +datetime terjadi_pada
    }

    %% Front controller memakai kelas layanan
    IndexPhp ..> Auth
    IndexPhp ..> Akun
    IndexPhp ..> Siswa
    IndexPhp ..> Layanan
    IndexPhp ..> Master
    IndexPhp ..> Laporan
    IndexPhp ..> Presensi
    IndexPhp ..> LaporanHarian
    IndexPhp ..> Ekspor
    IndexPhp ..> Analitik
    IndexPhp ..> Dashboard
    IndexPhp ..> Chart
    IndexPhp ..> Icons

    %% Ketergantungan ke lapisan database
    Auth ..> Database
    Akun ..> Database
    Siswa ..> Database
    Layanan ..> Database
    Master ..> Database
    Laporan ..> Database
    Presensi ..> Database
    LaporanHarian ..> Database
    Layanan ..> LaporanHarian : "hook draf saat layanan berubah"
    Analitik ..> Database
    Dashboard ..> Database
    SiswaImport ..> Database
    SiswaImport ..> Xlsx

    %% Relasi data (kardinalitas mengikuti sql/schema.sql)
    Pengguna "1" --> "0..*" LayananData : dicatat_oleh
    Pengguna "0..1" --> "0..*" LayananData : diubah_oleh
    Pengguna "0..1" --> "0..*" LayananData : void_oleh
    SiswaData "1" --> "0..*" LayananData : memiliki
    KategoriKeluhanData "0..1" --> "0..*" LayananData : mengelompokkan

    LayananData "1" --> "0..*" LayananObat : memberi
    ObatData "1" --> "0..*" LayananObat : diberikan
    LayananData "1" --> "0..*" LayananTindakan : mencakup
    TindakanData "1" --> "0..*" LayananTindakan : dipakai
    Pengguna "1" --> "0..*" PresensiData : "presensi harian"
    Pengguna "1" --> "0..*" LaporanHarianData : "laporan harian"
    PresensiData "1" --> "0..*" PresensiPeristiwa : "mencatat peristiwa"
    LaporanHarianData "1" --> "0..*" LaporanPeristiwa : "mencatat peristiwa"

    note for IndexPhp "public/index.php: rute, CSRF, otorisasi, PRG. Prosedural, bukan class."
    note for Layanan "Konstanta STATUS, SUHU_MIN, SUHU_MAX, JENIS_CEPAT. Semua method static."
    note for Presensi "Kontrol SOP pelaporan. Baca status dari laporan_harian di dalam transaksi; shift NULL menonaktifkan penanda keterlambatan."
    note for LaporanHarian "Ringkasan dihitung dari layanan; jumlah_layanan disalin saat submit. Tidak ada LaporanWhatsApp lagi."
    note for Akun "Konstanta SANDI_MIN, SANDI_MAX, SANDI_BAWAAN, ROLE."
    note for Siswa "Konstanta PER_HALAMAN dan STATUS."
    note for Master "Konstanta JENIS berisi obat, tindakan, kategori."
    note for LayananData "Baris tabel layanan dikembalikan sebagai array, bukan objek."
    note for Ekspor "Menghasilkan string berkas; pengiriman HTTP lewat method kirim()."
    note for SiswaImport "Dipakai tools/impor-siswa.php, bukan rute web harian."
    note for Chart "Helper SVG; dipanggil dari template, bukan dari controller."
```

---

## Catatan konsistensi

- Sumber data: `sql/schema.sql` (tabel/kolom), `src/*.php` (class/method), `public/index.php` (rute/alur), `PRD.md` (aktor/aturan bisnis).
- Status layanan `di_uks`, `di_kamar`, `dirujuk` adalah atribut, bukan alur proses (BR-02).
- Semua foreign key memakai `ON DELETE RESTRICT`; penghapusan data pelayanan tidak tersedia.
- Use case dan activity adalah pendekatan Mermaid, bukan notasi UML ketat. Activity dipecah dua bagian agar terbaca saat dicetak. Penjelasan ada di README bagian 10.
- ERD punya dua bentuk: `02-erd.mmd` (Mermaid, untuk Markdown) dan `02-erd.dbml` (dbdiagram.io). Keduanya mengikuti `sql/schema.sql`.
- Jika skema berubah, perbarui ERD dan bagian entity pada class diagram lebih dulu, lalu diagram alur.
- Revisi dosen: empat tabel baru dari migrasi `004` sudah masuk ERD, use case UC20–UC22, dan class `Presensi`/`LaporanHarian`. Fitur WhatsApp tidak lagi digambar di diagram mana pun.
- Presensi Kerja UKS adalah kontrol SOP pelaporan. Identitas presensi/laporan berasal dari sesi, bukan POST.
