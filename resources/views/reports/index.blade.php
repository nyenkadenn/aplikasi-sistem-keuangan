@extends('layouts.app')

@section('page_title', 'Laporan Kas Gereja')
@section('page_subtitle', 'Filter Export & Periode Data Dalam Waktu — Rekapitulasi pertanggungjawaban kas stasi')

@section('content')
<div class="space-y-5">
    <!-- Panel Filter Export & Periode Cepat Identik Mockup #9, #13, #15 -->
    <div class="bg-white p-5 rounded-2xl border border-[#D8DCDF] shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E1E5EC] pb-3">
            <div>
                <h3 class="text-sm font-bold text-[#293744]">Filter Export</h3>
                <p class="text-[11px] text-[#606B76]">Periode Data Dalam Waktu</p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-xs">
                <a href="{{ route('reports.index', ['preset' => 'hari_ini']) }}" class="px-3 py-1 rounded-lg bg-[#E6EFF3] hover:bg-[#A3BCD6]/50 font-semibold text-[#293744]">Hari Ini</a>
                <a href="{{ route('reports.index', ['preset' => 'minggu_ini']) }}" class="px-3 py-1 rounded-lg bg-[#E6EFF3] hover:bg-[#A3BCD6]/50 font-semibold text-[#293744]">Minggu Ini</a>
                <a href="{{ route('reports.index', ['preset' => 'bulan_ini']) }}" class="px-3 py-1 rounded-lg bg-[#E6EFF3] hover:bg-[#A3BCD6]/50 font-semibold text-[#293744]">Bulan Ini</a>
                <a href="{{ route('reports.index', ['preset' => 'tahun_ini']) }}" class="px-3 py-1 rounded-lg bg-[#E6EFF3] hover:bg-[#A3BCD6]/50 font-semibold text-[#293744]">Tahun Ini</a>
            </div>
        </div>

        <form action="{{ route('reports.index') }}" method="GET" class="flex flex-wrap items-end justify-between gap-4 text-xs">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Mulai Tanggal</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" class="px-3 py-2 border border-[#C4CFDA] rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="px-3 py-2 border border-[#C4CFDA] rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-[#4E5A64] mb-1">Jenis Arus</label>
                    <select name="type" class="px-3 py-2 border border-[#C4CFDA] rounded-lg bg-white">
                        <option value="">Semua Arus Kas</option>
                        <option value="pemasukan" {{ $typeFilter === 'pemasukan' ? 'selected' : '' }}>Pemasukan Saja</option>
                        <option value="pengeluaran" {{ $typeFilter === 'pengeluaran' ? 'selected' : '' }}>Pengeluaran Saja</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-[#4E5A64] hover:bg-[#293744] text-white font-bold rounded-lg">
                    <i class="fa-solid fa-filter mr-1"></i> Tampilkan
                </button>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reports.csv', ['start_date' => $startDate, 'end_date' => $endDate]) }}"
                    class="px-4 py-2 bg-[#E1E5EC] hover:bg-[#CBD2DC] text-[#293744] font-bold rounded-lg flex items-center">
                    <i class="fa-solid fa-file-csv mr-1.5"></i> Export CSV
                </a>
                <a href="{{ route('reports.print', ['start_date' => $startDate, 'end_date' => $endDate, 'type' => $typeFilter]) }}" target="_blank"
                    class="px-4 py-2 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] font-bold rounded-lg shadow-sm flex items-center">
                    <i class="fa-solid fa-print mr-1.5"></i> Cetak / Printout PDF
                </a>
            </div>
        </form>
    </div>

    <!-- 3 Kartu Ringkasan Periode -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-[#D8F2E4] border border-[#CBE5D8] p-4 rounded-xl">
            <span class="text-xs font-semibold text-emerald-900">Total Pemasukan Periode</span>
            <div class="text-lg font-extrabold text-[#293744] mt-1">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</div>
        </div>
        <div class="bg-[#FFDADF] border border-[#F3C5CC] p-4 rounded-xl">
            <span class="text-xs font-semibold text-rose-900">Total Pengeluaran Periode</span>
            <div class="text-lg font-extrabold text-[#293744] mt-1">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</div>
        </div>
        <div class="bg-[#E6EFF3] border border-[#C4CFDA] p-4 rounded-xl">
            <span class="text-xs font-semibold text-[#4E5A64]">Saldo Bersih Periode</span>
            <div class="text-lg font-extrabold text-[#293744] mt-1">Rp {{ number_format($saldo, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Tabel Buku Kas Laporan -->
    <div class="bg-[#E6EFF3] rounded-2xl p-5 border border-[#D4DEE2]">
        <div class="bg-white rounded-xl border border-[#D8DCDF] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#293744]">
                    <thead class="bg-[#E1E5EC] uppercase font-bold text-[#293744]">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Keterangan / Uraian</th>
                            <th class="px-4 py-3 text-right">Pemasukan</th>
                            <th class="px-4 py-3 text-right">Pengeluaran</th>
                            <th class="px-4 py-3 text-right">Saldo Berjalan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E1E5EC]">
                        @php $running = 0; @endphp
                        @forelse($transactions as $idx => $t)
                        @php
                            $running += ($t->type === 'pemasukan' ? $t->amount : -$t->amount);
                        @endphp
                        <tr class="hover:bg-[#F7F9FA]">
                            <td class="px-4 py-3 text-[#606B76]">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($t->transaction_date)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $t->category->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $t->description }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-emerald-700 whitespace-nowrap">
                                {{ $t->type === 'pemasukan' ? 'Rp ' . number_format($t->amount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-700 whitespace-nowrap">
                                {{ $t->type === 'pengeluaran' ? 'Rp ' . number_format($t->amount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold whitespace-nowrap">
                                Rp {{ number_format($running, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-[#798897]">Tidak ada transaksi pada rentang tanggal ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
