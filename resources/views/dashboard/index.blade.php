@extends('layouts.app')
@section('page_title', 'Ringkasan keuangan')

@section('page_actions')
    @if($canWrite)
        <button class="btn primary" data-open="transaction-create"><svg class="icon"><use href="#i-Plus"/></svg>Catat transaksi</button>
    @else
        <a class="btn primary" href="{{ route('reports.index') }}"><svg class="icon"><use href="#i-FileText"/></svg>Buka laporan</a>
    @endif
@endsection

@section('content')
<div class="dashboard stack">
    <section class="totals" aria-label="Ringkasan seluruh periode">
        <article class="metric balance">
            <div class="metric-head">
                <svg class="icon"><use href="#i-Wallet"/></svg>Saldo kas
                <button type="button" id="hide-amounts" aria-label="Sembunyikan nominal" title="Sembunyikan nominal" aria-pressed="false" class="icon-btn">
                    <svg class="icon"><use href="#i-Eye"/></svg>
                </button>
            </div>
            <strong class="amount" data-money>Rp {{ number_format($saldoKas, 0, ',', '.') }}</strong>
            <div class="metric-foot"><span>Termasuk sisa kas tahun lalu <b data-money>Rp {{ number_format($saldoLalu, 0, ',', '.') }}</b></span></div>
        </article>
        @foreach(['pemasukan', 'pengeluaran'] as $type)
            <article class="metric panel {{ $type }}">
                <div class="metric-head">
                    <span class="type-icon"><svg class="icon"><use href="#i-{{ $type === 'pemasukan' ? 'ArrowDownLeft' : 'ArrowUpRight' }}"/></svg></span>
                    <span><span class="total-prefix">Total </span>{{ $type }}</span>
                </div>
                <strong class="amount" data-money>Rp {{ number_format($totals[$type]['amount'], 0, ',', '.') }}</strong>
                <div class="metric-foot">{{ number_format($totals[$type]['count'], 0, ',', '.') }} transaksi
                    <svg class="sparkline" data-spark="{{ $type }}" role="img" aria-label="Tren {{ $type }} bulanan tahun ini"></svg>
                </div>
            </article>
        @endforeach
    </section>
    @if($anggaran['ada'])
    <section class="panel overview" aria-label="Sisa anggaran {{ now()->year }}">
        <div><span>Sisa anggaran tahun lalu</span><strong data-money>Rp {{ number_format($anggaran['sisa_lalu'], 0, ',', '.') }}</strong></div>
        <div><span>Anggaran {{ now()->year }}</span><strong data-money>Rp {{ number_format($anggaran['pagu'], 0, ',', '.') }}</strong></div>
        <div><span>Realisasi {{ now()->year }}</span><strong data-money>Rp {{ number_format($anggaran['realisasi'], 0, ',', '.') }}</strong></div>
        <div><span><svg class="icon"><use href="#i-Wallet"/></svg>Total sisa anggaran</span><strong data-money>Rp {{ number_format($anggaran['sisa'], 0, ',', '.') }}</strong></div>
    </section>
    @endif
    <section class="visuals" aria-label="Grafik kas">
        <article class="panel flow">
            <div class="panel-head">
                <h2>Arus kas</h2>
                <div class="switch" aria-label="Periode grafik">
                    @foreach(['mingguan','bulanan','tahunan'] as $p)
                    <a data-period="{{ $p }}" @if($p === $period) aria-current="true" @endif href="{{ route('dashboard', ['period' => $p]) }}">{{ ucfirst($p) }}</a>
                    @endforeach
                </div>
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
        </article>
        <article class="panel breakdown">
            <div class="panel-head">
                <h2>Komposisi kas</h2>
                <label class="compact-select">
                    <select aria-label="Jenis komposisi kas" id="chart-type">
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
                            <span>{{ $trx->description }}<small>{{ \Carbon\Carbon::parse($trx->transaction_date)->translatedFormat('j M Y') }}</small></span>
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
        <p class="muted">Seluruh periode</p>
        <div id="composition-list"></div>
    </div>
</dialog>
@if($canWrite)
    @include('partials.transaction', ['quick' => true, 'editing' => false])
@endif
@php $chartData = compact('charts', 'composition'); @endphp
<script id="chart-data" type="application/json">@json($chartData)</script>
<script defer src="{{ route('martinus.asset', 'charts.js') }}"></script>
@endsection
