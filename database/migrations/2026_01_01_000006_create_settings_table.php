<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};

===FILE: app/Models/Setting.php===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, $default = null)
    {
        try {
            $row = static::query()->where('key', $key)->first();
            return $row ? $row->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function set(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * URL publik logo aplikasi (null jika belum diunggah).
     */
    public static function logoUrl(): ?string
    {
        $path = static::get('logo_path');
        if (empty($path)) {
            return null;
        }

        try {
            return Storage::disk('financial')->url($path);
        } catch (\Throwable $e) {
            return null;
        }
    }
}

===FILE: app/Http/Controllers/SettingController.php===
<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        return view('settings.index', [
            'logoUrl' => Setting::logoUrl(),
        ]);
    }

    public function updateLogo(Request $request)
    {
        $request->validate([
            'logo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
        ], [
            'logo.required' => 'Silakan pilih file logo terlebih dahulu.',
            'logo.mimes'    => 'Format logo harus JPG, PNG, WEBP, atau SVG.',
            'logo.max'      => 'Ukuran logo maksimal 2 MB.',
        ]);

        $disk = Storage::disk('financial');
        $oldPath = Setting::get('logo_path');

        $file = $request->file('logo');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = 'logo-' . time() . '.' . $ext;
        $path = $file->storeAs('logos', $filename, 'financial');

        if (!$path) {
            return back()->with('error', 'Gagal menyimpan file logo.');
        }

        if ($oldPath && $disk->exists($oldPath)) {
            $disk->delete($oldPath);
        }

        Setting::set('logo_path', $path);

        return redirect()->route('pengaturan.index')->with('success', 'Logo aplikasi berhasil diperbarui.');
    }

    public function destroyLogo()
    {
        $disk = Storage::disk('financial');
        $oldPath = Setting::get('logo_path');

        if ($oldPath && $disk->exists($oldPath)) {
            $disk->delete($oldPath);
        }

        Setting::set('logo_path', null);

        return redirect()->route('pengaturan.index')->with('success', 'Logo aplikasi berhasil dihapus. Menggunakan ikon bawaan.');
    }
}

