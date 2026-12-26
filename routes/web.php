<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinancialUploadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Aset lokal ketika seluruh permintaan Vercel diarahkan ke Laravel.
Route::get('/martinus/{file}', function (string $file) {
    $types = [
        'app.css' => 'text/css', 'app.js' => 'application/javascript',
        'charts.js' => 'application/javascript', 'xlsx.full.min.js' => 'application/javascript',
        'upload.js' => 'application/javascript', 'selorejo.svg' => 'image/svg+xml',
        'dm-sans.woff2' => 'font/woff2', 'lora.woff2' => 'font/woff2',
    ];
    abort_unless(isset($types[$file]), 404);
    return response()->file(public_path('martinus/'.$file), [
        'Content-Type' => $types[$file],
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('martinus.asset');

// Route aset logo & favicon agar tetap tampil di Vercel Serverless maupun Localhost
Route::get('/images/logo-st-martinus.png', function () {
    $path = public_path('images/logo-st-martinus.png');
    abort_unless(file_exists($path), 404);
    return response()->file($path, [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('app.logo');

Route::get('/favicon.png', function () {
    $path = public_path('favicon.png');
    abort_unless(file_exists($path), 404);
    return response()->file($path, [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('app.favicon');

Route::get('/favicon.ico', fn() => redirect()->route('app.favicon'));

Route::get('/', fn() => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/cetak', [ReportController::class, 'print'])->name('reports.print');
    Route::get('/laporan/export-csv', [ReportController::class, 'exportCsv'])->name('reports.csv');

    // Fitur Profile / Mengelola Pengaturan (Sesuai Mockup #8 & Use Case)
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profile/penanggung-jawab', [ProfileController::class, 'updateSigners'])->middleware('role:admin')->name('profile.signers');

    Route::middleware(['role:admin,bendahara'])->group(function () {
        Route::get('/transaksi/{type}', [TransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transaksi/{type}', [TransactionController::class, 'store'])->name('transactions.store');
        Route::put('/transaksi/item/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
        Route::get('/transaksi/item/{transaction}/bukti', [TransactionController::class, 'proof'])->name('transactions.proof');
        Route::delete('/transaksi/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

        // Fitur Upload & Baca File Keuangan di Navbar
        Route::get('/upload-keuangan', [FinancialUploadController::class, 'index'])->name('uploads.index');
        Route::get('/upload-keuangan/template', [FinancialUploadController::class, 'downloadTemplate'])->name('uploads.template');
        Route::post('/upload-keuangan', [FinancialUploadController::class, 'store'])->name('uploads.store');
        Route::post('/upload-keuangan/chunk', [FinancialUploadController::class, 'storeChunk'])->name('uploads.chunk');
        Route::post('/upload-keuangan/{upload}/impor', [FinancialUploadController::class, 'importToTransactions'])->name('uploads.import');
        Route::delete('/upload-keuangan/{upload}', [FinancialUploadController::class, 'destroy'])->name('uploads.destroy');
    });

    Route::middleware(['role:admin'])->group(function () {
        Route::resource('kategori', CategoryController::class)->except(['create', 'show', 'edit']);
        Route::resource('anggaran', BudgetController::class)->only(['index', 'store']);
        Route::resource('pengguna', UserController::class)->except(['create', 'show', 'edit']);
    });
});
