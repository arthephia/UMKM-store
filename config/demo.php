<?php

/*
 | Kredensial akun demo. Dibaca dari .env (env() hanya boleh dipakai di file config).
 | Jika password kosong, seeder membuat password acak dan menampilkannya SEKALI di console.
 */
return [
    'admin_name' => env('ADMIN_NAME', 'Admin Toko'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@example.test'),
    'admin_password' => env('ADMIN_PASSWORD'),

    'user_name' => env('DEMO_USER_NAME', 'Pelanggan Demo'),
    'user_email' => env('DEMO_USER_EMAIL', 'user@example.test'),
    'user_password' => env('DEMO_USER_PASSWORD'),
];
