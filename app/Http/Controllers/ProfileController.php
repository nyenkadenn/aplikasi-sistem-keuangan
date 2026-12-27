<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MemuatPenanggungJawab;
use App\Http\Controllers\Concerns\MenyiapkanTabel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    use MemuatPenanggungJawab, MenyiapkanTabel;

    public function index()
    {
        $user = auth()->user();
        $penanggungJawab = $user->role === 'admin' ? $this->penanggungJawab() : null;

        return view('profile.index', compact('user', 'penanggungJawab'));
    }

    public function updateSigners(Request $request)
    {
        $data = $request->validate(array_map(fn () => 'nullable|string|max:100', self::JABATAN), [], self::JABATAN);

        $this->siapkanTabel();
        DB::transaction(function () use ($data) {
            DB::table('penanggung_jawab')->delete();
            foreach (array_filter($data, 'filled') as $jabatan => $nama) {
                DB::table('penanggung_jawab')->insert(compact('jabatan', 'nama'));
            }
        });

        return back()->with('success', 'Nama penanggung jawab laporan berhasil disimpan.');
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $request->merge(['username' => strtolower(trim((string) $request->username))]);
        $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:users,username,' . $user->id,
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->update([
            'name' => $request->name,
            'username' => strtolower(trim($request->username)),
            'email' => $request->email,
        ]);

        return back()->with('success', 'Profil & informasi akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Kata sandi akun berhasil diperbarui.');
    }
}
