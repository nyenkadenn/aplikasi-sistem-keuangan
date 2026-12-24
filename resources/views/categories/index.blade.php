@extends('layouts.app')
@section('page_title', 'Kategori transaksi')
@section('page_actions')
    <button class="btn primary" data-open="category-create"><svg class="icon"><use href="#i-Plus"/></svg>Tambah kategori</button>
@endsection
@section('content')
<section class="panel records">
    <div class="panel-head">
        <div class="switch">
            @foreach(['' => 'Semua', 'pemasukan' => 'Pemasukan', 'pengeluaran' => 'Pengeluaran'] as $value => $name)
            <a href="{{ route('kategori.index', $value ? ['type' => $value] : []) }}" @if((request('type') ?? '') === $value) aria-current="true" @endif>{{ $name }}</a>
            @endforeach
        </div>
        <span class="count">{{ $categories->total() }} kategori</span>
    </div>
    <div class="table-scroll">
        <table class="responsive tags">
            <thead><tr><th>No.</th><th>Kategori</th><th>Keterangan</th><th>Jenis</th><th class="num">Transaksi</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($categories as $i => $cat)
                <tr>
                    <td class="row-index">{{ $categories->firstItem()+$i }}</td>
                    <td class="lead"><strong>{{ $cat->name }}</strong></td>
                    <td class="{{ $cat->description ? '' : 'wide-only' }}" data-label="Keterangan">{{ $cat->description ?: '–' }}</td>
                    <td data-label="Jenis"><span class="badge {{ $cat->type }}">{{ ucfirst($cat->type) }}</span></td>
                    <td data-label="Transaksi" class="num">{{ $cat->transactions_count }}<span class="narrow-only"> transaksi</span></td>
                    <td class="manage">
                        @include('partials.controls', [
                            'label' => $cat->name, 'modal' => 'category-edit', 'fields' => $cat->only(['name', 'type', 'description']),
                            'update' => route('kategori.update', $cat->id), 'destroy' => route('kategori.destroy', $cat->id),
                            'warning' => 'Hapus kategori “'.$cat->name.'”? Sebanyak '.$cat->transactions_count.' transaksi dan seluruh anggaran yang terkait akan ikut terhapus.',
                        ])
                    </td>
                </tr>
                @empty
                    <tr><td class="empty" colspan="6">Belum ada kategori untuk jenis transaksi ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['items' => $categories])
</section>
@foreach(['create' => 'Tambah kategori', 'edit' => 'Ubah kategori'] as $mode => $title)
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
