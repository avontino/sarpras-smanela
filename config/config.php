<?php
/**
 * Konfigurasi Aplikasi SARPRAS Sekolah
 * Untuk Cloud Shared Hosting: ubah DB_DRIVER menjadi 'mysql' dan isi kredensial MySQL Anda.
 */

return [
    'app_name' => 'SMART SARPRAS',
    'app_version' => '1.0.0',

    // Pilihan driver: 'sqlite' (untuk uji coba lokal) atau 'mysql' (untuk Cloud Shared Hosting)
    'db_driver' => getenv('DB_DRIVER') ?: 'sqlite',

    // Pengaturan SQLite (Lokal)
    'sqlite_path' => __DIR__ . '/../database/sarpras_local.sqlite',

    // Pengaturan MySQL / MariaDB (Shared Hosting cPanel/DirectAdmin)
    'mysql_host' => getenv('DB_HOST') ?: 'localhost',
    'mysql_port' => getenv('DB_PORT') ?: '3306',
    'mysql_db'   => getenv('DB_NAME') ?: 'sarpras_smanela',
    'mysql_user' => getenv('DB_USER') ?: 'root',
    'mysql_pass' => getenv('DB_PASS') ?: '',

    // Upload folder
    'upload_dir' => __DIR__ . '/../assets/uploads/',
];
