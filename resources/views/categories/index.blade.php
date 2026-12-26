@extends('layouts.app')
@section('page_title', 'Kelola Kategori Keuangan')
@section('page_actions')
    <button class="btn primary" data-open="category-create"><svg class="icon"><use href="#i-Plus"/></svg>Tambah Kategori</button>
@endsection
@section('content')
<div class="stack">
@include('partials.list-filter', ['action' => route('kategori.index'), 'placeholder' => 'Cari nama atau keterangan'])
<section class="panel records">
    <div class="panel-head">
        <div class="switch">
            @foreach(['' => 'Semua', 'pemasukan' => 'Pemasukan', 'pengeluaran' => 'Pengeluaran'] as $value => $name)
            <a href="{{ route('kategori.index', array_filter(['type' => $value, 'q' => request('q'), 'per_page' => request('per_page')])) }}" @if((request('type') ?? '') === $value) aria-current="true" @endif>{{ $name }}</a>
            @endforeach
        </div>
        <span class="count">{{ $categories->total() }} kategori</span>
    </div>
    <div class="table-scroll">
        <table class="responsive tags ledger">
            <thead><tr><th>No.</th><th>Tanggal</th><th>Kategori</th><th>Bidang</th><th>Tipe</th><th>Jumlah</th><th>Edit</th><th>Hapus</th></tr></thead>
            <tbody>
                @forelse($categories as $i => $cat)
                <tr>
                    <td class="row-index">{{ $categories->firstItem()+$i }}</td>
                    <td class="nowrap wide-only" title="Tanggal transaksi terakhir">{{ $cat->transactions_max_transaction_date ? \Carbon\Carbon::parse($cat->transactions_max_transaction_date)->format('d/m/Y') : '–' }}</td>
                    <td class="lead"><strong>{{ $cat->name }}</strong>@if($cat->description)<small>{{ $cat->description }}</small>@endif</td>
                    <td class="wide-only">{{ $bidang[$cat->id] ?? '' ?: '–' }}</td>
                    <td data-label="Tipe"><span class="badge {{ $cat->type }}">{{ ucfirst($cat->type) }}</span></td>
                    <td data-label="Jumlah" class="num">Rp {{ number_format($cat->transactions_sum_amount ?? 0, 0, ',', '.') }}<small>{{ $cat->transactions_count }} transaksi</small></td>
                    <td class="manage" colspan="2">
                        @include('partials.controls', [
                            'label' => $cat->name, 'modal' => 'category-edit', 'fields' => $cat->only(['name', 'type', 'description']),
                            'update' => route('kategori.update', $cat->id), 'destroy' => route('kategori.destroy', $cat->id),
                            'warning' => 'Hapus kategori “'.$cat->name.'”?',
                        ])
                    </td>
                </tr>
                @empty
                    <tr><td class="empty" colspan="8">Tidak ada kategori yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['items' => $categories])
</section>
</div>
@foreach(['create' => 'Tambah kategori', 'edit' => 'Edit kategori'] as $mode => $title)
<dialog id="category-{{ $mode }}" aria-labelledby="cat-{{ $mode }}">
    <div class="dialog-head">
        <h2 id="cat-{{ $mode }}">{{ $title }}</h2>
        @include('partials.close')
    </div>
    <form class="dialog-body form-stack" action="{{ route('kategori.store') }}" method="post">
        @csrf
        @if($mode === 'edit')
            @method('PUT')
        @endif
        <label class="field">Nama kategori<input type="text" name="name" maxlength="100" required placeholder="Contoh Kolekte mingguan"></label>
        <label class="field">Jenis transaksi
            <select name="type" required><option value="pemasukan">Pemasukan</option><option value="pengeluaran">Pengeluaran</option></select>
        </label>
        <label class="field">Keterangan (opsional)<textarea name="description" maxlength="255" rows="3"></textarea></label>
        @include('partials.submit', ['submit' => 'Simpan kategori'])
    </form>
</dialog>
@endforeach
@endsection
