<?php
/**
 * Konfigurasi aplikasi Kos Hijau.
 * Pengaturan bawaan sudah cocok untuk XAMPP (user "root" tanpa kata sandi).
 */
return [
    'db' => [
        'host'    => getenv('KOS_DB_HOST') ?: '127.0.0.1',
        'port'    => (int)(getenv('KOS_DB_PORT') ?: 3306),
        'name'    => getenv('KOS_DB_NAME') ?: 'kos_app',
        'user'    => getenv('KOS_DB_USER') ?: 'root',
        'pass'    => getenv('KOS_DB_PASS') !== false ? getenv('KOS_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'     => 'Kos Hijau',
        'setup_key' => 'GANTI-KATA-RAHASIA', // dipakai sekali untuk setup.php di hosting
        'timezone' => 'Asia/Jakarta',
        'due_day'  => 5,      // tanggal jatuh tempo tagihan setiap bulan
        'debug'    => false,  // ubah ke false jika web dipasang di server sungguhan
    ],
];
