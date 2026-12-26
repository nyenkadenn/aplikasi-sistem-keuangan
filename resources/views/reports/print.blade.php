<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kas Stasi - Gereja St. Martinus Selorejo</title>
    <link rel="icon" type="image/png" href="{{ route('app.favicon') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        @page { size: A4; margin: 13mm; }
        * { box-sizing: border-box; }
        body { color: #212126; background: #f7f6f5; font: 10pt/1.42 Arial, sans-serif; margin: 0; }
        .paper { margin: 20px auto; width: 800px; padding: 32px; background: white; }
        .no-print { display: flex; align-items: center; justify-content: center; gap: 12px; margin: 16px auto; }
        button { border: 1px solid #dedad8; background:white; padding: 11px 18px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        button:first-child { background: #8e1f2a; color: white; border-color: #8e1f2a; }
        .kop-wrapper { display:grid; grid-template-columns:96px 1fr 96px; align-items:start; gap:12px; border-bottom:2px solid #c3cbd6; padding-bottom:20px; }
        .kop-logo { display:block; height:96px; width:96px; object-fit:contain; }
        .kop-text { align-self:center; }
        .kop-text,.judul-laporan,.text-center { text-align:center; }
        .kop-text h1 { font-size:14pt; line-height:1.35; margin:0 0 6px; text-transform:uppercase; }
        .kop-text p { margin:2px 0; }
        .judul-laporan { margin:18px auto; }
        .judul-laporan h2 { font-size:14pt; margin:0; }
        .judul-laporan p { margin:4px auto; }
        table { width:100%; border-collapse: collapse; font-size: 9pt; font-variant-numeric: tabular-nums; }
        .data-table th,.data-table td { border:1px solid #c3cbd6; padding:6px 7px; overflow-wrap:anywhere; }
        .data-table th { background:#eef1f5; }
        tr,.ttd-table,.kop-wrapper { break-inside:avoid; }
        .text-right { text-align:right; }
        .ringkasan { display:grid; grid-template-columns:1fr 1fr; gap:18px 60px; margin:26px 24px; break-inside:avoid; }
        .ringkasan div { color:var(--warna); font-size:11pt; }
        .ringkasan strong { display:block; margin-top:5px; padding:7px 14px; border-left:4px solid var(--warna); font-size:14pt; font-weight:normal; }
        h3 { font-size:13pt; margin:0 0 10px; }
        .mengetahui { margin:34px 0 14px; text-align:center; font-weight:bold; }
        .tanda-tangan { break-inside:avoid; }
        .garis { width:150px; margin:64px auto 6px; border-top:1px solid #59636f; }
        .ttd-table { text-align:center; font-size:10pt; }
        .ttd-table td { width:33.33%; vertical-align:top; }
        tfoot { display:table-row-group; }
        @media print {
            .no-print { display:none; }
            body { background:white; }
            .paper { margin:0; padding:0; width:auto; }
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
            <h1>Laporan Keuangan Gereja<br>Gereja Santo Martinus Selorejo</h1>
            <p>Gereja Stasi Selorejo - Paroki Hati Kudus Yang Mahakudus Metro</p>
            <p>Dusun Sukomakmur, Kel. Selorejo,</p>
            <p>Kecamatan Batanghari, Kabupaten Lampung Timur</p>
        </div>
    </div>

    <div class="judul-laporan">
        <h2>Laporan Arus Kas</h2>
        <p>Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('j F Y') }} - {{ \Carbon\Carbon::parse($endDate)->translatedFormat('j F Y') }}</p>
        @if($filtered)
            <p>Hanya {{ request('type') }}</p>
        @endif
    </div>

    <div class="ringkasan">
        @unless($filtered)
        <div style="--warna:#1f6fb8">Saldo Awal<strong>Rp {{ number_format($saldoAwal, 0, ',', '.') }}</strong></div>
        @endunless
        <div style="--warna:#23803f">Total Pemasukan<strong>Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</strong></div>
        <div style="--warna:#c0303f">Total Pengeluaran<strong>Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</strong></div>
        @unless($filtered)
        <div style="--warna:#212126">Saldo Akhir<strong>Rp {{ number_format($saldo, 0, ',', '.') }}</strong></div>
        @endunless
    </div>

    <h3>Rincian Transaksi</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 11%;">Tanggal</th>
                <th>Keterangan</th>
                <th style="width: 13%;">Bidang</th>
                <th style="width: 19%;">Kategori</th>
                <th style="width: 15%;">Pemasukan</th>
                <th style="width: 15%;">Pengeluaran</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $item)
            <tr>
                <td class="text-center">{{ \Carbon\Carbon::parse($item->transaction_date)->format('d/m/Y') }}</td>
                <td>{{ $item->keterangan_tanpa_bidang }}</td>
                <td>{{ $item->bidang ?: '-' }}</td>
                <td>{{ $item->category->name ?? '-' }}</td>
                <td class="text-right">{{ $item->type === 'pemasukan' ? 'Rp ' . number_format($item->amount, 0, ',', '.') : '-' }}</td>
                <td class="text-right">{{ $item->type === 'pengeluaran' ? 'Rp ' . number_format($item->amount, 0, ',', '.') : '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">Tidak ada transaksi pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4">Total Periode ini</th>
                <th class="text-right">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</th>
                <th class="text-right">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="tanda-tangan">
        <p class="mengetahui">Mengetahui,</p>
        <table class="ttd-table">
            <tr>
                @foreach(['Bendahara I' => $bendahara[0] ?? '', 'Bendahara II' => $bendahara[1] ?? '', 'Ketua Stasi' => $ketuaUser->name ?? ''] as $jabatan => $nama)
                <td>{{ $jabatan }}<div class="garis"></div>({!! $nama === '' ? str_repeat('&nbsp;', 36) : e($nama) !!})</td>
                @endforeach
            </tr>
        </table>
    </div>
    </main>
</body>
</html>
