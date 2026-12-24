<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kas Stasi - Gereja St. Martinus Selorejo</title>
    <link rel="icon" type="image/png" href="{{ route('app.favicon') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        @page { size: A4 landscape; margin: 13mm; }
        * { box-sizing: border-box; }
        body { color: #212126; background: #f7f6f5; font: 10pt/1.42 Arial, sans-serif; margin: 0; }
        .paper { margin: 20px auto; max-width: 1160px; min-width: 950px; padding: 32px; background: white; }
        .no-print { display: flex; align-items: center; justify-content: center; gap: 12px; margin: 16px auto; }
        button { border: 1px solid #dedad8; background:white; padding: 11px 18px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        button:first-child { background: #8e1f2a; color: white; border-color: #8e1f2a; }
        .kop-wrapper { display:grid; grid-template-columns:84px 1fr 84px; align-items:start; gap:20px; border-bottom:3px double #8e1f2a; padding-bottom:14px; }
        .kop-logo { display:block; height:84px; width:84px; object-fit:contain; }
        .kop-text { align-self:center; }
        .kop-text,.judul-laporan,.text-center { text-align:center; }
        .kop-text h2 { font: bold 16pt Georgia, serif; color:#8e1f2a; margin:0 0 4px; }
        .kop-text .sub { margin:3px 0; }
        .judul-laporan { margin:18px auto; }
        .judul-laporan h3 { font-size:13pt; margin:0; }
        .judul-laporan p { margin:4px auto; }
        table { width:100%; border-collapse: collapse; font-size: 9pt; font-variant-numeric: tabular-nums; }
        .data-table th,.data-table td { border:1px solid #c6c2c3; padding:6px 7px; overflow-wrap:anywhere; }
        .data-table th { background:#f6f2f1; }
        tr,.ttd-table,.kop-wrapper { break-inside:avoid; }
        .text-right { text-align:right; }
        .ttd-table { margin-top:32px; text-align:center; font-size:10pt; }
        .ttd-table td { width:50%; vertical-align:top; }
        tfoot { display:table-row-group; }
        @media print {
            .no-print { display:none; }
            body { background:white; }
            .paper { margin:0; padding:0; min-width:0; max-width:none; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <button onclick="window.print()">Cetak atau simpan PDF</button>
        <button onclick="window.close()">Tutup</button>
    </div>
    <main class="paper">
    <div class="kop-wrapper">
        <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus" class="kop-logo">
        <div class="kop-text">
            <h2>Gereja Katolik St. Martinus Selorejo</h2>
            <div class="sub"><em>Beriman &bull; Berbagi &bull; Mengasihi</em></div>
            <div class="sub">Sistem Informasi Keuangan</div>
        </div>
    </div>

    <div class="judul-laporan">
        <h3>Laporan Rekapitulasi Kas Gereja</h3>
        <p>{{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} sampai {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
        @if(in_array(request('type'), ['pemasukan','pengeluaran']))
            <p>Hanya {{ request('type') }}</p>
        @endif
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 12%;">Tanggal</th>
                <th style="width: 20%;">Kategori</th>
                <th>Keterangan / Uraian</th>
                <th style="width: 15%;">Pemasukan</th>
                <th style="width: 15%;">Pengeluaran</th>
                <th style="width: 15%;">Saldo</th>
            </tr>
        </thead>
        <tbody>
            @php $running = $saldoAwal; @endphp
            @unless($filtered)
            <tr>
                <td colspan="6" class="text-right"><strong>Saldo awal (sisa periode sebelumnya)</strong></td>
                <td class="text-right"><strong>Rp {{ number_format($saldoAwal, 0, ',', '.') }}</strong></td>
            </tr>
            @endunless
            @forelse($transactions as $i => $item)
            @php
                $running += ($item->type === 'pemasukan' ? $item->amount : -$item->amount);
            @endphp
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td class="text-center">{{ \Carbon\Carbon::parse($item->transaction_date)->format('d/m/Y') }}</td>
                <td>{{ $item->category->name ?? '-' }}</td>
                <td>{{ $item->description }}</td>
                <td class="text-right">{{ $item->type === 'pemasukan' ? 'Rp ' . number_format($item->amount, 0, ',', '.') : '-' }}</td>
                <td class="text-right">{{ $item->type === 'pengeluaran' ? 'Rp ' . number_format($item->amount, 0, ',', '.') : '-' }}</td>
                <td class="text-right">Rp {{ number_format($running, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Tidak ada transaksi pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" class="text-right">{{ $filtered ? 'Total periode' : 'Total periode dan saldo akhir' }}</th>
                <th class="text-right">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</th>
                <th class="text-right">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</th>
                <th class="text-right">Rp {{ number_format($saldo, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    <table class="ttd-table">
        <tr>
            <td>
                Mengetahui,<br><strong>Ketua Dewan Stasi St. Martinus</strong><br><br><br><br><br>
                <strong><u>( {{ $ketuaUser->name ?? 'Ketua Dewan Stasi Selorejo' }} )</u></strong>
            </td>
            <td>
                Selorejo, {{ now()->translatedFormat('d F Y') }}<br><strong>Bendahara Stasi</strong><br><br><br><br><br>
                <strong><u>( {{ $bendaharaUser->name ?? auth()->user()->name }} )</u></strong>
            </td>
        </tr>
    </table>
    </main>
</body>
</html>
