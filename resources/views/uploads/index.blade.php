@extends('layouts.app')
@section('page_title', 'Impor data')
@section('page_actions')
    <a href="{{ route('uploads.template') }}" download class="btn"><svg class="icon"><use href="#i-Download"/></svg>Unduh templat CSV</a>
@endsection

@section('content')
<script defer src="{{ route('martinus.asset', 'xlsx.full.min.js') }}"></script>
<script defer src="{{ route('martinus.asset', ['file' => 'upload.js', 'v' => substr((string) @md5_file(public_path('martinus/upload.js')), 0, 8)]) }}"></script>
@if(!empty($dbError))
    <div role="alert" class="notice error">{{ $dbError }}</div>
@endif
@if(request('ok'))
    <div class="notice success" role="status">
        <svg class="icon"><use href="#i-CircleCheck"/></svg>
        <span>{{ $activeUpload?->imported_to_transactions ? 'Data sudah masuk ke buku kas.'.((int) request('lewat') > 0 ? ' '.(int) request('lewat').' baris dilewati karena sudah tercatat.' : '') : 'File tersimpan sebagai pratinjau. Periksa isinya sebelum memasukkan transaksi ke buku kas.' }}</span>
        <button data-dismiss class="icon-btn" aria-label="Tutup"><svg class="icon"><use href="#i-X"/></svg></button>
    </div>
