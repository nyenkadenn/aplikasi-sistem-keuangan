@extends('layouts.app')

@php
    $roleTitle = auth()->user()->role === 'admin' ? 'Administrator' : (auth()->user()->role === 'bendahara' ? 'Bendahara' : 'Ketua Stasi');
@endphp

@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan posisi dan pergerakan kas Gereja St. Martinus Selorejo.')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<div class="dashboard-layout">
    <section class="dashboard-welcome">
        <div>
            <span class="section-overline">IKHTISAR KEUANGAN</span>
            <h2>Selamat datang, {{ $roleTitle }}.</h2>
            <p>Berikut gambaran singkat kondisi keuangan yang tercatat dalam sistem.</p>
        </div>
        <div class="dashboard-date">
            <i class="fa-regular fa-calendar"></i>
            <span>{{ \Carbon\Carbon::now()->format('d/m/Y') }}</span>
        </div>
    </section>

    <section class="financial-summary" aria-label="Ringkasan keuangan">
        <article class="summary-card summary-card-balance">
            <div class="summary-card-top">
                <span class="summary-label">Saldo bersih</span>
                <span class="summary-icon"><i class="fa-solid fa-wallet"></i></span>
            </div>
            <strong class="summary-value">Rp {{ number_format($saldoKas, 0, ',', '.') }}</strong>
            <span class="summary-footnote">Pemasukan dikurangi pengeluaran</span>
        </article>

        <article class="summary-card">
            <div class="summary-card-top">
                <span class="summary-label">Total pemasukan</span>
                <span class="summary-icon summary-icon-income"><i class="fa-solid fa-arrow-down-to-line"></i></span>
            </div>
            <strong class="summary-value">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</strong>
            <span class="summary-footnote">Akumulasi kas masuk</span>
        </article>

        <article class="summary-card">
            <div class="summary-card-top">
                <span class="summary-label">Total pengeluaran</span>
                <span class="summary-icon summary-icon-expense"><i class="fa-solid fa-arrow-up-from-line"></i></span>
            </div>
            <strong class="summary-value">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</strong>
            <span class="summary-footnote">Akumulasi kas keluar</span>
        </article>
    </section>

    <section class="panel cashflow-panel">
        <div class="panel-heading cashflow-heading">
            <div>
                <span class="section-overline">ANALISIS ARUS KAS</span>
                <h3>Pergerakan pemasukan & pengeluaran</h3>
                <p>Perbandingan transaksi berdasarkan periode yang dipilih.</p>
            </div>
            <nav class="period-switch" aria-label="Pilih periode grafik">
                <a href="{{ route('dashboard', ['period' => 'mingguan']) }}" class="{{ $period === 'mingguan' ? 'is-current' : '' }}">Mingguan</a>
                <a href="{{ route('dashboard', ['period' => 'bulanan']) }}" class="{{ $period === 'bulanan' ? 'is-current' : '' }}">Bulanan</a>
                <a href="{{ route('dashboard', ['period' => 'tahunan']) }}" class="{{ $period === 'tahunan' ? 'is-current' : '' }}">Tahunan</a>
            </nav>
        </div>

        <div class="cashflow-chart-wrap">
            <canvas id="kasWaveChart" aria-label="Grafik perbandingan pemasukan dan pengeluaran"></canvas>
        </div>

        <div class="chart-foot">
            <span><i class="chart-dot chart-dot-income"></i> Pemasukan</span>
            <span><i class="chart-dot chart-dot-expense"></i> Pengeluaran</span>
            <span class="chart-period-label">Periode: {{ ucfirst($period) }}</span>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('kasWaveChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const formatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    });

    new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: @json($labels),
            datasets: [
                {
                    label: 'Pemasukan',
                    data: @json($incomeSeries),
                    borderColor: '#31584F',
                    backgroundColor: 'rgba(49, 88, 79, 0.08)',
                    borderWidth: 2.5,
                    pointRadius: 2.5,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#31584F',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    fill: true,
                    tension: 0.32
                },
                {
                    label: 'Pengeluaran',
                    data: @json($expenseSeries),
                    borderColor: '#B28B53',
                    backgroundColor: 'rgba(178, 139, 83, 0.06)',
                    borderWidth: 2.5,
                    pointRadius: 2.5,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#B28B53',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    fill: true,
                    tension: 0.32
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#203A3A',
                    padding: 12,
                    titleFont: { family: 'DM Sans', size: 12, weight: '700' },
                    bodyFont: { family: 'DM Sans', size: 12 },
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + formatter.format(context.parsed.y || 0);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: '#ECEEEA', drawTicks: false },
                    ticks: {
                        color: '#7B857F',
                        padding: 12,
                        font: { family: 'DM Sans', size: 11 },
                        callback: function(value) {
                            if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1).replace('.', ',') + ' jt';
                            if (value >= 1000) return 'Rp ' + (value / 1000).toFixed(0) + ' rb';
                            return 'Rp ' + value;
                        }
                    }
                },
                x: {
                    border: { display: false },
                    grid: { display: false },
                    ticks: {
                        color: '#7B857F',
                        padding: 10,
                        font: { family: 'DM Sans', size: 11, weight: '500' }
                    }
                }
            }
        }
    });
});
</script>
@endsection
