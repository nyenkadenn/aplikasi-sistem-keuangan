@include('partials.neraca', [
    'title' => 'Ringkasan kas',
    'terms' => [['Pemasukan', $in, '', 'pemasukan', null], ['Pengeluaran', $out, '−', 'pengeluaran', null]],
    'result' => ['Selisih kas', $in - $out],
])
