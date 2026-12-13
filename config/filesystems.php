<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [
        'local' => [
            'driver' => 'local',
            'root'   => storage_path('app'),
            'throw'  => false,
        ],

        'public' => [
            'driver'     => 'local',
            'root'       => storage_path('app/public'),
            'url'        => env('APP_URL') . '/storage',
            'visibility' => 'public',
            'throw'      => false,
        ],

        // Disk khusus lampiran keuangan transaksi.
        // Dev lokal : driver=local  (storage/app/financial)
        // Prod Vercel: driver=s3    (S3 / Supabase Storage S3-compatible)
        'financial' => [
            'driver'     => env('FINANCIAL_DISK_DRIVER', 'local'),
            'key'        => env('FINANCIAL_DISK_KEY'),
            'secret'     => env('FINANCIAL_DISK_SECRET'),
            'region'     => env('FINANCIAL_DISK_REGION', 'ap-northeast-1'),
            'bucket'     => env('FINANCIAL_DISK_BUCKET'),
            'endpoint'   => env('FINANCIAL_DISK_ENDPOINT'),
            'use_path_style_endpoint' => (bool) env('FINANCIAL_DISK_PATH_STYLE', false),
            'root'       => env('FINANCIAL_DISK_ROOT', storage_path('app/financial')),
            'url'        => env('FINANCIAL_DISK_URL', env('APP_URL') . '/storage/financial'),
            'visibility' => 'public',
            'throw'      => false,
        ],
    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
        public_path('storage/financial') => storage_path('app/financial'),
    ],
];
