<?php
// Salin file ini menjadi config.php lalu isi sesuai database di Hostinger.
return [
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'u000000000_mutasi',
        'user'     => 'u000000000_mutasi',
        'password' => 'GANTI_DENGAN_PASSWORD_DB',
    ],
    'app' => [
        'nama'      => 'Mutasi Seblak Teh Wanti',
        'timezone'  => 'Asia/Jakarta',
        // true hanya saat uji lokal; di server biarkan false
        'debug'     => false,
        // maksimum ukuran file CSV (byte)
        'max_upload' => 5 * 1024 * 1024,
        // token untuk halaman /setup?token=... (sekali pakai, buat akun Super Admin pertama)
        'setup_token' => 'GANTI_DENGAN_TOKEN_ACAK',
    ],
];
