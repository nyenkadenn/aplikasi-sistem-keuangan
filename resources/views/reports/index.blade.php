@extends('layouts.app')
@section('page_title', 'Laporan kas')
@php $filters = ['start_date' => $startDate, 'end_date' => $endDate, 'type' => $typeFilter]; @endphp
@section('page_actions')
    <a class="btn" href="{{ route('reports.csv', $filters) }}" download><svg class="icon"><use href="#i-Download"/></svg>Unduh CSV</a>
    <a class="btn primary" href="{{ route('reports.print', $filters) }}" target="_blank" rel="noopener"><svg class="icon"><use href="#i-Printer"/></svg>Cetak PDF</a>
@endsection
@section('content')
<div class="stack">
    <section class="panel report-filter">
        <div class="panel-head">
            <h2>Periode laporan</h2>
            <div class="switch">
                @foreach(['hari_ini' => 'Hari ini', 'minggu_ini' => 'Minggu ini', 'bulan_ini' => 'Bulan ini', 'tahun_ini' => 'Tahun ini'] as $key => $title)
                    <a href="{{ route('reports.index', ['preset' => $key, 'type' => $typeFilter]) }}" @if(request('preset', request()->filled('start_date') ? '' : 'tahun_ini') === $key) aria-current="true" @endif>{{ $title }}</a>
                @endforeach
            </div>
        </div>
        <form method="get" action="{{ route('reports.index') }}" class="filters" data-dates>
            <label class="field">Dari tanggal<input name="start_date" type="date" value="{{ $startDate }}" required></label>
            <label class="field">Sampai tanggal<input name="end_date" type="date" value="{{ $endDate }}" required></label>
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
    @include('partials.summary', ['in' => $totalPemasukan, 'out' => $totalPengeluaran] + ($filtered ? [] : ['opening' => $saldoAwal]))
    <section class="panel records">
        <div class="panel-head">
            <div><h2>Buku kas</h2><p>{{ \Carbon\Carbon::parse($startDate)->translatedFormat('j M Y') }} – {{ \Carbon\Carbon::parse($endDate)->translatedFormat('j M Y') }}</p></div>
            <span class="count">{{ $transactions->count() }} transaksi</span>
        </div>
        <div class="table-scroll">
            <table class="responsive entries ledger">
                <thead><tr><th>No.</th><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="num">Pemasukan</th><th class="num">Pengeluaran</th><th class="num">Saldo berjalan</th></tr></thead>
                <tbody>
                @php $running = $saldoAwal; @endphp
                @unless($filtered)
                    <tr>
                        <td class="row-index"></td>
                        <td class="nowrap when" data-label="Tanggal">{{ \Carbon\Carbon::parse($startDate)->translatedFormat('j M Y') }}</td>
                        <td class="lead" colspan="4"><strong>Saldo awal (sisa periode sebelumnya)</strong></td>
                        <td class="num money" data-label="Saldo awal"><strong>Rp {{ number_format($saldoAwal, 0, ',', '.') }}</strong></td>
                    </tr>
                @endunless
                @forelse($transactions as $i => $t)
                    @php $running += $t->type === 'pemasukan' ? $t->amount : -$t->amount; @endphp
                    <tr>
                        <td class="row-index">{{ $i+1 }}</td>
                        <td class="nowrap when" data-label="Tanggal">{{ \Carbon\Carbon::parse($t->transaction_date)->translatedFormat('j M Y') }}</td>
                        <td class="cat" data-label="Kategori">{{ $t->category->name ?? 'Tanpa kategori' }}</td>
                        <td class="lead"><strong>{{ $t->judul }}</strong>@if($t->rincian)<small>{{ $t->rincian }}</small>@endif</td>
                        <td class="num sum pemasukan {{ $t->type === 'pemasukan' ? 'money' : 'nil' }}" data-label="Pemasukan">{{ $t->type === 'pemasukan' ? 'Rp '.number_format($t->amount, 0, ',', '.') : '–' }}</td>
                        <td class="num sum pengeluaran {{ $t->type === 'pengeluaran' ? 'money' : 'nil' }}" data-label="Pengeluaran">{{ $t->type === 'pengeluaran' ? 'Rp '.number_format($t->amount, 0, ',', '.') : '–' }}</td>
                        <td class="num running" data-label="Saldo"><strong>Rp {{ number_format($running, 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="7">Tidak ada transaksi yang sesuai dengan periode dan jenis yang dipilih.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
