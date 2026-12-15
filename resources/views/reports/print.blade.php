<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kas Stasi - Gereja St. Martinus Selorejo</title>
    <link rel="icon" type="image/png" href="{{ route('app.favicon') }}">
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; color: #111; margin: 24px; }
        .kop-wrapper { display: flex; align-items: center; justify-content: center; border-bottom: 3px double #000; padding-bottom: 12px; margin-bottom: 18px; }
        .kop-logo { width: 80px; height: 80px; object-fit: contain; margin-right: 18px; }
        .kop-text { text-align: center; }
        .kop-text h2 { margin: 0; font-size: 15pt; text-transform: uppercase; font-weight: bold; letter-spacing: 0.5px; }
        .kop-text .sub { margin: 2px 0; font-size: 10.5pt; }
        .judul-laporan { text-align: center; margin: 14px 0; }
        .judul-laporan h3 { margin: 0; font-size: 12.5pt; text-transform: uppercase; text-decoration: underline; }
        .judul-laporan p { margin: 4px 0 0; font-size: 10pt; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data-table th, table.data-table td { border: 1px solid #222; padding: 6px 8px; font-size: 9.5pt; }
        table.data-table th { background-color: #E1E5EC; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .ttd-table { width: 100%; margin-top: 44px; border: none; }
        .ttd-table td { border: none; text-align: center; width: 50%; font-size: 10.5pt; vertical-align: top; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom: 15px;">
        <button onclick="window.print()" style="padding: 6px 14px; cursor: pointer; font-weight: bold;">Cetak / Simpan PDF</button>
        <button onclick="window.close()" style="padding: 6px 14px; cursor: pointer;">Tutup</button>
    </div>

    <div class="kop-wrapper">
        <img src="{{ route('app.logo') }}" alt="Logo Gereja St. Martinus" class="kop-logo">
        <div class="kop-text">
            <h2>Gereja Katolik St. Martinus Selorejo</h2>
            <div class="sub"><em>Beriman &bull; Berbagi &bull; Mengasihi</em></div>
            <div class="sub">Stasi Selorejo — Sistem Informasi Pengelolaan Keuangan Kas</div>
        </div>
    </div>

    <div class="judul-laporan">
        <h3>Laporan Rekapitulasi Kas Gereja</h3>
        <p>Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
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
            @php $running = 0; @endphp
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
                <th colspan="4" class="text-right">Total Arus Kas Periode:</th>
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
</body>
</html>
