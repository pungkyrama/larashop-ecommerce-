<?php

return [

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5183'),

    // Hasil "npm run build" toko. Laravel menambahkan judul, deskripsi, dan data produk ke berkas ini.
    'storefront_index' => env('STOREFRONT_INDEX', base_path('../react-larashop/dist/index.html')),

    // Buka akun demo untuk umum di server. Akunnya dibatasi, lihat ProtectSharedDemo.
    'demo_login' => (bool) env('DEMO_LOGIN', false),

    'payment_deadline_minutes' => (int) env('ORDER_PAYMENT_DEADLINE_MINUTES', 1440),

    'low_stock_threshold' => 5,

    // Batas pengajuan retur, dihitung sejak pesanan selesai.
    'return_days' => 7,

    'return_address' => 'Gudang LaraShop (alamat contoh), Jl. Contoh No. 1, Jakarta, DKI Jakarta',

    // Provinsi asal menentukan alamat mana yang memakai tarif "dalam provinsi". Namanya harus ada di ShippingZone.
    'shipping_origin' => ['city' => 'Jakarta', 'province' => 'DKI Jakarta'],

    // Cadangan harian database dan unggahan, dibuat oleh perintah shop:backup.
    'backup' => [
        'path' => env('BACKUP_PATH', storage_path('app/backups')),
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
        // Folder mysqldump dan mysql. Kosong jika keduanya sudah ada di PATH.
        'mysql_bin' => env('MYSQL_BIN', ''),
    ],

    'bank_accounts' => [
        ['bank' => 'BCA', 'number' => '1234567890', 'name' => 'PT LaraShop Indonesia'],
        ['bank' => 'Mandiri', 'number' => '1370012345678', 'name' => 'PT LaraShop Indonesia'],
        ['bank' => 'BSI', 'number' => '1324650937849', 'name' => 'PT LaraShop Indonesia'],
    ],
];
