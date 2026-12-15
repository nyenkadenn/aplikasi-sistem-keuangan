@extends('layouts.app')

@section('page_title', 'Upload & Baca File Keuangan')
@section('page_subtitle', 'Unggah file Excel (.xlsx, .xls), CSV, atau JSON untuk dibaca langsung di aplikasi dan diimpor ke Kas Utama')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<div class="space-y-6">
    <!-- Bagian Atas: Form Upload + Panduan & Template -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Upload File Keuangan -->
        <div class="bg-white p-5 rounded-xl border border-[#D8DCDF] shadow-sm h-fit">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h3 class="font-bold text-slate-800 text-sm flex items-center">
                    <i class="fa-solid fa-file-arrow-up text-blue-600 mr-2 text-base"></i> Upload File Keuangan
                </h3>
                <a href="{{ route('uploads.template') }}" class="text-[11px] font-semibold text-blue-600 hover:text-blue-800 bg-blue-50 px-2.5 py-1 rounded-md">
                    <i class="fa-solid fa-download mr-1"></i> Template CSV
                </a>
            </div>

            <form id="uploadFinancialForm" action="{{ route('uploads.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="parsed_payload" id="parsedPayloadInput">
                <input type="hidden" name="file_name_client" id="fileNameClientInput">

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Pilih File Keuangan (.xlsx, .xls, .csv, .json)</label>
                    <label for="financialFileInput" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-slate-300 hover:border-blue-500 rounded-xl cursor-pointer bg-slate-50 hover:bg-blue-50/40 transition p-4 text-center">
                        <i class="fa-solid fa-cloud-arrow-up text-2xl text-blue-500 mb-2"></i>
                        <span id="selectedFileLabel" class="font-semibold text-slate-700 text-xs">Klik untuk memilih file Excel / CSV</span>
                        <span class="text-[11px] text-slate-400 mt-1">Maksimal 5 MB • Otomatis terbaca di tabel aplikasi</span>
                        <input id="financialFileInput" type="file" name="financial_file" accept=".csv,.xlsx,.xls,.json,.txt" required class="hidden">
                    </label>
                </div>

                <!-- Indikator Pratinjau Instan Client-Side -->
                <div id="instantPreviewBadge" class="hidden bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-lg text-xs">
                    <div class="font-bold flex items-center">
                        <i class="fa-solid fa-bolt text-emerald-600 mr-1.5"></i>
                        <span id="instantRowCount">0 baris terdeteksi</span>
                    </div>
                    <p class="text-[11px] text-emerald-700 mt-0.5">Data siap diunggah dan ditampilkan ke sistem.</p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Mode Pembacaan Data</label>
                    <select name="import_mode" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                        <option value="import_now">Baca File & Langsung Masukkan ke Kas Utama / Laporan</option>
                        <option value="preview_only">Baca & Tampilkan Saja (Tinjau Dulu Sebelum Masuk Kas)</option>
                    </select>
                </div>

                <button type="submit" class="w-full py-2.5 bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] font-bold rounded-lg shadow transition flex items-center justify-center">
                    <i class="fa-solid fa-wand-magic-sparkles mr-2"></i> Proses & Baca File Keuangan
                </button>
            </form>

            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-500 leading-relaxed">
                <strong>Format Kolom yang Didukung Otomatis:</strong><br>
                <code>tanggal</code>, <code>tipe</code> (pemasukan/pengeluaran), <code>kategori</code>, <code>keterangan</code>, <code>nominal</code> (atau kolom terpisah <code>pemasukan</code> & <code>pengeluaran</code>).
            </div>
        </div>

        <!-- Daftar Riwayat File yang Sudah Diupload -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-[#D8DCDF] shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h4 class="font-bold text-slate-800 text-sm">Riwayat File Keuangan Terunggah</h4>
                        <p class="text-xs text-slate-400">Klik tombol "Lihat Isi" untuk membaca rincian transaksi di dalam file</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-slate-500 uppercase border-b border-[#D8DCDF]">
                            <tr>
                                <th class="px-4 py-3">Nama File</th>
                                <th class="px-4 py-3 text-center">Baris</th>
                                <th class="px-4 py-3 text-right">Total Masuk</th>
                                <th class="px-4 py-3 text-right">Total Keluar</th>
                                <th class="px-4 py-3 text-center">Status Kas</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($uploads as $up)
                            <tr class="hover:bg-slate-50 {{ isset($activeUpload) && $activeUpload && $activeUpload->id === $up->id ? 'bg-blue-50/50' : '' }}">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-800 flex items-center">
                                        <span class="px-1.5 py-0.5 text-[10px] rounded bg-slate-200 text-slate-700 mr-2 font-mono">{{ $up->file_type }}</span>
                                        {{ $up->file_name }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        Diupload {{ $up->created_at->format('d/m/Y H:i') }} oleh {{ $up->user->name ?? 'Petugas' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-slate-700">{{ $up->total_rows }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-600 whitespace-nowrap">
                                    Rp {{ number_format($up->total_pemasukan, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-rose-600 whitespace-nowrap">
                                    Rp {{ number_format($up->total_pengeluaran, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @if($up->imported_to_transactions)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">
                                        <i class="fa-solid fa-check mr-0.5"></i> Masuk Kas
                                    </span>
                                    @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">
                                        Pratinjau
                                    </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center space-x-1.5">
                                        <a href="{{ route('uploads.index', ['view' => $up->id]) }}"
                                            class="px-2.5 py-1 rounded bg-[#A3BCD6] hover:bg-[#8FAAC8] text-[#293744] font-semibold text-[11px]">
                                            <i class="fa-regular fa-eye mr-1"></i> Lihat Isi
                                        </a>
                                        <form action="{{ route('uploads.destroy', $up->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat file keuangan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded" title="Hapus File">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-400">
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
            <div class="p-3 border-t border-slate-100">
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
        <div class="p-4 sm:p-5 border-b border-[#D8DCDF] flex flex-wrap items-center justify-between gap-4 bg-slate-50/60">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-blue-100 text-blue-700">Isi File Terbaca</span>
                    <h4 class="font-bold text-slate-800 text-sm sm:text-base">{{ $activeUpload->file_name }}</h4>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Menampilkan <strong>{{ count($activeRows) }}</strong> baris transaksi yang terbaca dari file keuangan.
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
                <a href="{{ route('reports.index') }}" class="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold rounded-lg flex items-center hover:bg-emerald-100">
                    <i class="fa-solid fa-circle-check mr-1.5"></i> Sudah Masuk ke Laporan Kas
                </a>
                @endif
            </div>
        </div>

        <!-- Kartu Ringkasan Isi File -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 sm:p-5 border-b border-slate-100">
            <div class="bg-emerald-50 border border-emerald-200 p-3.5 rounded-xl">
                <span class="text-[11px] font-semibold text-emerald-700 uppercase">Pemasukan Terbaca di File</span>
                <div class="text-base sm:text-lg font-extrabold text-emerald-800 mt-0.5">
                    Rp {{ number_format($activeUpload->total_pemasukan, 0, ',', '.') }}
                </div>
            </div>
            <div class="bg-rose-50 border border-rose-200 p-3.5 rounded-xl">
                <span class="text-[11px] font-semibold text-rose-700 uppercase">Pengeluaran Terbaca di File</span>
                <div class="text-base sm:text-lg font-extrabold text-rose-800 mt-0.5">
                    Rp {{ number_format($activeUpload->total_pengeluaran, 0, ',', '.') }}
                </div>
            </div>
            <div class="bg-blue-50 border border-blue-200 p-3.5 rounded-xl">
                <span class="text-[11px] font-semibold text-blue-700 uppercase">Selisih / Saldo File</span>
                <div class="text-base sm:text-lg font-extrabold text-blue-800 mt-0.5">
                    Rp {{ number_format($selisihFile, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- Pencarian Cepat Isi Tabel File -->
        <div class="px-4 sm:px-5 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-semibold text-slate-600">Tabel Rincian Data File Keuangan</span>
            <div class="relative w-full sm:w-64">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" id="searchFileRows" placeholder="Cari kategori atau keterangan..."
                    class="w-full pl-8 pr-3 py-1.5 border border-slate-300 rounded-lg text-xs focus:ring-2 focus:ring-blue-600 focus:outline-none">
            </div>
        </div>

        <!-- Tabel Data yang Terbaca dari File -->
        <div class="overflow-x-auto max-h-[460px]">
            <table class="w-full text-left text-xs text-slate-600" id="parsedDataTable">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-[#D8DCDF] sticky top-0">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Keterangan / Uraian</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($activeRows as $idx => $row)
                    <tr class="hover:bg-slate-50 file-data-row">
                        <td class="px-4 py-2.5 text-slate-400">{{ $idx + 1 }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap">{{ \Carbon\Carbon::parse($row['transaction_date'])->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $row['type'] === 'pemasukan' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $row['type'] }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800">{{ $row['category'] }}</td>
                        <td class="px-4 py-2.5 text-slate-600">{{ $row['description'] }}</td>
                        <td class="px-4 py-2.5 text-right font-bold whitespace-nowrap {{ $row['type'] === 'pemasukan' ? 'text-emerald-600' : 'text-rose-600' }}">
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
    const fileInput = document.getElementById('financialFileInput');
    const fileLabel = document.getElementById('selectedFileLabel');
    const payloadInput = document.getElementById('parsedPayloadInput');
    const fileNameClient = document.getElementById('fileNameClientInput');
    const previewBadge = document.getElementById('instantPreviewBadge');
    const rowCountSpan = document.getElementById('instantRowCount');

    if (fileInput) {
        fileInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;

            fileLabel.textContent = file.name;
            fileNameClient.value = file.name;

            // Gunakan SheetJS di browser agar file Excel (.xls / .xlsx) & CSV langsung terbaca dengan akurat
            if (typeof XLSX !== 'undefined') {
                const reader = new FileReader();
                reader.onload = function (evt) {
                    try {
                        const data = new Uint8Array(evt.target.result);
                        const workbook = XLSX.read(data, { type: 'array', cellDates: true });
                        const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                        const jsonRows = XLSX.utils.sheet_to_json(firstSheet, { defval: '', raw: false });

                        if (jsonRows && jsonRows.length > 0) {
                            payloadInput.value = JSON.stringify(jsonRows);
                            rowCountSpan.textContent = jsonRows.length + ' baris data keuangan siap dibaca dari "' + file.name + '"';
                            previewBadge.classList.remove('hidden');
                        }
                    } catch (err) {
                        console.warn('Fallback ke parser server:', err);
                    }
                };
                reader.readAsArrayBuffer(file);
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
