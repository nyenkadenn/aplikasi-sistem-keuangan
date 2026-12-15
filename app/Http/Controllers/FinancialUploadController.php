<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FinancialUpload;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

class FinancialUploadController extends Controller
{
    private function ensureTableExists(): void
    {
        try {
            if (!Schema::hasTable('financial_uploads')) {
                Schema::create('financial_uploads', function ($table) {
                    $table->id();
                    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                    $table->string('file_name');
                    $table->string('file_type', 30)->default('csv');
                    $table->integer('total_rows')->default(0);
                    $table->decimal('total_pemasukan', 15, 2)->default(0);
                    $table->decimal('total_pengeluaran', 15, 2)->default(0);
                    $table->longText('rows_json')->nullable();
                    $table->boolean('imported_to_transactions')->default(false);
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Abaikan jika user DB tidak memiliki izin DDL otomatis
        }
    }

    public function index(Request $request)
    {
        $this->ensureTableExists();

        $uploads = collect();
        $activeUpload = null;

        try {
            $uploads = FinancialUpload::with('user')->latest()->paginate(8);
            if ($request->filled('view')) {
                $activeUpload = FinancialUpload::with('user')->find($request->view);
            } elseif ($uploads->count() > 0) {
                $activeUpload = $uploads->first();
            }
        } catch (QueryException $e) {
            // Tabel belum ada di database
        }

        return view('uploads.index', compact('uploads', 'activeUpload'));
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_file_keuangan_st_martinus.csv"',
        ];

        $csvContent = "\xEF\xBB\xBF" . implode("\n", [
            'tanggal,tipe,kategori,keterangan,nominal',
            date('Y-m-d') . ',pemasukan,Kolekte I (Mingguan),Kolekte Misa Minggu Pagi,3250000',
            date('Y-m-d') . ',pemasukan,Donasi / Iuran Umat,Sumbangan Lingkungan St. Yosef,1500000',
            date('Y-m-d') . ',pengeluaran,Listrik Air & Internet,Tagihan Listrik & WiFi Gereja,650000',
            date('Y-m-d') . ',pengeluaran,Operasional Liturgi & Sakramen,Pembelian Hosti dan Anggur Misa,420000',
        ]);

        return response($csvContent, 200, $headers);
    }

    public function store(Request $request)
    {
        $this->ensureTableExists();

        $request->validate([
            'financial_file' => 'nullable|file|max:5120',
            'parsed_payload' => 'nullable|string',
            'file_name_client' => 'nullable|string|max:255',
            'import_mode' => 'required|in:preview_only,import_now',
        ]);

        $rows = [];
        $fileName = 'file-keuangan.csv';
        $ext = 'csv';

        if ($request->hasFile('financial_file')) {
            $file = $request->file('financial_file');
            $fileName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());

            if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls', 'json'])) {
                return back()->with('error', 'Format file tidak didukung. Gunakan file Excel (.xlsx / .xls), CSV (.csv), atau JSON (.json).');
            }

            if ($ext === 'csv' || $ext === 'txt') {
                $rows = $this->parseCsvFile($file->getRealPath());
            } elseif ($ext === 'json') {
                $rawJson = json_decode(file_get_contents($file->getRealPath()), true);
                if (is_array($rawJson)) {
                    $rows = $this->normalizeRawRows($rawJson);
                }
            } elseif ($ext === 'xlsx' && class_exists(ZipArchive::class)) {
                $rows = $this->parseXlsxFile($file->getRealPath());
            }
        }

        // Fallback dari parser SheetJS client-side (mendukung .xls / .xlsx penuh meskipun ekstensi zip PHP tidak aktif)
        if (empty($rows) && $request->filled('parsed_payload')) {
            $decoded = json_decode($request->parsed_payload, true);
            if (is_array($decoded)) {
                $rows = $this->normalizeRawRows($decoded);
                if ($request->filled('file_name_client')) {
                    $fileName = $request->file_name_client;
                    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION) ?: 'xlsx');
                }
            }
        }

        if (empty($rows)) {
            return back()->with('error', 'File keuangan gagal dibaca atau tidak berisi baris data yang valid. Pastikan kolom Tanggal, Tipe/Jenis, Kategori, Keterangan, dan Nominal tersedia.');
        }

        $totalPemasukan = collect($rows)->where('type', 'pemasukan')->sum('amount');
        $totalPengeluaran = collect($rows)->where('type', 'pengeluaran')->sum('amount');
        $imported = false;

        DB::beginTransaction();
        try {
            if ($request->import_mode === 'import_now') {
                $this->insertRowsToTransactions($rows);
                $imported = true;
            }

            $upload = FinancialUpload::create([
                'user_id' => auth()->id(),
                'file_name' => $fileName,
                'file_type' => strtoupper($ext),
                'total_rows' => count($rows),
                'total_pemasukan' => $totalPemasukan,
                'total_pengeluaran' => $totalPengeluaran,
                'rows_json' => $rows,
                'imported_to_transactions' => $imported,
            ]);

            DB::commit();

            $msg = $imported
                ? 'File "' . $fileName . '" berhasil dibaca (' . count($rows) . ' baris) dan langsung dimasukkan ke Pembukuan Kas & Laporan!'
                : 'File "' . $fileName . '" berhasil diupload dan terbaca (' . count($rows) . ' baris). Silakan tinjau tabel di bawah.';

            return redirect()->route('uploads.index', ['view' => $upload->id])->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat menyimpan data file keuangan: ' . $e->getMessage());
        }
    }

    public function importToTransactions(FinancialUpload $upload)
    {
        if ($upload->imported_to_transactions) {
            return back()->with('error', 'Data dari file ini sudah pernah diimpor ke transaksi kas utama.');
        }

        $rows = $upload->rows_json ?? [];
        if (empty($rows)) {
            return back()->with('error', 'Tidak ada data baris yang dapat diimpor.');
        }

        DB::beginTransaction();
        try {
            $this->insertRowsToTransactions($rows);
            $upload->update(['imported_to_transactions' => true]);
            DB::commit();

            return redirect()->route('uploads.index', ['view' => $upload->id])
                ->with('success', count($rows) . ' transaksi dari file "' . $upload->file_name . '" berhasil dimasukkan ke Kas Utama & Laporan!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengimpor ke transaksi kas: ' . $e->getMessage());
        }
    }

    public function destroy(FinancialUpload $upload)
    {
        $name = $upload->file_name;
        $upload->delete();
        return redirect()->route('uploads.index')->with('success', 'Riwayat file "' . $name . '" berhasil dihapus.');
    }

    private function insertRowsToTransactions(array $rows): void
    {
        foreach ($rows as $row) {
            $category = Category::whereRaw('LOWER(name) = ?', [strtolower($row['category'])])
                ->where('type', $row['type'])
                ->first();

            if (!$category) {
                $category = Category::create([
                    'name' => $row['category'],
                    'type' => $row['type'],
                    'description' => 'Kategori otomatis dari upload file keuangan',
                ]);
            }

            Transaction::create([
                'user_id' => auth()->id(),
                'category_id' => $category->id,
                'type' => $row['type'],
                'amount' => $row['amount'],
                'transaction_date' => $row['transaction_date'],
                'description' => $row['description'],
            ]);
        }
    }

    private function parseCsvFile(string $path): array
    {
        $content = file_get_contents($path);
        // Hapus UTF-8 BOM jika ada
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', trim($content));

        if (count($lines) < 2) {
            return [];
        }

        // Deteksi delimiter koma atau titik koma (Excel Indonesia sering memakai ';')
        $firstLine = $lines[0];
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $headers = array_map(fn($h) => strtolower(trim($h)), str_getcsv($firstLine, $delimiter));
        $rawAssoc = [];

        for ($i = 1; $i < count($lines); $i++) {
            if (trim($lines[$i]) === '') {
                continue;
            }
            $cols = str_getcsv($lines[$i], $delimiter);
            $item = [];
            foreach ($headers as $idx => $headerName) {
                $item[$headerName] = $cols[$idx] ?? '';
            }
            $rawAssoc[] = $item;
        }

        return $this->normalizeRawRows($rawAssoc);
    }

    private function parseXlsxFile(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        $sharedStrings = [];
        if (($ssXml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = @simplexml_load_string($ssXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $xml = @simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData->row)) {
            return [];
        }

        $matrix = [];
        foreach ($xml->sheetData->row as $row) {
            $rowCells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $colLetters = preg_replace('/[0-9]/', '', $ref);
                $colIndex = $this->columnIndexFromString($colLetters);

                $type = (string) $c['t'];
                $val = (string) $c->v;
                if ($type === 's') {
                    $val = $sharedStrings[(int) $val] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) $c->is->t;
                }
                $rowCells[$colIndex] = trim($val);
            }
            if (!empty($rowCells)) {
                $maxIdx = max(array_keys($rowCells));
                $ordered = [];
                for ($k = 0; $k <= $maxIdx; $k++) {
                    $ordered[] = $rowCells[$k] ?? '';
                }
                $matrix[] = $ordered;
            }
        }

        if (count($matrix) < 2) {
            return [];
        }

        $headers = array_map(fn($h) => strtolower(trim($h)), $matrix[0]);
        $rawAssoc = [];
        for ($i = 1; $i < count($matrix); $i++) {
            $item = [];
            foreach ($headers as $idx => $hName) {
                if ($hName !== '') {
                    $item[$hName] = $matrix[$i][$idx] ?? '';
                }
            }
            $rawAssoc[] = $item;
        }

        return $this->normalizeRawRows($rawAssoc);
    }

    private function columnIndexFromString(string $letters): int
    {
        $letters = strtoupper($letters);
        $num = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $num = $num * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $num - 1);
    }

    private function normalizeRawRows(array $rawRows): array
    {
        $normalized = [];

        foreach ($rawRows as $raw) {
            if (!is_array($raw)) {
                continue;
            }

            $lower = [];
            foreach ($raw as $k => $v) {
                $cleanKey = strtolower(trim(preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $k), '_'));
                $lower[$cleanKey] = is_scalar($v) ? trim((string) $v) : '';
            }

            $dateRaw = $this->pickValue($lower, ['tanggal', 'date', 'transaction_date', 'tgl', 'tanggal_transaksi']);
            $typeRaw = strtolower($this->pickValue($lower, ['tipe', 'type', 'jenis', 'jenis_transaksi', 'arus']));
            $catRaw = $this->pickValue($lower, ['kategori', 'category', 'pos', 'pos_kas', 'akun']);
            $descRaw = $this->pickValue($lower, ['keterangan', 'description', 'uraian', 'catatan', 'deskripsi']);
            $amountRaw = $this->pickValue($lower, ['nominal', 'jumlah', 'amount', 'nilai', 'total', 'saldo']);

            // Dukungan format buku kas dengan kolom terpisah Debit/Pemasukan & Kredit/Pengeluaran
            $inRaw = $this->pickValue($lower, ['pemasukan', 'masuk', 'debit', 'kas_masuk']);
            $outRaw = $this->pickValue($lower, ['pengeluaran', 'keluar', 'kredit', 'kas_keluar']);

            $amount = $this->parseAmount($amountRaw);
            $type = 'pemasukan';

            if ($amount <= 0 && ($inRaw !== '' || $outRaw !== '')) {
                $inVal = $this->parseAmount($inRaw);
                $outVal = $this->parseAmount($outRaw);
                if ($inVal > 0) {
                    $type = 'pemasukan';
                    $amount = $inVal;
                } elseif ($outVal > 0) {
                    $type = 'pengeluaran';
                    $amount = $outVal;
                }
            } else {
                if (in_array($typeRaw, ['pengeluaran', 'keluar', 'out', 'expense', 'kredit', 'debit_keluar', 'belanja'])) {
                    $type = 'pengeluaran';
                } elseif (in_array($typeRaw, ['pemasukan', 'masuk', 'in', 'income', 'debit'])) {
                    $type = 'pemasukan';
                } elseif ($amount < 0) {
                    $type = 'pengeluaran';
                    $amount = abs($amount);
                }
            }

            if ($amount <= 0) {
                continue;
            }

            $parsedDate = $this->parseDate($dateRaw);
            $categoryName = $catRaw !== '' ? $catRaw : ($type === 'pemasukan' ? 'Pemasukan Lainnya' : 'Pengeluaran Operasional');
            $description = $descRaw !== '' ? $descRaw : ('Impor data keuangan - ' . $categoryName);

            $normalized[] = [
                'transaction_date' => $parsedDate,
                'type' => $type,
                'category' => $categoryName,
                'description' => mb_substr($description, 0, 250),
                'amount' => $amount,
            ];
        }

        return $normalized;
    }

    private function pickValue(array $row, array $candidates): string
    {
        foreach ($candidates as $key) {
            if (isset($row[$key]) && $row[$key] !== '') {
                return $row[$key];
            }
        }
        return '';
    }

    private function parseAmount(string $val): float
    {
        if ($val === '') {
            return 0;
        }
        // Bersihkan Rp, spasi, karakter mata uang
        $clean = preg_replace('/[^0-9,.-]/', '', $val);
        if ($clean === '' || $clean === '-') {
            return 0;
        }

        // Tangani format ribuan Indonesia (1.500.000 atau 1.500.000,00) vs Internasional (1,500,000.00)
        $lastComma = strrpos($clean, ',');
        $lastDot = strrpos($clean, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                // Format 1.250.000,50
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                // Format 1,250,000.50
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($lastDot !== false) {
            // Cek apakah titik adalah pemisah ribuan (contoh 250.000 atau 1.500.000)
            $parts = explode('.', $clean);
            if (count($parts) > 2 || (count($parts) === 2 && strlen($parts[1]) === 3)) {
                $clean = str_replace('.', '', $clean);
            }
        } elseif ($lastComma !== false) {
            $parts = explode(',', $clean);
            if (count($parts) > 2 || (count($parts) === 2 && strlen($parts[1]) === 3)) {
                $clean = str_replace(',', '', $clean);
            } else {
                $clean = str_replace(',', '.', $clean);
            }
        }

        return (float) $clean;
    }

    private function parseDate(string $val): string
    {
        if ($val === '') {
            return now()->toDateString();
        }

        // Jika berupa serial date angka dari Excel (contoh: 45658)
        if (is_numeric($val) && (int) $val > 25000 && (int) $val < 80000) {
            $unix = ((int) $val - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }

        // Coba format dd/mm/yyyy atau dd-mm-yyyy
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $val, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        try {
            return Carbon::parse($val)->toDateString();
        } catch (\Throwable $e) {
            return now()->toDateString();
        }
    }
}
