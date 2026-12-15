@extends('layouts.app')

@section('page_title', 'Arus ' . ucfirst($type))
@section('page_subtitle', 'Pencatatan dan rekapitulasi data ' . $type . ' kas Gereja St. Martinus Selorejo')

@section('page_actions')
<button onclick="document.getElementById('modalTambahTrx').classList.remove('hidden')"
    class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] font-bold text-xs rounded-xl shadow-sm flex items-center transition">
    <i class="fa-solid fa-plus mr-2"></i> Tambah {{ ucfirst($type) }}
</button>
@endsection

@section('content')
<div class="bg-[#E6EFF3] rounded-2xl p-5 border border-[#D4DEE2] space-y-4">
    <!-- Bar Filter Tanggal, Kategori, Pencarian, & Total -->
    <div class="bg-white p-4 rounded-xl border border-[#D8DCDF] flex flex-wrap items-end justify-between gap-3 text-xs">
        <form action="{{ route('transactions.index', $type) }}" method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="px-3 py-1.5 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="px-3 py-1.5 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Kategori</label>
                <select name="category_id" class="px-3 py-1.5 border border-[#C4CFDA] rounded-lg bg-white">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Cari Uraian</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Kata kunci..." class="px-3 py-1.5 border border-[#C4CFDA] rounded-lg">
            </div>
            <button type="submit" class="px-4 py-1.5 bg-[#4E5A64] hover:bg-[#293744] text-white font-semibold rounded-lg">Filter</button>
            <a href="{{ route('transactions.index', $type) }}" class="px-3 py-1.5 bg-[#E1E5EC] hover:bg-[#CBD2DC] text-[#293744] font-semibold rounded-lg">Reset</a>
        </form>

        <div class="px-4 py-2 rounded-xl {{ $type === 'pemasukan' ? 'bg-[#D8F2E4]' : 'bg-[#FFDADF]' }} font-bold text-[#293744]">
            Total {{ ucfirst($type) }}: Rp {{ number_format($totalNominal, 0, ',', '.') }}
        </div>
    </div>

    <!-- Tabel Data Transaksi -->
    <div class="bg-white rounded-xl border border-[#D8DCDF] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#293744]">
                <thead class="bg-[#E1E5EC] text-[#293744] font-bold uppercase">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Keterangan / Uraian</th>
                        <th class="px-4 py-3 text-right">Jumlah (Rp)</th>
                        <th class="px-4 py-3 text-center">Petugas</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1E5EC]">
                    @forelse($transactions as $idx => $trx)
                    <tr class="hover:bg-[#F7F9FA]">
                        <td class="px-4 py-3 text-[#606B76]">{{ $transactions->firstItem() + $idx }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($trx->transaction_date)->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $trx->category->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            {{ $trx->description }}
                            @if($trx->proof_file)
                                <span class="ml-1 inline-block px-1.5 py-0.5 text-[10px] rounded bg-[#E6EFF3] text-[#4E5A64]" title="Bukti terlampir">
                                    <i class="fa-solid fa-paperclip"></i> Bukti
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-bold whitespace-nowrap {{ $type === 'pemasukan' ? 'text-emerald-700' : 'text-rose-700' }}">
                            Rp {{ number_format($trx->amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-center text-[#606B76]">{{ $trx->user->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                                <button type="button"
                                    onclick="openEditTrx({{ $trx->id }}, '{{ $trx->transaction_date }}', {{ $trx->category_id }}, {{ $trx->amount }}, '{{ addslashes($trx->description) }}')"
                                    class="px-2.5 py-1 rounded-lg bg-[#E1E5EC] hover:bg-[#CBD2DC] text-[#293744] font-semibold" title="Edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form action="{{ route('transactions.destroy', $trx->id) }}" method="POST" onsubmit="return confirm('Hapus data transaksi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#FFDADF] hover:bg-[#FD6176] hover:text-white text-[#9f1239] font-semibold" title="Hapus">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-[#798897]">Belum ada data {{ $type }} ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-[#E1E5EC]">
            {{ $transactions->withQueryString()->links() }}
        </div>
    </div>
</div>

<!-- Modal Tambah Transaksi -->
<div id="modalTambahTrx" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#D8DCDF]">
        <div class="flex items-center justify-between border-b border-[#E1E5EC] pb-3 mb-4">
            <h3 class="font-bold text-sm text-[#293744]">Tambah Data {{ ucfirst($type) }}</h3>
            <button onclick="document.getElementById('modalTambahTrx').classList.add('hidden')" class="text-[#798897] hover:text-[#293744] text-lg font-bold">&times;</button>
        </div>
        <form action="{{ route('transactions.store', $type) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Tanggal Transaksi</label>
                <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Kategori</label>
                <select name="category_id" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg bg-white">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Nominal (Rp)</label>
                <input type="number" name="amount" min="100" required placeholder="Contoh: 250000" class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Keterangan / Uraian</label>
                <textarea name="description" rows="2" required placeholder="Rincian transaksi..." class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg"></textarea>
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Bukti Nota / Kwitansi (Opsional)</label>
                <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs">
            </div>
            <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modalTambahTrx').classList.add('hidden')" class="px-4 py-2 bg-[#E1E5EC] rounded-lg font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] rounded-lg font-bold">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Transaksi -->
<div id="modalEditTrx" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#D8DCDF]">
        <div class="flex items-center justify-between border-b border-[#E1E5EC] pb-3 mb-4">
            <h3 class="font-bold text-sm text-[#293744]">Edit Data {{ ucfirst($type) }}</h3>
            <button onclick="document.getElementById('modalEditTrx').classList.add('hidden')" class="text-[#798897] hover:text-[#293744] text-lg font-bold">&times;</button>
        </div>
        <form id="formEditTrx" method="POST" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Tanggal Transaksi</label>
                <input type="date" name="transaction_date" id="editDate" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Kategori</label>
                <select name="category_id" id="editCategory" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg bg-white">
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Nominal (Rp)</label>
                <input type="number" name="amount" id="editAmount" min="100" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-[#4E5A64] mb-1">Keterangan / Uraian</label>
                <textarea name="description" id="editDesc" rows="2" required class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg"></textarea>
            </div>
            <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modalEditTrx').classList.add('hidden')" class="px-4 py-2 bg-[#E1E5EC] rounded-lg font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] rounded-lg font-bold">Perbarui Data</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditTrx(id, date, catId, amount, desc) {
    document.getElementById('formEditTrx').action = '/transaksi/item/' + id;
    document.getElementById('editDate').value = date;
    document.getElementById('editCategory').value = catId;
    document.getElementById('editAmount').value = amount;
    document.getElementById('editDesc').value = desc;
    document.getElementById('modalEditTrx').classList.remove('hidden');
}
</script>
@endsection
