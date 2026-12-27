@extends('layouts.app')
@section('page_title', 'Laporan Keuangan Stasi')
@php
    $filters = ['start_date' => $startDate, 'end_date' => $endDate, 'type' => $typeFilter];
    $rupiah = fn ($nilai) => ($nilai < 0 ? '−' : '') . 'Rp ' . number_format(abs($nilai), 0, ',', '.');
@endphp
@section('page_actions')
    <a class="btn" href="{{ route('reports.csv', $filters) }}" download><svg class="icon"><use href="#i-Download"/></svg>Unduh CSV</a>
    <a class="btn primary" href="{{ route('reports.print', $filters) }}" target="_blank" rel="noopener"><svg class="icon"><use href="#i-Printer"/></svg>Cetak Laporan</a>
@endsection
@section('content')
<div class="stack">
    <section class="panel report-filter">
        <form method="get" action="{{ route('reports.index') }}" class="filters" data-dates>
            @include('partials.quick-period')
            <label class="field">Tanggal awal<input name="start_date" type="date" value="{{ $startDate }}" required></label>
            <label class="field">Tanggal akhir<input name="end_date" type="date" value="{{ $endDate }}" required></label>
            <label class="field">Jenis transaksi
                <select name="type">
                    <option value="">Semua transaksi</option>
                    <option value="pemasukan" @selected($typeFilter === 'pemasukan')>Pemasukan</option>
                    <option value="pengeluaran" @selected($typeFilter === 'pengeluaran')>Pengeluaran</option>
                </select>
            </label>
            <button class="btn primary">Tampilkan</button>
        </form>
    </section>
    <section class="panel records report">
        <div class="report-head">
            <h2>Laporan Arus Kas</h2>
            <p>Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('j F Y') }} – {{ \Carbon\Carbon::parse($endDate)->translatedFormat('j F Y') }}</p>
        </div>
        <dl class="report-totals">
            @unless($filtered)<div><dt>Saldo Awal</dt><dd>{{ $rupiah($saldoAwal) }}</dd></div>@endunless
            <div class="pemasukan"><dt>Total Pemasukan (+)</dt><dd>{{ $rupiah($totalPemasukan) }}</dd></div>
            <div class="pengeluaran"><dt>Total Pengeluaran (−)</dt><dd>{{ $rupiah($totalPengeluaran) }}</dd></div>
            @unless($filtered)<div class="akhir"><dt>Saldo Akhir</dt><dd>{{ $rupiah($saldo) }}</dd></div>@endunless
        </dl>
        <div class="panel-head">
            <h3>Rincian Transaksi</h3>
            <span class="count">{{ $transactions->count() }} transaksi</span>
        </div>
        <div class="table-scroll">
            <table class="responsive entries ledger">
                <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Bidang</th><th>Kategori</th><th>Pemasukan</th><th>Pengeluaran</th></tr></thead>
                @php $perBulan = $transactions->groupBy(fn ($t) => \Carbon\Carbon::parse($t->transaction_date)->format('Y-m')); @endphp
                {{-- Di HP setiap bulan dilipat; di layar lebar baris judul bulan tidak tampil. --}}
                @forelse($perBulan as $bulan => $isi)
                @php $jumlah = $isi->groupBy('type')->map->sum('amount'); @endphp
                <tbody class="foldable {{ $perBulan->count() === 1 ? 'open' : '' }}">
                    <tr class="fold-toggle month"><td colspan="6">
                        <button type="button" data-fold aria-expanded="{{ $perBulan->count() === 1 ? 'true' : 'false' }}">
                            <span><strong>{{ \Carbon\Carbon::parse($bulan.'-01')->translatedFormat('F Y') }}</strong><small>{{ $isi->count() }} transaksi</small></span>
                            <span class="month-sums">
                                @foreach(['pemasukan' => '+', 'pengeluaran' => '−'] as $jenis => $tanda)
                                @if(isset($jumlah[$jenis]))<span class="sum {{ $jenis }}">{{ $tanda }}{{ $rupiah($jumlah[$jenis]) }}</span>@endif
                                @endforeach
                            </span>
                            <svg class="icon caret"><use href="#i-ChevronDown"/></svg>
                        </button>
                    </td></tr>
                    @foreach($isi as $t)
                    <tr>
                        <td class="nowrap when" data-label="Tanggal">{{ \Carbon\Carbon::parse($t->transaction_date)->format('d/m/Y') }}</td>
                        <td class="lead"><strong>{{ $t->judul }}</strong></td>
                        <td class="bidang {{ $t->bidang ? '' : 'nil' }}" data-label="Bidang">{{ $t->bidang ?: '–' }}</td>
                        <td class="cat" data-label="Kategori">{{ $t->category->name ?? 'Tanpa kategori' }}</td>
                        <td class="num sum pemasukan {{ $t->type === 'pemasukan' ? 'money' : 'nil' }}" data-label="Pemasukan">{{ $t->type === 'pemasukan' ? $rupiah($t->amount) : '–' }}</td>
                        <td class="num sum pengeluaran {{ $t->type === 'pengeluaran' ? 'money' : 'nil' }}" data-label="Pengeluaran">{{ $t->type === 'pengeluaran' ? $rupiah($t->amount) : '–' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                @empty
                <tbody><tr><td class="empty" colspan="6">Tidak ada transaksi yang sesuai dengan periode dan jenis yang dipilih.</td></tr></tbody>
                @endforelse
                <tfoot><tr><th colspan="4">Total Periode ini</th><th class="num">{{ $rupiah($totalPemasukan) }}</th><th class="num">{{ $rupiah($totalPengeluaran) }}</th></tr></tfoot>
            </table>
        </div>
    </section>
</div>
@endsection
