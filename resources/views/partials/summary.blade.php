@php
    $terms = isset($opening) ? [['Saldo awal', $opening, '', '', null]] : [];
    $terms[] = ['Pemasukan', $in, isset($opening) ? '+' : '', 'pemasukan', null];
    $terms[] = ['Pengeluaran', $out, '−', 'pengeluaran', null];
@endphp
@include('partials.neraca', [
    'title' => 'Ringkasan kas', 'terms' => $terms,
    'result' => [isset($opening) ? 'Saldo akhir' : 'Selisih kas', ($opening ?? 0) + $in - $out],
])
