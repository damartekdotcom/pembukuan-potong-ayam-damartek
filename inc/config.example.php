<?php
// SALIN file ini menjadi inc/config.php lalu isi sesuai hosting Anda.
// File config.php berisi sandi database: jangan diunggah ke GitHub atau tempat umum.
return [
    // Koneksi MySQL / MariaDB
    'db_driver' => 'mysql',
    'db_host'   => 'localhost',
    'db_name'   => 'ISI_NAMA_DATABASE',
    'db_user'   => 'ISI_USER_DATABASE',
    'db_pass'   => 'ISI_SANDI_DATABASE',

    // Nama usaha yang tampil di aplikasi dan di laporan
    'nama_usaha' => 'Pembukuan Potong Ayam Damartek',

    'zona_waktu' => 'Asia/Jakarta',

    // Batas umur stok (hari). Stok yang lebih lama dari ini diberi peringatan "segera jual".
    'batas_umur_stok_hari' => 2,
];
