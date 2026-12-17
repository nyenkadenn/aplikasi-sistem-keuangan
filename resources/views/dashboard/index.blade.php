@extends('layouts.app')

@php
    $roleTitle = auth()->user()->role === 'admin' ? 'Admin' : (auth()->user()->role === 'bendahara' ? 'Bendahara' : 'Ketua Stasi');
@endphp

@section('page_title', 'Dashboard')
@section('page_subtitle', 'Selamat Datang, ' . $roleTitle)

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<div class="bg-[#E6EFF3] rounded-2xl p-6 sm:p-8 shadow-sm border border-[#D4DEE2] space-y-8">
    <!-- 2 Kartu Utama Identik Mockup: Pemasukan (#D8F2E4) & Pengeluaran (#FFDADF) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-10 max-w-4xl mx-auto">
        <!-- Kartu Pemasukan -->
        <div class="rounded-2xl overflow-hidden shadow-sm border border-[#CBE5D8] bg-white">
            <div class="px-5 py-3 bg-white flex items-center justify-between border-b border-slate-100">
                <div class="flex items-center space-x-2.5">
                    <i class="fa-solid fa-arrow-up text-emerald-600 text-sm"></i>
                    <span class="font-bold text-sm text-[#293744]">Pemasukan</span>
                </div>
                <span class="text-[11px] font-semibold text-[#606B76]">Kas Masuk</span>
            </div>
            <div class="px-6 py-6 bg-[#D8F2E4] flex items-center justify-between">
                <span class="text-xl sm:text-2xl font-extrabold text-[#293744]">
                    Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
                </span>
                <i class="fa-solid fa-coins text-2xl text-emerald-700/40"></i>
            </div>
        </div>

        <!-- Kartu Pengeluaran -->
        <div class="rounded-2xl overflow-hidden shadow-sm border border-[#F3C5CC] bg-white">
            <div class="px-5 py-3 bg-[#FD6176] text-white flex items-center justify-between">
                <div class="flex items-center space-x-2.5">
                    <i class="fa-solid fa-arrow-down text-white text-sm"></i>
                    <span class="font-bold text-sm">Pengeluaran</span>
                </div>
                <span class="text-[11px] font-semibold text-white/90">Kas Keluar</span>
            </div>
            <div class="px-6 py-6 bg-[#FFDADF] flex items-center justify-between">
                <span class="text-xl sm:text-2xl font-extrabold text-[#293744]">
                    Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
                </span>
                <i class="fa-solid fa-hand-holding-dollar text-2xl text-[#FD4760]/40"></i>
            </div>
        </div>
    </div>

    <!-- Grafik Gelombang Area (Smooth Wave Chart) Identik Mockup -->
    <div class="bg-white/70 rounded-2xl p-4 sm:p-6 border border-[#D4DEE2]">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div class="text-xs font-bold text-[#4E5A64]">
                Grafik Arus Kas ({{ ucfirst($period) }})
            </div>
            <div class="text-xs font-bold text-[#293744] bg-white px-3 py-1 rounded-lg border border-[#D8DCDF]">
                Saldo Bersih: Rp {{ number_format($saldoKas, 0, ',', '.') }}
            </div>
        </div>

        <div class="h-64 sm:h-72">
            <canvas id="kasWaveChart"></canvas>
        </div>

        <!-- Tab Periode Identik Mockup: Mingguan | Bulanan | Tahunan -->
        <div class="mt-5 flex items-center justify-around max-w-xl mx-auto text-xs sm:text-sm font-bold">
            <a href="{{ route('dashboard', ['period' => 'mingguan']) }}"
                class="px-5 py-1.5 rounded-full transition {{ $period === 'mingguan' ? 'bg-[#D4DEE2] text-[#293744] shadow-inner' : 'text-[#606B76] hover:bg-white/80' }}">
                Mingguan
            </a>
            <a href="{{ route('dashboard', ['period' => 'bulanan']) }}"
                class="px-5 py-1.5 rounded-full transition {{ $period === 'bulanan' ? 'bg-[#D4DEE2] text-[#293744] shadow-inner' : 'text-[#606B76] hover:bg-white/80' }}">
                Bulanan
            </a>
            <a href="{{ route('dashboard', ['period' => 'tahunan']) }}"
                class="px-5 py-1.5 rounded-full transition {{ $period === 'tahunan' ? 'bg-[#D4DEE2] text-[#293744] shadow-inner' : 'text-[#606B76] hover:bg-white/80' }}">
                Tahunan
            </a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('kasWaveChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($labels),
            datasets: [
                {
                    label: 'Pemasukan',
                    data: @json($incomeSeries),
                    borderColor: '#2EAD7B',
                    backgroundColor: 'rgba(182, 232, 207, 0.6)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.45,
                    pointRadius: 3
                },
                {
                    label: 'Pengeluaran',
                    data: @json($expenseSeries),
                    borderColor: '#FD4760',
                    backgroundColor: 'rgba(253, 97, 118, 0.35)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.45,
                    pointRadius: 3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', labels: { boxWidth: 14, font: { size: 11, weight: 'bold' } } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(41, 55, 68, 0.06)' },
                    ticks: { font: { size: 11 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11, weight: '600' } }
                }
            }
        }
    });
});
</script>
@endsection