@endif
<div id="ajaxErrorBox" class="hidden notice error" role="alert"></div>
<div class="stack">
    <section class="panel import">
        <div class="panel-head"><h2>Unggah file keuangan</h2></div>
        <form id="uploadFinancialForm" method="post" action="{{ route('uploads.store') }}" enctype="multipart/form-data" data-chunk="{{ route('uploads.chunk') }}">
            @csrf
            <input type="hidden" name="payload_b64" id="payloadB64Input">
            <input type="hidden" name="file_name_client" id="fileNameClientInput">
            <label for="financialFileInput" class="drop">
                <svg class="icon"><use href="#i-CloudUpload"/></svg>
                <strong id="selectedFileLabel">Pilih atau seret file ke sini</strong>
                <small>Excel, CSV, atau JSON hingga 10 MB</small>
                <input id="financialFileInput" type="file" name="financial_file" accept=".csv,.xlsx,.xls,.json,.txt" required>
            </label>
            <div class="form-stack">
                <label id="sheetSelectorWrap" class="field hidden">Lembar kerja
                    <select id="sheetSelector"><option value="__ALL__">Semua lembar</option></select>
                </label>
                <div id="instantPreviewBadge" class="notice success hidden" role="status">
                    <span><strong id="instantRowCount"></strong><small id="instantSheetInfo"></small></span>
                </div>
                <label class="field">Setelah file dibaca
                    <select name="import_mode" id="importModeSelect">
                        <option value="import_now">Langsung masukkan ke buku kas</option>
                        <option value="preview_only">Tinjau dulu sebelum masuk buku kas</option>
                    </select>
                </label>
                <button type="submit" id="submitUploadBtn" class="btn primary"><svg class="icon"><use href="#i-FileUp"/></svg>Proses file</button>
                <div class="hidden" id="uploadProgressWrap" aria-live="polite">
                    <small><span id="uploadProgressText"></span> <span id="uploadProgressPct"></span></small>
                    <div class="track"><div id="uploadProgressBar"></div></div>
                </div>
            </div>
        </form>
        <details class="guide">
            <summary>Format tabel dan buku kas yang didukung</summary>
            <p>Untuk tabel biasa, gunakan kolom tanggal, tipe, kategori, keterangan, dan nominal. Templat CSV tersedia di bagian atas.</p>
            <p>Untuk buku kas dengan lembar per bulan, gunakan kolom TANGGAL, NO BUKTI, KETERANGAN, BIDANG, MASUK, dan KELUAR. Anda dapat memilih satu lembar atau seluruhnya. Angka SALDO AKHIR pada baris BUKU KAS di lembar pertama dicatat sebagai saldo awal.</p>
        </details>
    </section>
    <section class="panel records">
        <div class="panel-head"><h2>Riwayat unggahan</h2></div>
        <div class="table-scroll">
            <table class="responsive tags">
                <thead><tr><th>Nama file</th><th>Baris</th><th class="num">Pemasukan</th><th class="num">Pengeluaran</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($uploads as $up)
                        <tr>
                            <td class="lead"><strong>{{ $up->file_name }}</strong>
                                <small>{{ $up->created_at->translatedFormat('j M Y, H:i') }}, oleh {{ $up->user->name ?? 'Petugas' }}</small>
                            </td>
                            <td data-label="Baris">{{ $up->total_rows }}<span class="narrow-only"> baris</span></td>
                            <td class="num sum pemasukan" data-label="Pemasukan">Rp {{ number_format($up->total_pemasukan, 0, ',', '.') }}</td>
                            <td class="num sum pengeluaran" data-label="Pengeluaran">Rp {{ number_format($up->total_pengeluaran, 0, ',', '.') }}</td>
                            <td data-label="Status"><span class="badge {{ $up->imported_to_transactions ? 'pemasukan' : '' }}">{{ $up->imported_to_transactions ? 'Masuk kas' : 'Pratinjau' }}</span></td>
                            <td class="manage">
                                <div class="row-actions">
                                    <a class="text-link nowrap" href="{{ route('uploads.index', ['view' => $up->id]) }}#rincian">Lihat isi</a>
                                    <form action="{{ route('uploads.destroy', $up->id) }}" method="post" data-confirm="Hapus riwayat {{ $up->file_name }}? Transaksi yang telah masuk buku kas tetap ada.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="icon-btn red" title="Hapus" aria-label="Hapus {{ $up->file_name }}"><svg class="icon"><use href="#i-Trash2"/></svg></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Belum ada file yang diunggah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($uploads, 'hasPages'))
            @include('partials.pager', ['items' => $uploads])
        @endif
    </section>
    @if($activeUpload)
    <section id="rincian" class="panel records">
        <div class="panel-head">
            <div><h2>{{ $activeUpload->file_name }}</h2><p>{{ $activeUpload->total_rows }} transaksi terbaca</p></div>
            @if(!$activeUpload->imported_to_transactions)
                <form action="{{ route('uploads.import', $activeUpload->id) }}" method="post" data-confirm="Masukkan seluruh transaksi yang terbaca dari file ini ke buku kas?" data-title="Impor transaksi?" data-action="Impor">
                    @csrf
                    <button class="btn primary">Masukkan ke buku kas</button>
                </form>
            @else
                <a class="btn" href="{{ route('reports.index') }}">Lihat laporan</a>
            @endif
        </div>
        @include('partials.summary', ['in' => $activeUpload->total_pemasukan, 'out' => $activeUpload->total_pengeluaran])
        <div class="panel-head"><h3>Rincian transaksi</h3><input id="searchFileRows" aria-label="Cari dalam file" type="search" placeholder="Cari dalam file"></div>
        <div class="table-scroll parsed">
            <table class="responsive entries" id="parsedDataTable">
                <thead><tr><th>No.</th><th>Lembar</th><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Keterangan</th><th class="num">Nominal</th></tr></thead>
                <tbody>
                @foreach(($activeUpload->rows_json ?? []) as $i => $row)
                    <tr class="file-data-row {{ $row['type'] }}">
                        <td class="row-index">{{ $i+1 }}</td>
                        <td class="wide-only" data-label="Lembar">{{ $row['sheet'] ?? '–' }}</td>
                        <td class="nowrap when" data-label="Tanggal">{{ \Carbon\Carbon::parse($row['transaction_date'])->translatedFormat('j M Y') }}</td>
                        <td class="wide-only" data-label="Jenis"><span class="badge">{{ ucfirst($row['type']) }}</span></td>
                        <td class="cat" data-label="Kategori">{{ $row['category'] }}</td>
                        @php [$judul, $rincian] = \App\Models\Transaction::pisahKeterangan($row['description']); @endphp
                        <td class="lead"><strong>{{ $judul }}</strong>@if($rincian)<small>{{ $rincian }}</small>@endif</td>
                        <td data-label="Nominal" class="num sum money">Rp {{ number_format($row['amount'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                    <tr hidden id="file-empty"><td colspan="7" class="empty">Transaksi tidak ditemukan.</td></tr>
                </tbody>
            </table>
        </div>
    </section>
    @endif
</div>
@endsection
