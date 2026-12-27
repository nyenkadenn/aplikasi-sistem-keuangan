<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MenyaringDaftar;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    use MenyaringDaftar;

    public function index(Request $request)
    {
        $perPage = $this->barisPerHalaman($request);
        $pola = $this->polaCari($request);
        $users = User::when($pola, fn ($query) => $query->whereRaw("LOWER(CONCAT(name, ' ', username)) LIKE ?", [$pola]))
            ->latest()->latest('id')->paginate($perPage);

        return view('users.index', compact('users', 'perPage'));
    }

    public function store(Request $request)
    {
        $request->merge(['username' => strtolower(trim((string) $request->username))]);
        $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:users',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,bendahara,ketua_stasi',
        ]);

        User::create([
            'name' => $request->name,
            'username' => strtolower(trim($request->username)),
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        return back()->with('success', 'Pengguna baru berhasil didaftarkan.');
    }

    public function update(Request $request, User $pengguna)
    {
        $request->merge(['username' => strtolower(trim((string) $request->username))]);
        $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:users,username,' . $pengguna->id,
            'email' => 'required|email|unique:users,email,' . $pengguna->id,
            'role' => 'required|in:admin,bendahara,ketua_stasi',
            'password' => 'nullable|string|min:6',
        ]);

        if ($pengguna->role === 'admin' && $request->role !== 'admin'
            && User::where('role', 'admin')->whereKeyNot($pengguna->id)->doesntExist()) {
            throw ValidationException::withMessages([
                'role' => 'Ini satu-satunya admin. Jadikan pengguna lain admin terlebih dahulu.',
            ]);
        }

        $data = [
            'name' => $request->name,
            'username' => strtolower(trim($request->username)),
            'email' => $request->email,
            'role' => $request->role,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $pengguna->update($data);
        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $pengguna)
    {
        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        if ($jumlah = $pengguna->transactions()->count()) {
            return back()->with('error', 'Akun ' . $pengguna->name . ' tidak dapat dihapus karena mencatat ' . $jumlah
                . ' transaksi. Bila tidak dipakai lagi, ganti kata sandinya.');
        }
        $pengguna->delete();
        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
