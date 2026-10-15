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
     | Koneksi basis data (pengembangan lokal).
     */
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'uks',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],
];
