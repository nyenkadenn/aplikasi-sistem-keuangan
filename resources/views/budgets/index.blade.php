@extends('layouts.app')

@section('page_title', 'Rencana Anggaran Biaya (RAB)')
@section('page_subtitle', 'Perencanaan pagu anggaran tahunan dan pemantauan realisasi pengeluaran stasi')

@section('page_actions')
<button onclick="document.getElementById('modalTambahRab').classList.remove('hidden')"
    class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] font-bold text-xs rounded-xl shadow-sm flex items-center transition">
    <i class="fa-solid fa-plus mr-2"></i> Tambah Alokasi RAB
</button>
@endsection

@section('content')
<div class="space-y-5">
    <!-- Ringkasan RAB & Filter Tahun -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl border border-[#D8DCDF] shadow-sm">
            <span class="text-xs font-semibold text-[#606B76]">Total Pagu RAB ({{ $year }})</span>
            <div class="text-lg font-extrabold text-[#293744] mt-1">Rp {{ number_format($totalPagu, 0, ',', '.') }}</div>
        </div>
        <div class="bg-[#FFDADF]/60 p-4 rounded-xl border border-[#F3C5CC] shadow-sm">
            <span class="text-xs font-semibold text-[#9f1239]">Realisasi Pengeluaran ({{ $year }})</span>
            <div class="text-lg font-extrabold text-[#293744] mt-1">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</div>
        </div>
        <div class="bg-[#D8F2E4]/70 p-4 rounded-xl border border-[#CBE5D8] shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-emerald-800">Sisa Pagu Anggaran</span>
                <div class="text-lg font-extrabold text-[#293744] mt-1">Rp {{ number_format($totalPagu - $totalRealisasi, 0, ',', '.') }}</div>
            </div>
            <form action="{{ route('anggaran.index') }}" method="GET" class="flex items-center space-x-1.5 text-xs">
                <input type="number" name="year" value="{{ $year }}" class="w-20 px-2.5 py-1.5 border border-[#C4CFDA] rounded-lg bg-white font-bold">
                <button type="submit" class="px-3 py-1.5 bg-[#4E5A64] text-white rounded-lg font-semibold">Tahun</button>
            </form>
        </div>
    </div>

    <!-- Tabel Alokasi RAB -->
    <div class="bg-[#E6EFF3] rounded-2xl p-5 border border-[#D4DEE2]">
        <div class="bg-white rounded-xl border border-[#D8DCDF] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#293744]">
                    <thead class="bg-[#E1E5EC] text-[#293744] font-bold uppercase">
                        <tr>
                            <th class="px-4 py-3">Tahun</th>
                            <th class="px-4 py-3">Pos Kategori Pengeluaran</th>
                            <th class="px-4 py-3 text-right">Pagu Anggaran</th>
                            <th class="px-4 py-3 text-right">Realisasi Terpakai</th>
                            <th class="px-4 py-3 text-right">Sisa Anggaran</th>
                            <th class="px-4 py-3">Catatan</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E1E5EC]">
                        @forelse($budgets as $b)
                        @php
                            $used = (float) ($realisasiByCat[$b->category_id] ?? 0);
                            $rem = (float) $b->allocated_amount - $used;
                        @endphp
                        <tr class="hover:bg-[#F7F9FA]">
                            <td class="px-4 py-3 font-bold">{{ $b->year }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $b->category->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-right font-bold">Rp {{ number_format($b->allocated_amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-700">Rp {{ number_format($used, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $rem >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                Rp {{ number_format($rem, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-[#606B76]">{{ $b->notes ?? '-' }}</td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <div class="inline-flex items-center space-x-1.5">
                                    <button type="button"
                                        onclick="openEditRab({{ $b->id }}, {{ $b->year }}, {{ $b->category_id }}, {{ $b->allocated_amount }}, '{{ addslashes($b->notes ?? '') }}')"
                                        class="px-2.5 py-1 rounded-lg bg-[#E1E5EC] hover:bg-[#CBD2DC] text-[#293744] font-semibold">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('anggaran.destroy', $b->id) }}" method="POST" onsubmit="return confirm('Hapus alokasi anggaran ini?')">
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
                            <td colspan="7" class="px-4 py-8 text-center text-[#798897]">Belum ada alokasi RAB pada tahun {{ $year }}.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-t border-[#E1E5EC]">
                {{ $budgets->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah RAB -->
<div id="modalTambahRab" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#D8DCDF]">
        <div class="flex items-center justify-between border-b border-[#E1E5EC] pb-3 mb-4">
            <h3 class="font-bold text-sm text-[#293744]">Buat Alokasi RAB Tahunan</h3>
            <button onclick="document.getElementById('modalTambahRab').classList.add('hidden')" class="text-[#798897] hover:text-[#293744] text-lg font-bold">&times;</button>
        </div>
        <form action="{{ route('anggaran.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Tahun Anggaran</label>
                <input type="number" name="year" value="{{ $year }}" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Pos Kategori Pengeluaran</label>
                <select name="category_id" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg bg-white">
                    <option value="">-- Pilih Pos Pengeluaran --</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Pagu Anggaran (Rp)</label>
                <input type="number" name="allocated_amount" min="0" required placeholder="Contoh: 10000000" class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Catatan</label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg"></textarea>
            </div>
            <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modalTambahRab').classList.add('hidden')" class="px-4 py-2 bg-[#E1E5EC] rounded-lg font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] rounded-lg font-bold">Simpan RAB</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit RAB -->
<div id="modalEditRab" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#D8DCDF]">
        <div class="flex items-center justify-between border-b border-[#E1E5EC] pb-3 mb-4">
            <h3 class="font-bold text-sm text-[#293744]">Edit Alokasi RAB</h3>
            <button onclick="document.getElementById('modalEditRab').classList.add('hidden')" class="text-[#798897] hover:text-[#293744] text-lg font-bold">&times;</button>
        </div>
        <form id="formEditRab" method="POST" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Tahun Anggaran</label>
                <input type="number" name="year" id="editRabYear" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Pos Kategori Pengeluaran</label>
                <select name="category_id" id="editRabCat" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg bg-white">
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Pagu Anggaran (Rp)</label>
                <input type="number" name="allocated_amount" id="editRabAmount" min="0" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Catatan</label>
                <textarea name="notes" id="editRabNotes" rows="2" class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg"></textarea>
            </div>
            <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modalEditRab').classList.add('hidden')" class="px-4 py-2 bg-[#E1E5EC] rounded-lg font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] rounded-lg font-bold">Perbarui RAB</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditRab(id, year, catId, amount, notes) {
    document.getElementById('formEditRab').action = '/anggaran/' + id;
    document.getElementById('editRabYear').value = year;
    document.getElementById('editRabCat').value = catId;
    document.getElementById('editRabAmount').value = amount;
    document.getElementById('editRabNotes').value = notes;
    document.getElementById('modalEditRab').classList.remove('hidden');
}
</script>
@endsection
