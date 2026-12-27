@extends('layouts.app')
@section('page_title', 'Arus '.ucfirst($type))
@section('page_actions')
    <button class="btn primary" data-open="transaction-create"><svg class="icon"><use href="#i-Plus"/></svg>Tambah {{ ucfirst($type) }}</button>
@endsection
@section('content')
@php
    $tgl = fn ($nama) => request($nama) ? \Carbon\Carbon::parse(request($nama))->format('d/m/Y') : null;
    $saringan = implode(', ', array_filter([
        request('q') ? '“'.request('q').'”' : null,
        $tgl('start_date') ? 'dari '.$tgl('start_date') : null,
        $tgl('end_date') ? 'sampai '.$tgl('end_date') : null,
        $categories->firstWhere('id', request('category_id'))?->name,
    ]));
@endphp
<div class="stack">
    <form action="{{ route('transactions.index', $type) }}" method="get" class="panel filters foldable" data-dates>
        <button type="button" class="fold-toggle" data-fold aria-expanded="false"><svg class="icon"><use href="#i-ListFilter"/></svg><span>Cari dan saring @if($saringan)<small>{{ $saringan }}</small>@endif</span><svg class="icon caret"><use href="#i-ChevronDown"/></svg></button>
        <label class="field search">Pencarian<input type="search" name="q" placeholder="Cari keterangan" value="{{ request('q') }}"></label>
        @include('partials.quick-period')
        <label class="field">Tanggal awal<input type="date" name="start_date" value="{{ request('start_date') }}"></label>
        <label class="field">Tanggal akhir<input type="date" name="end_date" value="{{ request('end_date') }}"></label>
        <label class="field">Kategori
            <select name="category_id">
                <option value="">Semua kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="actions">
            <button class="btn primary"><svg class="icon"><use href="#i-ListFilter"/></svg>Terapkan</button>
            <a class="btn" href="{{ route('transactions.index', $type) }}" title="Hapus filter" aria-label="Hapus filter"><svg class="icon"><use href="#i-RotateCcw"/></svg></a>
        </div>
    </form>
    <section class="panel records {{ $type }}">
        <div class="panel-head">
            <h2>Daftar {{ $type }} <small class="count">{{ $transactions->total() }} transaksi</small></h2>
            <div class="filtered-total"><span>Total {{ $type }}</span><strong class="sum">Rp {{ number_format($totalNominal, 0, ',', '.') }}</strong>@if($sisaLalu > 0)<small>termasuk sisa kas tahun lalu Rp {{ number_format($sisaLalu, 0, ',', '.') }}</small>@endif</div>
        </div>
        <div class="table-scroll">
            <table class="responsive entries ledger">
                <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Jumlah</th><th>Bidang</th><th>Diinput oleh</th><th>Edit</th><th>Hapus</th></tr></thead>
                <tbody>
                @forelse($transactions as $t)
                    <tr>
                        <td class="nowrap when" data-label="Tanggal">{{ \Carbon\Carbon::parse($t->transaction_date)->format('d/m/Y') }}</td>
                        <td class="lead">
                            <strong>{{ $t->judul }}</strong>
                            <small>{{ $t->category->name ?? 'Tanpa kategori' }}{{ $t->bukti ? ', bukti '.$t->bukti : '' }}</small>
                            @if($t->proof_file)
                            <small><a href="{{ route('transactions.proof', $t->id) }}" target="_blank" rel="noopener"><svg class="icon"><use href="#i-Paperclip"/></svg>Lihat bukti</a></small>
                            @endif
                        </td>
                        <td class="num sum money" data-label="Jumlah">Rp {{ number_format($t->amount, 0, ',', '.') }}</td>
                        <td class="cat" data-label="Bidang">{{ $t->bidang ?: '–' }}</td>
                        <td class="wide-only" data-label="Diinput oleh">{{ $t->user->name ?? 'Tidak tersedia' }}</td>
                        <td class="manage" colspan="2">
                            @include('partials.controls', [
                                'modal' => 'transaction-edit', 'label' => $t->judul,
                                'fields' => $t->only(['transaction_date', 'category_id', 'amount', 'bidang', 'bukti']) + ['description' => $t->judul],
                                'update' => route('transactions.update', $t->id), 'destroy' => route('transactions.destroy', $t->id),
                                'warning' => 'Hapus transaksi “'.$t->judul.'”? Jumlah ini akan dihapus dari buku kas.',
                            ])
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Tidak ada {{ $type }} yang sesuai.@if($saringan) <a class="text-link" href="{{ route('transactions.index', $type) }}">Hapus filter</a>@endif</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['items' => $transactions])
    </section>
</div>
@include('partials.transaction', ['editing' => false])
@include('partials.transaction', ['editing' => true])
@endsection
