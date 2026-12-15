@extends('layouts.app')

@section('page_title', 'Pengaturan Profil & Akun')
@section('page_subtitle', 'Kelola informasi identitas pengguna dan keamanan kata sandi akun')

@section('content')
<div class="space-y-6 max-w-4xl">
    <!-- Kartu Nama & Jabatan Pengguna -->
    <div class="bg-white rounded-2xl border border-[#D8DCDF] p-6 shadow-sm">
        <div class="flex items-center space-x-3 pb-4 mb-5 border-b border-[#E1E5EC]">
            <div class="w-11 h-11 rounded-full bg-[#4E5A64] text-white flex items-center justify-center text-base font-bold">
                <i class="fa-solid fa-user"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-[#293744]">Nama & Jabatan Pengguna</h3>
                <p class="text-xs text-[#606B76]">Informasi ini tampil pada header sistem dan lembar pengesahan laporan kas.</p>
            </div>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" class="space-y-4 text-xs sm:text-sm">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full px-3.5 py-2 border border-[#C4CFDA] rounded-lg focus:outline-none focus:border-[#4E5A64]">
                </div>
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Jabatan / Peran Sistem</label>
                    <input type="text" value="{{ strtoupper(str_replace('_', ' ', $user->role)) }}" disabled
                        class="w-full px-3.5 py-2 bg-[#E1E5EC]/60 border border-[#C4CFDA] rounded-lg text-[#606B76] font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Username Login</label>
                    <input type="text" name="username" value="{{ old('username', $user->username) }}" required
                        class="w-full px-3.5 py-2 border border-[#C4CFDA] rounded-lg focus:outline-none focus:border-[#4E5A64]">
                </div>
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full px-3.5 py-2 border border-[#C4CFDA] rounded-lg focus:outline-none focus:border-[#4E5A64]">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="px-5 py-2 bg-[#4E5A64] hover:bg-[#293744] text-white font-semibold rounded-lg text-xs transition">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>

    <!-- Kartu Ubah Password -->
    <div class="bg-white rounded-2xl border border-[#D8DCDF] p-6 shadow-sm">
        <h3 class="text-sm font-bold text-[#293744] mb-1">Ubah Kata Sandi Akun</h3>
        <p class="text-xs text-[#606B76] mb-5">Pastikan menggunakan kombinasi kata sandi minimal 6 karakter.</p>

        <form action="{{ route('profile.password') }}" method="POST" class="space-y-4 text-xs sm:text-sm">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Password Saat Ini</label>
                    <input type="password" name="current_password" required
                        class="w-full px-3.5 py-2 border border-[#C4CFDA] rounded-lg focus:outline-none focus:border-[#4E5A64]">
                </div>
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Password Baru</label>
                    <input type="password" name="password" minlength="6" required
                        class="w-full px-3.5 py-2 border border-[#C4CFDA] rounded-lg focus:outline-none focus:border-[#4E5A64]">
                </div>
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" minlength="6" required
                        class="w-full px-3.5 py-2 border border-[#C4CFDA] rounded-lg focus:outline-none focus:border-[#4E5A64]">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="px-5 py-2 bg-[#A3BCD6] hover:bg-[#8CA9C7] text-[#293744] font-bold rounded-lg text-xs transition">
                    <i class="fa-solid fa-key mr-1.5"></i> Perbarui Password
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