===FILE: routes/web.php===
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/cetak', [ReportController::class, 'print'])->name('reports.print');

    Route::middleware(['role:admin,bendahara'])->group(function () {
        Route::get('/transaksi/detail/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::get('/lampiran/{attachment}/download', [TransactionController::class, 'download'])->name('transactions.file.download');

        Route::get('/transaksi/{type}', [TransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transaksi/{type}', [TransactionController::class, 'store'])->name('transactions.store');
        Route::delete('/transaksi/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    });

    Route::middleware(['role:admin'])->group(function () {
        Route::resource('kategori', CategoryController::class);
        Route::resource('anggaran', BudgetController::class);
        Route::resource('pengguna', UserController::class);

        Route::get('/pengaturan', [SettingController::class, 'index'])->name('pengaturan.index');
        Route::post('/pengaturan/logo', [SettingController::class, 'updateLogo'])->name('pengaturan.logo.update');
        Route::delete('/pengaturan/logo', [SettingController::class, 'destroyLogo'])->name('pengaturan.logo.destroy');
    });
});

===FILE: resources/views/settings/index.blade.php===
@extends('layouts.app')

@section('page_title', 'Pengaturan Sistem')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-slate-800 text-sm mb-4 border-b pb-2 flex items-center">
            <i class="fa-solid fa-image text-blue-600 mr-2"></i> Identitas & Logo Aplikasi
        </h3>

        <div class="flex flex-col sm:flex-row items-start gap-6">
            <div class="w-32 h-32 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden flex-shrink-0">
                @if($logoUrl)
                <img src="{{ $logoUrl }}" class="w-full h-full object-contain bg-white" alt="Logo Aplikasi">
                @else
                <div class="text-slate-300 text-3xl"><i class="fa-solid fa-church"></i></div>
                @endif
            </div>

            <div class="flex-1 space-y-4 text-xs w-full">
                <form action="{{ route('pengaturan.logo.update') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pilih File Logo Baru</label>
                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,.svg" required
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-slate-50 text-[11px] focus:ring-2 focus:ring-blue-600 focus:outline-none">
                        <p class="text-[10px] text-slate-400 mt-1">Format JPG, PNG, WEBP, atau SVG. Maksimal 2 MB. Rasio disarankan 1:1.</p>
                        @error('logo')
                        <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow">
                        <i class="fa-solid fa-upload mr-1"></i> Unggah Logo
                    </button>
                </form>

                @if($logoUrl)
                <div class="pt-3 border-t border-slate-100">
                    <form action="{{ route('pengaturan.logo.destroy') }}" method="POST" onsubmit="return confirm('Hapus logo saat ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg shadow">
                            <i class="fa-solid fa-trash-can mr-1"></i> Hapus Logo
                        </button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

===FILE: resources/views/layouts/app.blade.php===
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SI Keuangan Gereja St. Martinus Selorejo')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-slate-100 font-sans text-slate-800">
    <div class="flex flex-col md:flex-row h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside class="w-full md:w-64 bg-slate-900 text-slate-200 flex flex-col justify-between shadow-xl flex-shrink-0">
            <div>
                <div class="p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center font-bold text-white text-lg overflow-hidden flex-shrink-0">
                            @if($logoUrl = \App\Models\Setting::logoUrl())
                            <img src="{{ $logoUrl }}" alt="Logo" class="w-full h-full object-contain bg-white">
                            @else
                            <i class="fa-solid fa-church"></i>
                            @endif
                        </div>
                        <div>
                            <h1 class="font-bold text-sm tracking-wide text-white">St. Martinus</h1>
                            <p class="text-xs text-slate-400">Selorejo - SI Kas</p>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="md:hidden">
                        @csrf
                        <button type="submit" class="p-2 text-slate-400 hover:text-rose-400">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        </button>
                    </form>
                </div>

                <nav class="mt-2 sm:mt-4 px-3 space-y-1 flex md:block overflow-x-auto pb-2 md:pb-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm rounded-lg hover:bg-slate-800 whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300' }}">
                        <i class="fa-solid fa-gauge w-5 mr-1.5 sm:mr-2"></i> Dashboard
                    </a>

                    @if(in_array(auth()->user()->role, ['admin', 'bendahara']))
                    <a href="{{ route('transactions.index', 'pemasukan') }}" class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm rounded-lg hover:bg-slate-800 whitespace-nowrap {{ request()->is('transaksi/pemasukan*') ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300' }}">
                        <i class="fa-solid fa-circle-arrow-down w-5 mr-1.5 sm:mr-2"></i> Pemasukan
                    </a>
                    <a href="{{ route('transactions.index', 'pengeluaran') }}" class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm rounded-lg hover:bg-slate-800 whitespace-nowrap {{ request()->is('transaksi/pengeluaran*') ? 'bg-rose-600 text-white font-semibold' : 'text-slate-300' }}">
                        <i class="fa-solid fa-circle-arrow-up w-5 mr-1.5 sm:mr-2"></i> Pengeluaran
                    </a>
                    @endif

                    @if(auth()->user()->role === 'admin')
                    <div class="hidden md:block pt-3 pb-1 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Master Data</div>
                    <a href="{{ route('kategori.index') }}" class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm rounded-lg hover:bg-slate-800 whitespace-nowrap {{ request()->routeIs('kategori.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300' }}">
                        <i class="fa-solid fa-tags w-5 mr-1.5 sm:mr-2"></i> Kategori
                    </a>
                    <a href="{{ route('anggaran.index') }}" class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm rounded-lg hover:bg-slate-800 whitespace-nowrap {{ request()->routeIs('anggaran.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300' }}">
                        <i class="fa-solid fa-chart-pie w-5 mr-1.5 sm:mr-2"></i> Anggaran
                    </a>
                    <a href="{{ route('pengguna.index') }}" class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm rounded-lg hover:bg-slate-800 whitespace-nowrap {{ request()->routeIs('pengguna.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300' }}">
                        <i class="fa-solid fa-users-gear w-5 mr-1.5 sm:mr-2"></i> Pengguna
                    </a>
                    @endif

                    <div class="hidden md:block pt-3 pb-1 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Laporan</div>
                    <a href="{{ route('reports.index') }}" class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm rounded-lg hover:bg-slate-800 whitespace-nowrap {{ request()->routeIs('reports.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300' }}">
                        <i class="fa-solid fa-file-invoice-dollar w-5 mr-1.5 sm:mr-2"></i> Laporan Kas
                    </a>

                    @if(auth()->user()->role === 'admin')
                    <a href="{{ route('pengaturan.index') }}" class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm rounded-lg hover:bg-slate-800 whitespace-nowrap {{ request()->routeIs('pengaturan.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300' }}">
                        <i class="fa-solid fa-gear w-5 mr-1.5 sm:mr-2"></i> Pengaturan
                    </a>
                    @endif
                </nav>
            </div>

            <div class="p-4 border-t border-slate-800 hidden md:block">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold text-white">{{ auth()->user()->name }}</div>
                        <span class="inline-block px-2 py-0.5 mt-0.5 text-[10px] font-bold rounded bg-slate-800 text-amber-400 uppercase tracking-wide">
                            {{ auth()->user()->role }}
                        </span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" title="Logout" class="p-2 text-slate-400 hover:text-rose-400 hover:bg-slate-800 rounded-lg">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-y-auto">
            <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3.5 flex items-center justify-between sticky top-0 z-10">
                <h2 class="text-base sm:text-xl font-bold text-slate-800">@yield('page_title', 'Dashboard')</h2>
                <div class="text-xs sm:text-sm text-slate-500">
                    <i class="fa-regular fa-calendar mr-1"></i> {{ now()->translatedFormat('d M Y') }}
                </div>
            </header>

            <main class="p-4 sm:p-6">
                @if(session('success'))
                <div class="mb-4 bg-emerald-50 border-l-4 border-emerald-500 p-3 sm:p-4 rounded-r-lg text-emerald-800 text-xs sm:text-sm flex items-center justify-between">
                    <div class="flex items-center">
                        <i class="fa-solid fa-circle-check text-emerald-500 mr-2 text-lg"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900">&times;</button>
                </div>
                @endif

                @if(session('error'))
                <div class="mb-4 bg-rose-50 border-l-4 border-rose-500 p-3 sm:p-4 rounded-r-lg text-rose-800 text-xs sm:text-sm flex items-center justify-between">
                    <div class="flex items-center">
                        <i class="fa-solid fa-circle-xmark text-rose-500 mr-2 text-lg"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-900">&times;</button>
                </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>

===FILE: resources/views/auth/login.blade.php===
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SI Keuangan Gereja St. Martinus Selorejo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-slate-900 via-slate-800 to-blue-950 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl overflow-hidden p-6 sm:p-8">
        <div class="text-center mb-6">
            <div class="inline-flex w-16 h-16 rounded-full bg-blue-100 text-blue-700 items-center justify-center text-3xl mb-3 shadow-inner overflow-hidden">
                @if($logoUrl = \App\Models\Setting::logoUrl())
                <img src="{{ $logoUrl }}" alt="Logo" class="w-full h-full object-contain bg-white">
                @else
                <i class="fa-solid fa-cross"></i>
                @endif
            </div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Gereja St. Martinus</h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">Sistem Informasi Pengelolaan Keuangan Kas</p>
        </div>

        @if($errors->any())
        <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 text-xs p-3 rounded-lg flex items-center">
            <i class="fa-solid fa-triangle-exclamation mr-2 text-sm"></i>
            <span>{{ $errors->first() }}</span>
        </div>
        @endif

        <form action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Username</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fa-regular fa-user"></i>
                    </span>
                    <input type="text" name="username" value="{{ old('username') }}" required autofocus
                        class="w-full pl-10 pr-3 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent"
                        placeholder="admin / bendahara / ketua">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input type="password" name="password" required
                        class="w-full pl-10 pr-3 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent"
                        placeholder="••••••••">
                </div>
            </div>

            <button type="submit"
                class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm shadow-md transition duration-150">
                <i class="fa-solid fa-right-to-bracket mr-2"></i> Masuk ke Sistem
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-500 leading-relaxed">
            Akun Bawaan:<br>
            <strong>admin</strong> / <strong>bendahara</strong> / <strong>ketua</strong><br>
            Password: <strong>password123</strong>
        </div>
    </div>
</body>
</html>
