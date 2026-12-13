<?php

return [
    'paths' => [
        resource_path('views'),
    ],

    // Jangan gunakan realpath() karena direktori compiled bisa belum ada
    // pada runtime serverless (Vercel) sehingga realpath() menghasilkan false.
    'compiled' => env(
        'VIEW_COMPILED_PATH',
        storage_path('framework/views')
    ),
];
