@extends('layouts.app')

@section('page_title', 'Detail Transaksi & Lampiran')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <div class="flex items-start justify-between mb-4">
            <div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $transaction->type === 'pemasukan' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                    {{ $transaction->type }}
                </span>
                <h3 class="text-lg font-bold text-slate-800 mt-2">{{ $transaction->category->name }}</h3>
                <p class="text-xs text-slate-500 mt-1">{{ $transaction->description }}</p>
            </div>
            <div class="text-right">
                <div class="text-xl font-extrabold {{ $transaction->type === 'pemasukan' ? 'text-emerald-600' : 'text-rose-600' }}">
                    Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                </div>
                <div class="text-xs text-slate-400 mt-1">{{ \Carbon\Carbon::parse($transaction->transaction_date)->translatedFormat('d F Y') }}</div>
            </div>
        </div>
        <div class="text-xs text-slate-400 border-t pt-3 flex gap-4">
            <span><i class="fa-regular fa-user mr-1"></i>{{ $transaction->user->name }}</span>
            <a href="{{ route('transactions.index', $transaction->type) }}" class="ml-auto text-blue-600 hover:underline">
                <i class="fa-solid fa-arrow-left mr-1"></i>Kembali
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h4 class="font-bold text-slate-800 text-sm mb-4 border-b pb-2">
            <i class="fa-solid fa-paperclip text-blue-600 mr-2"></i>Lampiran Bukti ({{ $transaction->attachments->count() }})
        </h4>

        @if($transaction->attachments->isEmpty())
            <p class="text-xs text-slate-400 text-center py-6">Belum ada lampiran pada transaksi ini.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($transaction->attachments as $file)
                <div class="border border-slate-200 rounded-lg p-3 flex items-center gap-3">
                    <div class="w-12 h-12 rounded bg-blue-50 text-blue-600 flex items-center justify-center text-xl flex-shrink-0">
                        <i class="fa-solid {{ $file->is_image ? 'fa-file-image' : 'fa-file-pdf' }}"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-semibold text-slate-800 truncate">{{ $file->original_name }}</div>
                        <div class="text-[10px] text-slate-400">
                            {{ $file->human_size }} · {{ $file->created_at->translatedFormat('d M Y H:i') }}
                        </div>
                    </div>
                    <a href="{{ route('transactions.file.download', $file->id) }}"
                       class="px-3 py-1.5 text-[11px] font-bold bg-slate-800 hover:bg-slate-900 text-white rounded">
                        <i class="fa-solid fa-download mr-1"></i>Unduh
                    </a>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
