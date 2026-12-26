@extends('layouts.app')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Selamat datang, '.auth()->user()->name)

@section('page_actions')
    @if($canWrite)
        <button class="btn primary" data-open="transaction-create"><svg class="icon"><use href="#i-Plus"/></svg>Catat transaksi</button>
    @else
        <a class="btn primary" href="{{ route('reports.index') }}"><svg class="icon"><use href="#i-FileText"/></svg>Buka laporan</a>
    @endif
@endsection

@section('content')
<div class="dashboard stack">
    @php
        $tahun = now()->year;
        $hitung = fn ($jenis) => number_format($totals[$jenis]['count'], 0, ',', '.').' transaksi';
    @endphp
    @include('partials.neraca', [
        'title' => 'Saldo kas '.$tahun, 'art' => true,
        'terms' => [
            ['Sisa kas '.($tahun - 1), $saldoLalu, '', '', 'dari tahun lalu'],
            ['Pemasukan '.$tahun, $totals['pemasukan']['amount'], '+', 'pemasukan', $hitung('pemasukan')],
            ['Pengeluaran '.$tahun, $totals['pengeluaran']['amount'], '−', 'pengeluaran', $hitung('pengeluaran')],
        ],
        'result' => ['Saldo kas', $saldoKas],
    ])
    <section class="visuals" aria-label="Grafik kas">
        <article class="panel flow">
            <div class="panel-head">
                <h2>Arus kas</h2>
            </div>
            <div class="graph-info">
                <span><i class="swatch pemasukan"></i>Pemasukan</span>
                <span><i class="swatch pengeluaran"></i>Pengeluaran</span>
                <span id="chart-range">{{ $charts[$period]['range'] }}</span>
            </div>
            <div class="plot" id="plot">
                <svg id="flow-chart" role="img" aria-label="Grafik pemasukan dan pengeluaran"></svg>
                <div class="plot-hint" hidden></div>
                <div class="plot-empty" hidden>Belum ada transaksi pada periode ini.</div>
            </div>
            <div class="switch" aria-label="Periode grafik">
                @foreach(['mingguan','bulanan','tahunan'] as $p)
                <a data-period="{{ $p }}" @if($p === $period) aria-current="true" @endif href="{{ route('dashboard', ['period' => $p]) }}">{{ ucfirst($p) }}</a>
                @endforeach
            </div>
        </article>
        <article class="panel breakdown">
            <div class="panel-head">
                <h2>Per kategori</h2>
                <label class="compact-select">
                    <select aria-label="Jenis transaksi per kategori" id="chart-type">
                        <option value="pengeluaran">Pengeluaran</option>
                        <option value="pemasukan">Pemasukan</option>
                    </select>
                </label>
            </div>
            <div class="composition" aria-live="polite">
                <button class="donut" type="button" data-open="composition-detail" aria-label="Lihat nominal setiap kategori">
                    <svg viewBox="0 0 160 160" id="ring" aria-hidden="true"></svg>
                    <span class="ring-center"><small>Total</small><strong data-money id="ring-total"></strong></span>
                </button>
                <button type="button" class="legend" data-open="composition-detail" title="Lihat semua kategori" id="legend"></button>
            </div>
        </article>
    </section>
    @if($anggaran['ada'])
    @php
        $tersedia = $anggaran['sisa_lalu'] + $anggaran['pagu'];
        $persen = $tersedia > 0 ? round($anggaran['realisasi'] / $tersedia * 100) : ($anggaran['realisasi'] > 0 ? 100 : 0);
    @endphp
    <section class="panel budget-use">
        <div>
            <h2>Anggaran {{ $tahun }}</h2>
            <p>Terpakai {{ $persen }}% dari anggaran dan sisa tahun lalu.</p>
        </div>
        <div class="use-bar {{ $persen > 100 ? 'over' : '' }}" role="img" aria-label="Terpakai {{ $persen }} persen"><i style="width:{{ min(100, max(0, $persen)) }}%"></i></div>
        <dl>
            <div><dt>Sisa anggaran {{ $tahun - 1 }}</dt><dd data-money>Rp {{ number_format($anggaran['sisa_lalu'], 0, ',', '.') }}</dd></div>
            <div><dt>Anggaran {{ $tahun }}</dt><dd data-money>Rp {{ number_format($anggaran['pagu'], 0, ',', '.') }}</dd></div>
            <div><dt>Terpakai</dt><dd data-money>Rp {{ number_format($anggaran['realisasi'], 0, ',', '.') }}</dd></div>
            <div class="total"><dt>Total sisa anggaran</dt><dd data-money>{{ $anggaran['sisa'] < 0 ? '−' : '' }}Rp {{ number_format(abs($anggaran['sisa']), 0, ',', '.') }}</dd></div>
        </dl>
    </section>
    @endif
    <section class="panel records">
        <div class="panel-head">
            <h2>Transaksi terbaru</h2>
            <a class="text-link" href="{{ route('reports.index', ['start_date' => $dateRange->first_date, 'end_date' => $dateRange->last_date]) }}">Lihat semua</a>
        </div>
        <div class="table-scroll">
            <table class="latest">
                <thead><tr><th>Transaksi</th><th>Kategori</th><th>Tanggal</th><th>Jenis</th><th class="num">Nominal</th></tr></thead>
                <tbody>
                    @forelse($recent as $trx)
                    <tr class="{{ $trx->type }}">
                        <td><div class="row-title">
                            <span class="type-icon"><svg class="icon"><use href="#i-{{ $trx->type === 'pemasukan' ? 'ArrowDownLeft' : 'ArrowUpRight' }}"/></svg></span>
                            <span>{{ $trx->judul }}@if($trx->rincian)<small class="ref">{{ $trx->rincian }}</small>@endif<small class="when">{{ \Carbon\Carbon::parse($trx->transaction_date)->translatedFormat('j M Y') }}</small></span>
                        </div></td>
                        <td>{{ $trx->category->name ?? 'Tanpa kategori' }}</td>
                        <td class="nowrap">{{ \Carbon\Carbon::parse($trx->transaction_date)->translatedFormat('j M Y') }}</td>
                        <td><span class="badge">{{ ucfirst($trx->type) }}</span></td>
                        <td class="num sum" data-money>{{ $trx->type === 'pemasukan' ? '+' : '−' }}Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="empty">Belum ada transaksi tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
<dialog id="composition-detail" aria-labelledby="composition-heading">
    <div class="dialog-head">
        <h2 id="composition-heading">Rincian per kategori</h2>
        @include('partials.close')
    </div>
    <div class="dialog-body">
        <p class="muted">Tahun {{ now()->year }}</p>
        <div id="composition-list"></div>
    </div>
</dialog>
@if($canWrite)
    @include('partials.transaction', ['quick' => true, 'editing' => false])
@endif
@php $chartData = compact('charts', 'composition'); @endphp
<script id="chart-data" type="application/json">@json($chartData)</script>
<script defer src="{{ route('martinus.asset', ['file' => 'charts.js', 'v' => substr((string) @md5_file(public_path('martinus/charts.js')), 0, 8)]) }}"></script>
@endsection
