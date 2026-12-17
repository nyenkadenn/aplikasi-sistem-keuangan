@extends('layouts.app')
@section('page_title', 'Detail transaksi')
@section('page_actions')
    <a href="{{ route('transactions.index', $transaction->type) }}" class="btn">Kembali ke {{ $transaction->type }}</a>
@endsection
@section('content')
<div class="panel records {{ $transaction->type }}">
    <div class="panel-head">
        <h2>{{ $transaction->category->name ?? 'Tanpa kategori' }}</h2>
        <span class="badge">{{ ucfirst($transaction->type) }}</span>
    </div>
    <div class="dialog-body">
        <p>{{ $transaction->description }}</p>
        <div class="detail-line"><span>Nominal</span><span class="sum">Rp {{ number_format($transaction->amount,0,',','.') }}</span></div>
        <div class="detail-line"><span>Tanggal</span><span>{{ \Carbon\Carbon::parse($transaction->transaction_date)->translatedFormat('j F Y') }}</span></div>
        <div class="detail-line"><span>Petugas</span><span>{{ $transaction->user->name ?? 'Tidak tersedia' }}</span></div>
        <div class="detail-line"><span>Bukti</span><span>{{ $transaction->proof_file ? 'Terlampir' : 'Tidak ada lampiran' }}</span></div>
        @foreach(($transaction->attachments ?? []) as $file)
            <div class="detail-line">
                <span>{{ $file->original_name }} · {{ $file->human_size }}</span>
                @if(\Illuminate\Support\Facades\Route::has('transactions.file.download'))
                    <a class="text-link" href="{{ route('transactions.file.download', $file->id) }}">Unduh</a>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
