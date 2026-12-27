<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MenyiapkanTabel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use MenyiapkanTabel;

    private const MAKS_GAGAL = 5;
    private const MAKS_GAGAL_AKUN = 20;
    private const MENIT_KUNCI = 15;
    private const PLACEHOLDER_HASH = '$2y$12$K.9X0H2iG/9O6k6O0qZ/6.u6uJ5Q6U6uJ5Q6U6uJ5Q6U6uJ5Q6U6u';

    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string',
        ]);

        // Paksa username ke huruf kecil dan hapus spasi berlebih (mengatasi auto-capital keyboard HP)
        $username = strtolower(trim($request->username));
        $password = $request->password;

        // Dihitung di basis data karena cache dan sesi di Vercel tidak dipakai bersama antarpermintaan.
        // Batas per akun menahan tebakan dari alamat internet yang berganti-ganti.
        $this->siapkanTabel();
        DB::table('login_attempts')->where('created_at', '<', now()->subMinutes(self::MENIT_KUNCI))->delete();
        $asal = ['username' => $username, 'ip' => substr((string) $request->header('x-vercel-forwarded-for', $request->ip()), 0, 45)];
        if (DB::table('login_attempts')->where($asal)->count() >= self::MAKS_GAGAL
            || DB::table('login_attempts')->where('username', $username)->count() >= self::MAKS_GAGAL_AKUN) {
            return back()->withErrors([
                'username' => 'Terlalu banyak percobaan masuk yang gagal. Coba lagi ' . self::MENIT_KUNCI . ' menit lagi.',
            ])->onlyInput('username');
        }

        // Penyiapan awal saja: akun bawaan dibuat bila belum ada pengguna sama sekali, atau
        // diperbaiki bila masih memakai hash contoh dari SUPABASE_SETUP.sql versi lama.
        // Kata sandi yang sudah diganti tidak pernah disetel ulang.
        $defaultAccounts = [
            'admin' => ['name' => 'Pastor / Admin Stasi', 'email' => 'admin@stmartinus.org', 'role' => 'admin'],
            'bendahara' => ['name' => 'Bendahara Stasi Selorejo', 'email' => 'bendahara@stmartinus.org', 'role' => 'bendahara'],
            'ketua' => ['name' => 'Ketua Dewan Stasi Selorejo', 'email' => 'ketua@stmartinus.org', 'role' => 'ketua_stasi'],
        ];

        if (array_key_exists($username, $defaultAccounts) && $password === 'password123' && $this->needsSetup($username)) {
            $user = User::updateOrCreate(
                ['username' => $username],
                [
                    'name' => $defaultAccounts[$username]['name'],
                    'email' => $defaultAccounts[$username]['email'],
                    'password' => Hash::make('password123'),
                    'role' => $defaultAccounts[$username]['role'],
                ]
            );

            Auth::login($user, $request->filled('remember'));
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        // Login normal untuk akun tambahan yang dibuat oleh Admin
        if (Auth::attempt(['username' => $username, 'password' => $password], $request->filled('remember'))) {
            DB::table('login_attempts')->where($asal)->delete();
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        DB::table('login_attempts')->insert($asal + ['created_at' => now()]);

        return back()->withErrors([
            'username' => 'Username atau kata sandi salah.',
        ])->onlyInput('username');
    }

    private function needsSetup(string $username): bool
    {
        $user = User::where('username', $username)->first();

        return $user
            ? hash_equals(self::PLACEHOLDER_HASH, (string) $user->password)
            : !User::query()->exists();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
