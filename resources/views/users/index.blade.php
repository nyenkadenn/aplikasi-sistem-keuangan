@extends('layouts.app')

@section('page_title', 'Kelola Pengguna Sistem')
@section('page_subtitle', 'Manajemen akun pengurus stasi dan pengaturan hak akses pengguna')

@section('page_actions')
<button onclick="document.getElementById('modalTambahUser').classList.remove('hidden')"
    class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] font-bold text-xs rounded-xl shadow-sm flex items-center transition">
    <i class="fa-solid fa-user-plus mr-2"></i> Tambah Pengguna
</button>
@endsection

@section('content')
<div class="bg-[#E6EFF3] rounded-2xl p-5 border border-[#D4DEE2]">
    <div class="bg-white rounded-xl border border-[#D8DCDF] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#293744]">
                <thead class="bg-[#E1E5EC] text-[#293744] font-bold uppercase">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3 text-center">Peran / Jabatan</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1E5EC]">
                    @foreach($users as $idx => $u)
                    <tr class="hover:bg-[#F7F9FA]">
                        <td class="px-4 py-3 text-[#606B76]">{{ $users->firstItem() + $idx }}</td>
                        <td class="px-4 py-3 font-bold">{{ $u->name }}</td>
                        <td class="px-4 py-3 font-mono text-[#4E5A64]">{{ $u->username }}</td>
                        <td class="px-4 py-3 text-[#606B76]">{{ $u->email }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase
                                {{ $u->role === 'admin' ? 'bg-[#313E4B] text-white' : ($u->role === 'bendahara' ? 'bg-[#D8F2E4] text-emerald-900' : 'bg-[#E6EFF3] text-[#293744] border border-[#C4CFDA]') }}">
                                {{ str_replace('_', ' ', $u->role) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                                <button type="button"
                                    onclick="openEditUser({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ addslashes($u->username) }}', '{{ addslashes($u->email) }}', '{{ $u->role }}')"
                                    class="px-2.5 py-1 rounded-lg bg-[#E1E5EC] hover:bg-[#CBD2DC] text-[#293744] font-semibold">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                @if($u->id !== auth()->id())
                                <form action="{{ route('pengguna.destroy', $u->id) }}" method="POST" onsubmit="return confirm('Hapus akun pengguna ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#FFDADF] hover:bg-[#FD6176] hover:text-white text-[#9f1239] font-semibold">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-[#E1E5EC]">
            {{ $users->links() }}
        </div>
    </div>
</div>

<!-- Modal Tambah Pengguna -->
<div id="modalTambahUser" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#D8DCDF]">
        <div class="flex items-center justify-between border-b border-[#E1E5EC] pb-3 mb-4">
            <h3 class="font-bold text-sm text-[#293744]">Daftarkan Pengguna Baru</h3>
            <button onclick="document.getElementById('modalTambahUser').classList.add('hidden')" class="text-[#798897] hover:text-[#293744] text-lg font-bold">&times;</button>
        </div>
        <form action="{{ route('pengguna.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Nama Lengkap</label>
                <input type="text" name="name" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Username</label>
                <input type="text" name="username" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Email</label>
                <input type="email" name="email" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Password</label>
                <input type="password" name="password" minlength="6" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Peran Akun (Role)</label>
                <select name="role" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg bg-white">
                    <option value="bendahara">Bendahara Stasi</option>
                    <option value="ketua_stasi">Ketua Stasi</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modalTambahUser').classList.add('hidden')" class="px-4 py-2 bg-[#E1E5EC] rounded-lg font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] rounded-lg font-bold">Simpan User</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div id="modalEditUser" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#D8DCDF]">
        <div class="flex items-center justify-between border-b border-[#E1E5EC] pb-3 mb-4">
            <h3 class="font-bold text-sm text-[#293744]">Edit Akun Pengguna</h3>
            <button onclick="document.getElementById('modalEditUser').classList.add('hidden')" class="text-[#798897] hover:text-[#293744] text-lg font-bold">&times;</button>
        </div>
        <form id="formEditUser" method="POST" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Nama Lengkap</label>
                <input type="text" name="name" id="editUserName" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Username</label>
                <input type="text" name="username" id="editUserUsername" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Email</label>
                <input type="email" name="email" id="editUserEmail" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Peran Akun (Role)</label>
                <select name="role" id="editUserRole" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg bg-white">
                    <option value="bendahara">Bendahara Stasi</option>
                    <option value="ketua_stasi">Ketua Stasi</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Password Baru (Kosongkan jika tidak diubah)</label>
                <input type="password" name="password" minlength="6" class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modalEditUser').classList.add('hidden')" class="px-4 py-2 bg-[#E1E5EC] rounded-lg font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] rounded-lg font-bold">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditUser(id, name, username, email, role) {
    document.getElementById('formEditUser').action = '/pengguna/' + id;
    document.getElementById('editUserName').value = name;
    document.getElementById('editUserUsername').value = username;
    document.getElementById('editUserEmail').value = email;
    document.getElementById('editUserRole').value = role;
    document.getElementById('modalEditUser').classList.remove('hidden');
}
</script>
@endsection
