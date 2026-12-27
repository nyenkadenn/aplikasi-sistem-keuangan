@extends('layouts.app')
@section('page_title', 'Kelola Rencana Anggaran Biaya (RAB)')
@section('page_subtitle', 'Pilih tahun dan isi jumlah anggaran untuk setiap kategori.')
@section('page_actions')
    <form method="get" action="{{ route('anggaran.index') }}" class="year-form">
        <input type="hidden" name="type" value="{{ $type }}">
        <label>Tahun anggaran
            <select name="year" data-submit>
                @foreach($years as $y)<option @selected($y === $year)>{{ $y }}</option>@endforeach
            </select>
        </label>
    </form>
@endsection
@section('content')
@php
    $keluar = $type === 'pengeluaran';
    $rp = fn ($n) => ($n < 0 ? '−' : '').'Rp '.number_format(abs($n), 0, ',', '.');
@endphp
<div class="stack">
    <nav class="tabs" aria-label="Jenis anggaran">
        @foreach(['pemasukan', 'pengeluaran'] as $t)
        <a href="{{ route('anggaran.index', ['type' => $t, 'year' => $year]) }}" @if($t === $type) aria-current="page" @endif>Anggaran {{ ucfirst($t) }}</a>
        @endforeach
    </nav>
    @if($keluar)
    @include('partials.neraca', [
        'title' => 'Sisa anggaran '.$year,
        'terms' => [
            ['Sisa tahun lalu', $anggaran['sisa_lalu'], '', '', null],
            ['Anggaran '.$year, $anggaran['pagu'], '+', '', null],
            ['Terpakai '.$year, $anggaran['realisasi'], '−', 'pengeluaran', 'kategori yang dianggarkan'],
        ],
        'result' => ['Sisa anggaran '.$year, $anggaran['sisa']],
    ])
    @endif
    <form class="panel records" action="{{ route('anggaran.store') }}" method="post" data-guard>
        @csrf
        <input type="hidden" name="year" value="{{ $year }}">
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="table-scroll">
            <table class="responsive ledger budget-table">
                <thead><tr>
                    <th>Nama kategori</th>
                    @if($keluar)<th>Sisa tahun lalu</th><th>Terpakai</th><th>Sisa anggaran</th>@else<th>Sudah diterima</th>@endif
                    <th>Catatan</th><th>Jumlah anggaran (Rp)</th>
                </tr></thead>
                <tbody>
                @forelse($categories as $c)
                    @php
                        $b = $budgets[$c->id] ?? null;
                        $used = $realisasiByCat[$c->id] ?? 0;
                        $carry = $anggaran['sisa_lalu_kategori'][$c->id] ?? 0;
                        $left = $carry + ($b ? $b->allocated_amount - $used : 0);
                    @endphp
                    <tr>
                        <td class="lead"><strong>{{ $c->name }}</strong></td>
                        @if($keluar)
                        <td class="num" data-label="Sisa tahun lalu">{{ $rp($carry) }}</td>
                        <td class="num" data-label="Terpakai">{{ $rp($used) }}</td>
                        <td class="num" data-label="Sisa anggaran">@if($b || $carry)<strong class="{{ $left < 0 ? 'red' : '' }}">{{ $rp($left) }}</strong>@else – @endif</td>
                        @else
                        <td class="num" data-label="Sudah diterima">{{ $rp($used) }}</td>
                        @endif
                        <td data-label="Catatan"><input name="catatan[{{ $c->id }}]" maxlength="500" aria-label="Catatan {{ $c->name }}" value="{{ old('catatan.'.$c->id, $b?->notes) }}"></td>
                        <td data-label="Jumlah anggaran (Rp)"><input name="nilai[{{ $c->id }}]" inputmode="numeric" autocomplete="off" data-rupiah placeholder="Belum diisi" aria-label="Jumlah anggaran {{ $c->name }}" @error('nilai.'.$c->id) aria-invalid="true" @enderror value="{{ old('nilai.'.$c->id, $b ? (float) $b->allocated_amount : '') }}"></td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="6">Tidak ada kategori {{ $type }}. Silakan tambahkan di menu <a class="text-link" href="{{ route('kategori.index') }}">Kategori</a>.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($categories->isNotEmpty())
        <div class="save-bar">
            <p>Kosongkan jumlahnya bila kategori itu tidak dianggarkan.</p>
            <button class="btn primary">Simpan perubahan anggaran</button>
        </div>
        @endif
    </form>
</div>
@endsection
