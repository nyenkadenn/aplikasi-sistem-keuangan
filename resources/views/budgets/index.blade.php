@extends('layouts.app')
@section('page_title', 'Anggaran tahunan')
@section('page_actions')
    <button class="btn primary" data-open="budget-create"><svg class="icon"><use href="#i-Plus"/></svg>Tambah anggaran</button>
@endsection
@section('content')
<div class="stack">
    <section class="panel overview">
        <div><span>Sisa tahun lalu</span><strong>Rp {{ number_format($anggaran['sisa_lalu'], 0, ',', '.') }}</strong></div>
        <div><span>Anggaran {{ $year }}</span><strong>Rp {{ number_format($anggaran['pagu'], 0, ',', '.') }}</strong></div>
        <div><span>Sisa anggaran {{ $year }}</span><strong>Rp {{ number_format($anggaran['sisa'], 0, ',', '.') }}</strong></div>
        <div><span>Seluruh pengeluaran {{ $year }}</span><strong>Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</strong></div>
        <form method="get" action="{{ route('anggaran.index') }}" class="actions">
            <label class="field">Tahun anggaran<input class="year" type="number" name="year" value="{{ $year }}" required min="1000" max="9999"></label>
            <button class="btn">Tampilkan</button>
        </form>
    </section>
    <section class="panel records">
        <div class="panel-head">
            <div>
                <h2>Rencana anggaran biaya</h2>
                <p>Realisasi mencakup seluruh pengeluaran per kategori pada tahun {{ $year }}. Sisa anggaran = sisa tahun lalu + anggaran − realisasi kategori yang dianggarkan.</p>
            </div>
        </div>
        <div class="table-scroll">
            <table class="responsive">
                <thead><tr><th>Kategori pengeluaran</th><th class="num">Sisa tahun lalu</th><th class="num">Anggaran</th><th class="num">Realisasi kategori</th><th class="num">Sisa anggaran</th><th>Catatan</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse($budgets as $b)
                    @php
                        $used = $realisasiByCat[$b->category_id] ?? 0;
                        $carry = $anggaran['sisa_lalu_kategori'][$b->category_id] ?? 0;
                    @endphp
                    <tr>
                        <td class="lead"><strong>{{ $b->category->name ?? 'Tanpa kategori' }}</strong></td>
                        <td class="num" data-label="Sisa tahun lalu">Rp {{ number_format($carry, 0, ',', '.') }}</td>
                        <td class="num" data-label="Anggaran">Rp {{ number_format($b->allocated_amount, 0, ',', '.') }}</td>
                        <td class="num" data-label="Realisasi">Rp {{ number_format($used, 0, ',', '.') }}</td>
                        <td class="num" data-label="Sisa anggaran"><strong>Rp {{ number_format($carry + $b->allocated_amount - $used, 0, ',', '.') }}</strong></td>
                        <td data-label="Catatan">{{ $b->notes ?: 'Tanpa catatan' }}</td>
                        <td class="manage">
                            @include('partials.controls', [
                                'modal' => 'budget-edit', 'label' => $b->category->name ?? 'anggaran',
                                'fields' => $b->only(['category_id', 'allocated_amount', 'notes', 'year']),
                                'update' => route('anggaran.update', $b->id), 'destroy' => route('anggaran.destroy', $b->id),
                                'warning' => 'Hapus anggaran '.($b->category->name ?? '').' tahun '.$b->year.'? Transaksi yang sudah dicatat tetap ada.',
                            ])
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="7">Belum ada anggaran untuk tahun {{ $year }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['items' => $budgets])
    </section>
</div>
@foreach(['create' => 'Tambah anggaran', 'edit' => 'Ubah anggaran'] as $mode => $title)
<dialog id="budget-{{ $mode }}" aria-labelledby="budget-title-{{ $mode }}">
    <div class="dialog-head">
        <h2 id="budget-title-{{ $mode }}">{{ $title }}</h2>
        @include('partials.close')
    </div>
    <form class="dialog-body form-stack" action="{{ route('anggaran.store') }}" method="post">
        @csrf
        @if($mode === 'edit')
            @method('PUT')
        @endif
        <label class="field">Tahun anggaran<input type="number" name="year" min="1000" max="9999" value="{{ $year }}" required></label>
        <label class="field">Kategori pengeluaran
            <select name="category_id" required>
                <option value="">Pilih kategori</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">Nilai anggaran (Rp)<input type="number" name="allocated_amount" min="0" step="0.01" required></label>
        <label class="field">Catatan (opsional)<textarea name="notes" rows="2"></textarea></label>
        @include('partials.submit', ['submit' => 'Simpan anggaran'])
    </form>
</dialog>
@endforeach
@endsection
