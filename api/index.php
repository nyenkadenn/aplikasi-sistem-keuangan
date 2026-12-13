<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';

// ---------------------------------------------------------------------------
// Direktori tulis sementara (Vercel hanya mengizinkan tulis di /tmp).
// Jika direktori compiled view belum ada, Blade gagal menyimpan hasil compile
// dan halaman bisa "nyangkut" pada versi lama / error senyap.
// ---------------------------------------------------------------------------
foreach ([
    '/tmp/storage/app/financial',
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

// ---------------------------------------------------------------------------
// Reset OPcache sekali per versi deploy. Tanpa ini, perubahan file Blade/View
// yang baru di-deploy bisa tetap menampilkan tampilan lama karena bytecode
// lama masih tersimpan di OPcache instance yang sudah "warm".
// ---------------------------------------------------------------------------
$signature = '';
if (is_dir($root . '/resources/views')) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root . '/resources/views', FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $signature .= $file->getMTime();
        }
    }
}

$signature .= @filemtime($root . '/composer.json');

$marker = '/tmp/.view_reset_' . md5($signature);

if (! file_exists($marker)) {
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    @touch($marker);
}

$app = require_once $root . '/bootstrap/app.php';

// Pastikan storage path mengarah ke /tmp (framework read-only di filesystem Vercel).
$app->useStoragePath('/tmp/storage');

$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
