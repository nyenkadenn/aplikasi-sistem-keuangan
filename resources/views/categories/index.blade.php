@extends('layouts.app')

@section('page_title', 'Kelola Kategori Keuangan')
@section('page_subtitle', 'Pengaturan master pos kategori pemasukan dan pengeluaran kas gereja')

@section('page_actions')
<button onclick="document.getElementById('modalTambahCat').classList.remove('hidden')"
    class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] font-bold text-xs rounded-xl shadow-sm flex items-center transition">
    <i class="fa-solid fa-plus mr-2"></i> Tambah Kategori
</button>
@endsection

@section('content')
<div class="bg-[#E6EFF3] rounded-2xl p-5 border border-[#D4DEE2] space-y-4">
    <!-- Filter Tipe Kategori -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('kategori.index') }}"
            class="px-4 py-1.5 rounded-xl font-bold transition {{ !request('type') ? 'bg-[#4E5A64] text-white' : 'bg-white text-[#4E5A64] border border-[#D8DCDF]' }}">
            Semua Kategori
        </a>
        <a href="{{ route('kategori.index', ['type' => 'pemasukan']) }}"
            class="px-4 py-1.5 rounded-xl font-bold transition {{ request('type') === 'pemasukan' ? 'bg-[#4E5A64] text-white' : 'bg-white text-[#4E5A64] border border-[#D8DCDF]' }}">
            Pemasukan
        </a>
        <a href="{{ route('kategori.index', ['type' => 'pengeluaran']) }}"
            class="px-4 py-1.5 rounded-xl font-bold transition {{ request('type') === 'pengeluaran' ? 'bg-[#4E5A64] text-white' : 'bg-white text-[#4E5A64] border border-[#D8DCDF]' }}">
            Pengeluaran
        </a>
    </div>

    <!-- Tabel Master Kategori -->
    <div class="bg-white rounded-xl border border-[#D8DCDF] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#293744]">
                <thead class="bg-[#E1E5EC] text-[#293744] font-bold uppercase">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Nama Kategori</th>
                        <th class="px-4 py-3">Deskripsi / Keterangan</th>
                        <th class="px-4 py-3 text-center">Jenis Arus</th>
                        <th class="px-4 py-3 text-center">Transaksi</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1E5EC]">
                    @forelse($categories as $idx => $cat)
                    <tr class="hover:bg-[#F7F9FA]">
                        <td class="px-4 py-3 text-[#606B76]">{{ $categories->firstItem() + $idx }}</td>
                        <td class="px-4 py-3 font-bold">{{ $cat->name }}</td>
                        <td class="px-4 py-3 text-[#606B76]">{{ $cat->description ?? '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase {{ $cat->type === 'pemasukan' ? 'bg-[#D8F2E4] text-emerald-800' : 'bg-[#FFDADF] text-rose-800' }}">
                                {{ $cat->type }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center font-semibold">{{ $cat->transactions_count }}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                                <button type="button"
                                    onclick="openEditCat({{ $cat->id }}, '{{ addslashes($cat->name) }}', '{{ $cat->type }}', '{{ addslashes($cat->description ?? '') }}')"
                                    class="px-2.5 py-1 rounded-lg bg-[#E1E5EC] hover:bg-[#CBD2DC] text-[#293744] font-semibold">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form action="{{ route('kategori.destroy', $cat->id) }}" method="POST" onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#FFDADF] hover:bg-[#FD6176] hover:text-white text-[#9f1239] font-semibold">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-[#798897]">Belum ada kategori kas terdaftar.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-[#E1E5EC]">
            {{ $categories->withQueryString()->links() }}
        </div>
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div id="modalTambahCat" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#D8DCDF]">
        <div class="flex items-center justify-between border-b border-[#E1E5EC] pb-3 mb-4">
            <h3 class="font-bold text-sm text-[#293744]">Tambah Kategori Kas Baru</h3>
            <button onclick="document.getElementById('modalTambahCat').classList.add('hidden')" class="text-[#798897] hover:text-[#293744] text-lg font-bold">&times;</button>
        </div>
        <form action="{{ route('kategori.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Nama Kategori</label>
                <input type="text" name="name" required placeholder="Contoh: Kolekte I (Mingguan)" class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Jenis Kategori</label>
                <select name="type" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg bg-white">
                    <option value="pemasukan">Pemasukan (Kas Masuk)</option>
                    <option value="pengeluaran">Pengeluaran (Kas Keluar)</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Deskripsi Singkat</label>
                <textarea name="description" rows="2" placeholder="Keterangan peruntukan..." class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg"></textarea>
            </div>
            <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modalTambahCat').classList.add('hidden')" class="px-4 py-2 bg-[#E1E5EC] rounded-lg font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] rounded-lg font-bold">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div id="modalEditCat" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#D8DCDF]">
        <div class="flex items-center justify-between border-b border-[#E1E5EC] pb-3 mb-4">
            <h3 class="font-bold text-sm text-[#293744]">Edit Kategori Kas</h3>
            <button onclick="document.getElementById('modalEditCat').classList.add('hidden')" class="text-[#798897] hover:text-[#293744] text-lg font-bold">&times;</button>
        </div>
        <form id="formEditCat" method="POST" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Nama Kategori</label>
                <input type="text" name="name" id="editCatName" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Jenis Kategori</label>
                <select name="type" id="editCatType" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg bg-white">
                    <option value="pemasukan">Pemasukan (Kas Masuk)</option>
                    <option value="pengeluaran">Pengeluaran (Kas Keluar)</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Deskripsi Singkat</label>
                <textarea name="description" id="editCatDesc" rows="2" class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg"></textarea>
            </div>
            <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modalEditCat').classList.add('hidden')" class="px-4 py-2 bg-[#E1E5EC] rounded-lg font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] rounded-lg font-bold">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCat(id, name, type, desc) {
    document.getElementById('formEditCat').action = '/kategori/' + id;
    document.getElementById('editCatName').value = name;
    document.getElementById('editCatType').value = type;
    document.getElementById('editCatDesc').value = desc;
    document.getElementById('modalEditCat').classList.remove('hidden');
}
</script>
@endsection
