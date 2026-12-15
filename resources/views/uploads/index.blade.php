@extends('layouts.app')

@section('page_title', 'Upload & Baca File Keuangan')
@section('page_subtitle', 'Unggah file Excel (.xlsx, .xls — termasuk Buku Kas multi-sheet JAN s/d DES), CSV, atau JSON untuk dibaca langsung di aplikasi dan diimpor ke Kas Utama')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<div class="space-y-6">
    @if(!empty($dbError))
    <div class="bg-[#FFDADF] border border-[#FD6176] text-rose-900 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold">
        <i class="fa-solid fa-database mr-2"></i> {{ $dbError }}
    </div>
    @endif

    @if(request('ok'))
    <div class="bg-[#D8F2E4] border border-emerald-400 text-emerald-950 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold flex items-center justify-between">
        <span>
            <i class="fa-solid fa-circle-check mr-2 text-emerald-700"></i>
            File keuangan berhasil diproses dan disimpan ke database! Rincian transaksi telah tampil di tabel bawah.
        </span>
        <button onclick="this.parentElement.remove()" class="font-bold text-lg leading-none">&times;</button>
    </div>
    @endif

    <!-- Kotak Status / Error AJAX Langsung di Layar -->
    <div id="ajaxErrorBox" class="hidden bg-[#FFDADF] border border-[#FD6176] text-rose-900 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold"></div>

    <!-- Bagian Atas: Form Upload + Riwayat File -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Upload File Keuangan -->
        <div class="bg-white p-5 rounded-xl border border-[#D8DCDF] shadow-sm h-fit">
            <div class="flex items-center justify-between border-b border-[#E1E5EC] pb-3 mb-4">
                <h3 class="font-bold text-[#293744] text-sm flex items-center">
                    <i class="fa-solid fa-file-arrow-up text-blue-600 mr-2 text-base"></i> Upload File Keuangan
                </h3>
                <a href="{{ route('uploads.template') }}" class="text-[11px] font-semibold text-blue-700 hover:text-blue-900 bg-blue-50 px-2.5 py-1 rounded-md">
                    <i class="fa-solid fa-download mr-1"></i> Template CSV
                </a>
            </div>

            <form id="uploadFinancialForm" action="{{ route('uploads.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="payload_b64" id="payloadB64Input">
                <input type="hidden" name="file_name_client" id="fileNameClientInput">

                <div>
                    <label class="block font-bold text-[#293744] mb-1.5">Pilih File Keuangan (.xlsx, .xls, .csv, .json)</label>
                    <label for="financialFileInput" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-[#C4CFDA] hover:border-blue-500 rounded-xl cursor-pointer bg-[#F7F9FA] hover:bg-blue-50/40 transition p-4 text-center">
                        <i class="fa-solid fa-cloud-arrow-up text-2xl text-blue-500 mb-2"></i>
                        <span id="selectedFileLabel" class="font-semibold text-[#293744] text-xs">Klik untuk memilih file Excel / CSV</span>
                        <span class="text-[11px] text-[#798897] mt-1">Mendukung Buku Kas Multi-Sheet (JAN–DES) • Maks 10 MB</span>
                        <input id="financialFileInput" type="file" name="financial_file" accept=".csv,.xlsx,.xls,.json,.txt" class="hidden">
                    </label>
                </div>

                <!-- Pilihan Sheet (muncul otomatis jika file Excel memiliki banyak sheet seperti JAN..DES) -->
                <div id="sheetSelectorWrap" class="hidden">
                    <label class="block font-bold text-[#293744] mb-1.5">Sheet Bulan yang Dibaca</label>
                    <select id="sheetSelector" class="w-full px-3 py-2 border border-[#C4CFDA] rounded-lg focus:outline-none bg-white font-semibold text-[#293744]">
                        <option value="__ALL__">Semua Sheet Sekaligus (JAN s/d DES)</option>
                    </select>
                </div>

                <!-- Indikator Pratinjau Instan Client-Side -->
                <div id="instantPreviewBadge" class="hidden bg-[#D8F2E4] border border-emerald-300 text-emerald-900 p-3 rounded-lg text-xs">
                    <div class="font-bold flex items-center">
                        <i class="fa-solid fa-bolt text-emerald-700 mr-1.5"></i>
                        <span id="instantRowCount">0 transaksi terdeteksi</span>
                    </div>
                    <p id="instantSheetInfo" class="text-[11px] text-emerald-800 mt-0.5">Data siap diunggah dan ditampilkan ke sistem.</p>
                </div>

                <!-- Progress Bar Pengiriman Bertahap -->
                <div id="uploadProgressWrap" class="hidden space-y-1.5 bg-[#E6EFF3] p-3 rounded-lg border border-[#C4CFDA]">
                    <div class="flex justify-between text-[11px] font-bold text-[#293744]">
                        <span id="uploadProgressText">Mengirim data ke database...</span>
                        <span id="uploadProgressPct">0%</span>
                    </div>
                    <div class="w-full bg-white rounded-full h-2 overflow-hidden">
                        <div id="uploadProgressBar" class="bg-emerald-600 h-2 transition-all duration-200" style="width: 0%"></div>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-[#293744] mb-1.5">Mode Pembacaan Data</label>
                    <select name="import_mode" id="importModeSelect" class="w-full px-3 py-2.5 border border-[#C4CFDA] rounded-lg focus:outline-none bg-white">
                        <option value="import_now">Baca File & Langsung Masukkan ke Kas Utama / Laporan</option>
                        <option value="preview_only">Baca & Tampilkan Saja (Tinjau Dulu Sebelum Masuk Kas)</option>
                    </select>
                </div>

                <button type="submit" id="submitUploadBtn" class="w-full py-2.5 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] font-bold rounded-lg shadow-sm transition flex items-center justify-center">
                    <i class="fa-solid fa-wand-magic-sparkles mr-2"></i> Proses & Baca File Keuangan
                </button>
            </form>

            <div class="mt-4 pt-3 border-t border-[#E1E5EC] text-[11px] text-[#606B76] leading-relaxed">
                <strong>Format yang Didukung Otomatis:</strong><br>
                &bull; Buku Kas Gereja (<code>TANGGAL</code>, <code>NO BUKTI</code>, <code>KETERANGAN</code>, <code>BIDANG</code>, <code>MASUK</code>, <code>KELUAR</code>) dengan kop judul & banyak sheet bulan.<br>
                &bull; Tabel Standar (<code>tanggal</code>, <code>tipe</code>, <code>kategori</code>, <code>keterangan</code>, <code>nominal</code>).
            </div>
        </div>

        <!-- Daftar Riwayat File yang Sudah Diupload -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-[#D8DCDF] shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-4 border-b border-[#E1E5EC] flex items-center justify-between">
                    <div>
                        <h4 class="font-bold text-[#293744] text-sm">Riwayat File Keuangan Terunggah</h4>
                        <p class="text-xs text-[#798897]">Klik tombol "Lihat Isi" untuk membaca rincian transaksi di dalam file</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-[#293744]">
                        <thead class="bg-[#E1E5EC] text-[#293744] uppercase font-bold">
                            <tr>
                                <th class="px-4 py-3">Nama File</th>
                                <th class="px-4 py-3 text-center">Baris</th>
                                <th class="px-4 py-3 text-right">Total Masuk</th>
                                <th class="px-4 py-3 text-right">Total Keluar</th>
                                <th class="px-4 py-3 text-center">Status Kas</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E1E5EC]">
                            @forelse($uploads as $up)
                            <tr class="hover:bg-[#F7F9FA] {{ isset($activeUpload) && $activeUpload && $activeUpload->id === $up->id ? 'bg-[#E6EFF3]/70' : '' }}">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#293744] flex items-center">
                                        <span class="px-1.5 py-0.5 text-[10px] rounded bg-[#E1E5EC] text-[#293744] mr-2 font-mono">{{ $up->file_type }}</span>
                                        {{ $up->file_name }}
                                    </div>
                                    <div class="text-[11px] text-[#798897] mt-0.5">
                                        Diupload {{ $up->created_at->format('d/m/Y H:i') }} oleh {{ $up->user->name ?? 'Petugas' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center font-bold">{{ $up->total_rows }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-700 whitespace-nowrap">
                                    Rp {{ number_format($up->total_pemasukan, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-rose-700 whitespace-nowrap">
                                    Rp {{ number_format($up->total_pengeluaran, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @if($up->imported_to_transactions)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#D8F2E4] text-emerald-800">
                                        <i class="fa-solid fa-check mr-0.5"></i> Masuk Kas
                                    </span>
                                    @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        Pratinjau
                                    </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center space-x-1.5">
                                        <a href="{{ route('uploads.index', ['view' => $up->id]) }}"
                                            class="px-2.5 py-1 rounded-lg bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] font-bold text-[11px]">
                                            <i class="fa-regular fa-eye mr-1"></i> Lihat Isi
                                        </a>
                                        <form action="{{ route('uploads.destroy', $up->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat file keuangan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 text-rose-700 hover:bg-[#FFDADF] rounded-lg" title="Hapus File">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-[#798897]">
                                    <i class="fa-regular fa-folder-open text-2xl mb-2 block"></i>
                                    Belum ada file keuangan yang diupload. Silakan unggah file Excel atau CSV di sebelah kiri.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if(method_exists($uploads, 'links'))
            <div class="p-3 border-t border-[#E1E5EC]">
                {{ $uploads->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- Bagian Bawah: Pembaca Isi File Keuangan yang Sedang Dipilih -->
    @if($activeUpload)
    @php
        $activeRows = $activeUpload->rows_json ?? [];
        $selisihFile = $activeUpload->total_pemasukan - $activeUpload->total_pengeluaran;
    @endphp
    <div class="bg-white rounded-xl border border-[#D8DCDF] shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-[#E1E5EC] flex flex-wrap items-center justify-between gap-4 bg-[#F7F9FA]">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-[#A3BCD6]/40 text-[#293744]">Isi File Terbaca</span>
                    <h4 class="font-bold text-[#293744] text-sm sm:text-base">{{ $activeUpload->file_name }}</h4>
                </div>
                <p class="text-xs text-[#606B76] mt-0.5">
                    Menampilkan <strong>{{ count($activeRows) }}</strong> baris transaksi valid yang terbaca dari file laporan keuangan.
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if(!$activeUpload->imported_to_transactions)
                <form action="{{ route('uploads.import', $activeUpload->id) }}" method="POST" onsubmit="return confirm('Masukkan seluruh baris file ini ke dalam Transaksi Kas Utama & Laporan?')">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow flex items-center">
                        <i class="fa-solid fa-database mr-1.5"></i> Simpan Semua ke Kas Utama
                    </button>
                </form>
                @else
                <a href="{{ route('reports.index') }}" class="px-3.5 py-2 bg-[#D8F2E4] border border-emerald-300 text-emerald-900 text-xs font-bold rounded-lg flex items-center hover:opacity-90">
                    <i class="fa-solid fa-circle-check mr-1.5"></i> Lihat di Menu Laporan Kas &rarr;
                </a>
                @endif
            </div>
        </div>

        <!-- Kartu Ringkasan Isi File -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 sm:p-5 border-b border-[#E1E5EC]">
            <div class="bg-[#D8F2E4] border border-[#CBE5D8] p-3.5 rounded-xl">
                <span class="text-[11px] font-semibold text-emerald-900 uppercase">Total Pemasukan File</span>
                <div class="text-base sm:text-lg font-extrabold text-[#293744] mt-0.5">
                    Rp {{ number_format($activeUpload->total_pemasukan, 0, ',', '.') }}
                </div>
            </div>
            <div class="bg-[#FFDADF] border border-[#F3C5CC] p-3.5 rounded-xl">
                <span class="text-[11px] font-semibold text-rose-900 uppercase">Total Pengeluaran File</span>
                <div class="text-base sm:text-lg font-extrabold text-[#293744] mt-0.5">
                    Rp {{ number_format($activeUpload->total_pengeluaran, 0, ',', '.') }}
                </div>
            </div>
            <div class="bg-[#E6EFF3] border border-[#C4CFDA] p-3.5 rounded-xl">
                <span class="text-[11px] font-semibold text-[#4E5A64] uppercase">Selisih Arus Kas File</span>
                <div class="text-base sm:text-lg font-extrabold text-[#293744] mt-0.5">
                    Rp {{ number_format($selisihFile, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- Pencarian Cepat Isi Tabel File -->
        <div class="px-4 sm:px-5 py-3 border-b border-[#E1E5EC] flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-semibold text-[#4E5A64]">Tabel Rincian Transaksi Terbaca</span>
            <div class="relative w-full sm:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-[#798897] text-xs">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" id="searchFileRows" placeholder="Cari bulan, kategori, atau keterangan..."
                    class="w-full pl-8 pr-3 py-1.5 border border-[#C4CFDA] rounded-lg text-xs focus:outline-none">
            </div>
        </div>

        <!-- Tabel Data yang Terbaca dari File -->
        <div class="overflow-x-auto max-h-[500px]">
            <table class="w-full text-left text-xs text-[#293744]" id="parsedDataTable">
                <thead class="bg-[#E1E5EC] text-[#293744] uppercase font-bold sticky top-0">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Sheet</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Keterangan / Uraian</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1E5EC]">
                    @foreach($activeRows as $idx => $row)
                    <tr class="hover:bg-[#F7F9FA] file-data-row">
                        <td class="px-4 py-2.5 text-[#798897]">{{ $idx + 1 }}</td>
                        <td class="px-4 py-2.5 font-mono text-[11px] font-bold text-[#4E5A64]">{{ $row['sheet'] ?? '-' }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap">{{ \Carbon\Carbon::parse($row['transaction_date'])->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $row['type'] === 'pemasukan' ? 'bg-[#D8F2E4] text-emerald-800' : 'bg-[#FFDADF] text-rose-800' }}">
                                {{ $row['type'] }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 font-semibold">{{ $row['category'] }}</td>
                        <td class="px-4 py-2.5 text-[#4E5A64]">{{ $row['description'] }}</td>
                        <td class="px-4 py-2.5 text-right font-bold whitespace-nowrap {{ $row['type'] === 'pemasukan' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $row['type'] === 'pemasukan' ? '+' : '-' }} Rp {{ number_format($row['amount'], 0, ',', '.') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const uploadForm = document.getElementById('uploadFinancialForm');
    const fileInput = document.getElementById('financialFileInput');
    const fileLabel = document.getElementById('selectedFileLabel');
    const fileNameClient = document.getElementById('fileNameClientInput');
    const previewBadge = document.getElementById('instantPreviewBadge');
    const rowCountSpan = document.getElementById('instantRowCount');
    const sheetInfoP = document.getElementById('instantSheetInfo');
    const sheetSelectorWrap = document.getElementById('sheetSelectorWrap');
    const sheetSelector = document.getElementById('sheetSelector');
    const importModeSelect = document.getElementById('importModeSelect');
    const submitBtn = document.getElementById('submitUploadBtn');
    const ajaxErrorBox = document.getElementById('ajaxErrorBox');
    const progressWrap = document.getElementById('uploadProgressWrap');
    const progressBar = document.getElementById('uploadProgressBar');
    const progressPct = document.getElementById('uploadProgressPct');
    const progressText = document.getElementById('uploadProgressText');

    const CHUNK_URL = "{{ route('uploads.chunk') }}";
    const CSRF_TOKEN = "{{ csrf_token() }}";

    let parsedBySheet = {};
    let activeCombinedRows = [];
    let currentFileBaseName = '';

    const HEADER_KEYWORDS = ['tanggal', 'tgl', 'date', 'keterangan', 'uraian', 'masuk', 'keluar', 'pemasukan', 'pengeluaran', 'nominal', 'jumlah', 'amount'];

    function showError(msg) {
        ajaxErrorBox.innerHTML = '<i class="fa-solid fa-circle-xmark mr-2"></i>' + msg;
        ajaxErrorBox.classList.remove('hidden');
        ajaxErrorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function toBase64Utf8(str) {
        const bytes = new TextEncoder().encode(str);
        let binString = '';
        for (let i = 0; i < bytes.byteLength; i++) {
            binString += String.fromCharCode(bytes[i]);
        }
        return btoa(binString);
    }

    function formatCellDate(cell) {
        if (cell instanceof Date && !isNaN(cell.getTime())) {
            const y = cell.getFullYear();
            const m = String(cell.getMonth() + 1).padStart(2, '0');
            const d = String(cell.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }
        return cell !== null && cell !== undefined ? String(cell).trim() : '';
    }

    function extractRowsFromSheet(sheet, sheetName) {
        const matrix = XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '', raw: true });
        if (!matrix || matrix.length < 2) return [];

        let headerIdx = 0;
        for (let i = 0; i < Math.min(15, matrix.length); i++) {
            let matches = 0;
            for (let c = 0; c < matrix[i].length; c++) {
                const val = String(matrix[i][c] || '').trim().toLowerCase();
                if (HEADER_KEYWORDS.includes(val)) matches++;
            }
            if (matches >= 2) {
                headerIdx = i;
                break;
            }
        }

        const headers = matrix[headerIdx].map(h => String(h || '').trim());
        const out = [];

        for (let r = headerIdx + 1; r < matrix.length; r++) {
            const row = matrix[r];
            if (!row || row.length === 0) continue;

            const obj = { _sheet: sheetName };
            let nonEmpty = 0;
            for (let c = 0; c < headers.length; c++) {
                const key = headers[c];
                if (!key) continue;
                const formatted = formatCellDate(row[c]);
                if (formatted !== '') {
                    obj[key] = formatted;
                    nonEmpty++;
                }
            }
            if (nonEmpty >= 2) {
                out.push(obj);
            }
        }
        return out;
    }

    function rebuildPayload() {
        const selected = sheetSelector.value;
        let combined = [];
        let activeSheetNames = [];

        Object.keys(parsedBySheet).forEach(function (sName) {
            if (selected === '__ALL__' || selected === sName) {
                if (parsedBySheet[sName].length > 0) {
                    combined = combined.concat(parsedBySheet[sName]);
                    activeSheetNames.push(sName);
                }
            }
        });

        activeCombinedRows = combined;
        fileNameClient.value = selected === '__ALL__'
            ? currentFileBaseName
            : (currentFileBaseName + ' [Sheet ' + selected + ']');

        if (combined.length > 0) {
            rowCountSpan.textContent = combined.length + ' baris terdeteksi dari ' + activeSheetNames.length + ' sheet (' + activeSheetNames.join(', ') + ')';
            sheetInfoP.textContent = 'Siap dikirim bertahap ke database (bebas blokir firewall & anti gagal simpan).';
            previewBadge.classList.remove('hidden');
            ajaxErrorBox.classList.add('hidden');
        } else {
            previewBadge.classList.add('hidden');
        }
    }

    if (fileInput) {
        fileInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;

            currentFileBaseName = file.name;
            fileLabel.textContent = file.name;
            fileNameClient.value = file.name;
            parsedBySheet = {};
            activeCombinedRows = [];

            const ext = (file.name.split('.').pop() || '').toLowerCase();

            // Jika file JSON, baca langsung teksnya
            if (ext === 'json') {
                const reader = new FileReader();
                reader.onload = function (evt) {
                    try {
                        const arr = JSON.parse(evt.target.result);
                        if (Array.isArray(arr)) {
                            parsedBySheet = { 'JSON': arr };
                            sheetSelectorWrap.classList.add('hidden');
                            sheetSelector.innerHTML = '<option value="__ALL__">Semua Data</option>';
                            rebuildPayload();
                        }
                    } catch (err) {
                        console.warn('JSON parse fallback:', err);
                    }
                };
                reader.readAsText(file);
                return;
            }

            if (typeof XLSX !== 'undefined') {
                const reader = new FileReader();
                reader.onload = function (evt) {
                    try {
                        const data = new Uint8Array(evt.target.result);
                        const workbook = XLSX.read(data, { type: 'array', cellDates: true });

                        sheetSelector.innerHTML = '<option value="__ALL__">Semua Sheet Sekaligus (' + workbook.SheetNames.length + ' Sheet)</option>';

                        workbook.SheetNames.forEach(function (sName) {
                            const rows = extractRowsFromSheet(workbook.Sheets[sName], sName);
                            parsedBySheet[sName] = rows;
                            const opt = document.createElement('option');
                            opt.value = sName;
                            opt.textContent = 'Hanya Sheet: ' + sName + ' (' + rows.length + ' baris)';
                            sheetSelector.appendChild(opt);
                        });

                        if (workbook.SheetNames.length > 1) {
                            sheetSelectorWrap.classList.remove('hidden');
                        } else {
                            sheetSelectorWrap.classList.add('hidden');
                        }

                        rebuildPayload();
                    } catch (err) {
                        console.warn('Fallback ke parser server:', err);
                    }
                };
                reader.readAsArrayBuffer(file);
            }
        });
    }

    if (sheetSelector) {
        sheetSelector.addEventListener('change', rebuildPayload);
    }

    // Kirim bertahap per 35 baris via AJAX JSON kecil (~3 KB/request) agar 100% masuk ke database & bebas blokir Vercel!
    if (uploadForm) {
        uploadForm.addEventListener('submit', async function (e) {
            if (activeCombinedRows.length === 0) {
                if (!fileInput.files || fileInput.files.length === 0) {
                    e.preventDefault();
                    showError('Silakan pilih file keuangan (.xlsx, .xls, .csv, atau .json) terlebih dahulu.');
                }
                return; // fallback ke submit form server-side biasa bila SheetJS tidak aktif
            }

            e.preventDefault();
            ajaxErrorBox.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Menyimpan ke Database...';
            progressWrap.classList.remove('hidden');

            const CHUNK_SIZE = 35;
            const totalChunks = Math.ceil(activeCombinedRows.length / CHUNK_SIZE);
            let uploadId = null;
            let carryDate = null;
            let redirectUrl = null;

            try {
                for (let idx = 0; idx < totalChunks; idx++) {
                    const slice = activeCombinedRows.slice(idx * CHUNK_SIZE, (idx + 1) * CHUNK_SIZE);
                    const isLast = (idx === totalChunks - 1);
                    const pct = Math.round(((idx + 1) / totalChunks) * 100);

                    progressText.textContent = `Menyimpan paket ${idx + 1} dari ${totalChunks}...`;
                    progressPct.textContent = pct + '%';
                    progressBar.style.width = pct + '%';

                    const bodyParams = new URLSearchParams();
                    bodyParams.append('_token', CSRF_TOKEN);
                    if (uploadId) bodyParams.append('upload_id', uploadId);
                    if (carryDate) bodyParams.append('carry_date', carryDate);
                    bodyParams.append('file_name', fileNameClient.value || currentFileBaseName || 'Laporan Keuangan.xlsx');
                    bodyParams.append('import_mode', importModeSelect.value);
                    bodyParams.append('is_last', isLast ? '1' : '0');
                    bodyParams.append('chunk_b64', toBase64Utf8(JSON.stringify(slice)));

                    const resp = await fetch(CHUNK_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-CSRF-TOKEN': CSRF_TOKEN
                        },
                        body: bodyParams.toString()
                    });

                    const rawText = await resp.text();
                    let result = null;
                    try {
                        result = JSON.parse(rawText);
                    } catch (parseErr) {
                        throw new Error('Server mengembalikan respons tak terduga (HTTP ' + resp.status + '): ' + rawText.substring(0, 180));
                    }

                    if (!resp.ok || !result.ok) {
                        throw new Error(result.message || ('Gagal menyimpan paket ' + (idx + 1) + ' (HTTP ' + resp.status + ')'));
                    }

                    uploadId = result.upload_id;
                    carryDate = result.carry_date;
                    redirectUrl = result.redirect_url;
                }

                progressText.textContent = 'Selesai! Memuat tabel transaksi...';
                window.location.href = redirectUrl || '/upload-keuangan?ok=1';
            } catch (err) {
                showError(err.message);
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles mr-2"></i> Proses & Baca File Keuangan';
                progressWrap.classList.add('hidden');
            }
        });
    }

    // Filter pencarian langsung di tabel pembaca file
    const searchInput = document.getElementById('searchFileRows');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.toLowerCase();
            document.querySelectorAll('.file-data-row').forEach(function (tr) {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }
});
</script>
@endsection
