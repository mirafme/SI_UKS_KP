<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Konfigurasi Aplikasi SI UKS
|--------------------------------------------------------------------------
| Sumber tunggal untuk identitas aplikasi. Untuk pengembangan lokal.
| Nilai koneksi database akan ditambahkan pada tahap backend.
*/

return [
    'app_name'      => 'SI UKS',
    'app_full_name' => 'Sistem Informasi Unit Kesehatan Sekolah',
    'school_name'   => 'Kafila IIS',
    'app_version'   => '1.0',
    'author'        => 'Helmi Rafif',
    'author_credit' => 'Dirancang oleh',
    'timezone'      => 'Asia/Jakarta',

    /*
     | Mode pengembang. false = galat PHP disembunyikan dari layar dan hanya
     | dicatat ke log server (wajib untuk pemakaian sehari-hari). Setel true
     | hanya saat sedang menelusuri masalah di komputer pengembang.
     */
    'debug'         => false,

    /*
     | Tanggal mulai data digital. Dipakai untuk label
     | "Data digital tersedia sejak ..." pada laporan.
     */
    'digital_start_date' => '2026-10-15',

    /*
     | Jendela pembanding kunjungan pada Dashboard, dalam hari kalender.
     |
     | Dipakai untuk DUA hal sekaligus supaya bisa diverifikasi silang:
     |   * panjang jendela grafik "Kunjungan N Hari Terakhir";
     |   * pembagi rata-rata pada kartu "Kunjungan Hari Ini".
     |
     | Ini pondok pesantren: siswanya tinggal 24 jam, jadi setiap hari
     | kalender sama saja. TIDAK ada konsep "hari sekolah", dan Sabtu-Minggu
     | tidak otomatis nol. Karena itu jendela memakai hari kalender, dan hari
     | yang bernilai nol tetap ikut sebagai penyebut (selalu dibagi 14, bukan
     | dibagi jumlah hari yang ada isinya).
     */
    'rata_hari'     => 14,

    /*
     | Koneksi basis data proyek ini. Salinan terpisah dari basis data proyek
     | lain; jangan diarahkan ke `uks` maupun `uks_uji` milik proyek sebelumnya.
     */
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'uks_kp',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],
];
