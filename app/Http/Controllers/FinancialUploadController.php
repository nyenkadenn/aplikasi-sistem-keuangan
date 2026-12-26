<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FinancialUpload;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class FinancialUploadController extends Controller
{
    private const OPENING_CATEGORY = 'Saldo Awal';

    /** Literal '1'/'0' diterima PostgreSQL untuk kolom boolean maupun smallint. */
    private static function flag(bool $value): \Illuminate\Contracts\Database\Query\Expression
    {
        return DB::raw($value ? "'1'" : "'0'");
    }

    private function markImported(FinancialUpload $upload): void
    {
        // Lewat query langsung: Eloquent menganggap dua ekspresi mentah pada kolom boolean sama
        // sehingga perubahan pada model yang baru dibuat tidak tersimpan.
        FinancialUpload::whereKey($upload->id)->update(['imported_to_transactions' => self::flag(true)]);
    }

    private function ensureTableExists(): void
    {
        try {
            DB::statement("
                CREATE TABLE IF NOT EXISTS financial_uploads (
                    id BIGSERIAL PRIMARY KEY,
                    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                    file_name VARCHAR(255) NOT NULL,
                    file_type VARCHAR(30) NOT NULL DEFAULT 'XLSX',
                    total_rows INTEGER NOT NULL DEFAULT 0,
                    total_pemasukan NUMERIC(15, 2) NOT NULL DEFAULT 0,
                    total_pengeluaran NUMERIC(15, 2) NOT NULL DEFAULT 0,
                    rows_json TEXT NULL,
                    imported_to_transactions BOOLEAN NOT NULL DEFAULT FALSE,
                    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
                )
            ");
        } catch (\Throwable $e) {
            // Abaikan bila database sedang menggunakan driver selain PostgreSQL
        }
    }

    public function index(Request $request)
    {
        $this->ensureTableExists();

        $uploads = collect();
        $activeUpload = null;
        $dbError = null;

        try {
            $uploads = FinancialUpload::with('user')->latest()->paginate(8);
            if ($request->filled('view')) {
                $activeUpload = FinancialUpload::with('user')->find($request->view);
            } elseif ($uploads->count() > 0) {
                $activeUpload = $uploads->first();
            }
        } catch (QueryException $e) {
            $dbError = 'Tabel financial_uploads belum tersedia di Supabase. Jalankan skrip SUPABASE_SETUP.sql di SQL Editor Supabase.';
        }

        return view('uploads.index', compact('uploads', 'activeUpload', 'dbError'));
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

    /**
     * Endpoint AJAX bertahap (Chunked Batch Upload) agar aman 100% dari Vercel WAF,
     * bebas batas ukuran form PHP, dan bebas isu kehilangan flash-session cookie.
     */
    public function storeChunk(Request $request)
    {
        $this->ensureTableExists();

        try {
            $uploadId = $request->input('upload_id');
            $fileName = $request->input('file_name', 'Laporan Keuangan.xlsx');
            $importMode = $request->input('import_mode', 'import_now');
            $isLast = (bool) $request->input('is_last', true);
            $chunkB64 = $request->input('chunk_b64', '');
            $carryDate = $request->input('carry_date');

            $rawRows = [];
            if ($chunkB64 !== '') {
                $jsonStr = base64_decode($chunkB64, true);
                if ($jsonStr !== false) {
                    $decoded = json_decode($jsonStr, true);
                    if (is_array($decoded)) {
                        $rawRows = $decoded;
                    }
                }
            } elseif (is_array($request->input('rows'))) {
                $rawRows = $request->input('rows');
            }

            $skipped = 0;
            [$normalizedChunk, $nextCarryDate] = $this->normalizeRawRowsWithState($rawRows, $carryDate, !$uploadId);

            $ext = strtoupper(pathinfo(preg_replace('/\s*\[.*\]$/', '', $fileName), PATHINFO_EXTENSION) ?: 'XLSX');

            DB::beginTransaction();

            if (!$uploadId) {
                $upload = FinancialUpload::create([
                    'user_id' => auth()->id(),
                    'file_name' => $fileName,
                    'file_type' => $ext,
                    'total_rows' => 0,
                    'total_pemasukan' => 0,
                    'total_pengeluaran' => 0,
                    'rows_json' => [],
                    'imported_to_transactions' => self::flag(false),
                ]);
            } else {
                $upload = FinancialUpload::lockForUpdate()->findOrFail($uploadId);
                if ($upload->imported_to_transactions) {
                    throw new \RuntimeException('Data file ini sudah masuk ke buku kas.');
                }
            }

            if (!empty($normalizedChunk)) {
                $existingRows = $upload->rows_json ?? [];
                $mergedRows = array_merge($existingRows, $normalizedChunk);

                $addIn = collect($normalizedChunk)->where('type', 'pemasukan')->sum('amount');
                $addOut = collect($normalizedChunk)->where('type', 'pengeluaran')->sum('amount');

                $upload->update([
                    'total_rows' => count($mergedRows),
                    'total_pemasukan' => (float) $upload->total_pemasukan + $addIn,
                    'total_pengeluaran' => (float) $upload->total_pengeluaran + $addOut,
                    'rows_json' => $mergedRows,
                ]);
            }

            // Masuk buku kas sekaligus setelah paket terakhir, supaya unggahan yang terputus
            // tidak meninggalkan sebagian transaksi yang lalu tercatat ganda saat diulang.
            if ($isLast && $importMode === 'import_now' && $upload->total_rows > 0) {
                $skipped = $this->insertRowsToTransactions($upload->rows_json);
                $this->markImported($upload);
            }

            // Jika seluruh chunk selesai tapi ternyata 0 transaksi valid, hapus record kosong & beri pesan jelas
            if ($isLast && $upload->total_rows === 0) {
                $upload->delete();
                DB::commit();
                return response()->json([
                    'ok' => false,
                    'message' => 'Tidak ditemukan baris dengan angka nominal Masuk/Keluar yang terisi pada pilihan sheet tersebut (contoh: Sheet JUL–DES masih kosong nominalnya). Pilih Semua Sheet atau Sheet JAN–JUN.',
                ], 422);
            }

            DB::commit();

            return response()->json([
                'ok' => true,
                'upload_id' => $upload->id,
                'added_rows' => count($normalizedChunk),
                'total_rows' => $upload->total_rows,
                'carry_date' => $nextCarryDate,
                'redirect_url' => route('uploads.index', ['view' => $upload->id, 'ok' => 1, 'lewat' => $skipped]),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => 'Gagal menyimpan ke database: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $this->ensureTableExists();

        $request->validate([
            'financial_file' => 'nullable|file|max:10240',
            'payload_b64' => 'nullable|string',
            'parsed_payload' => 'nullable|string',
            'file_name_client' => 'nullable|string|max:255',
            'import_mode' => 'required|in:preview_only,import_now',
        ]);

        $rows = [];
        $fileName = 'file-keuangan.xlsx';
        $ext = 'xlsx';

        if ($request->filled('payload_b64')) {
            $jsonStr = base64_decode($request->payload_b64, true);
            if ($jsonStr !== false) {
                $decoded = json_decode($jsonStr, true);
                if (is_array($decoded)) {
                    $rows = $this->normalizeRawRows($decoded);
                    if ($request->filled('file_name_client')) {
                        $fileName = $request->file_name_client;
                        $ext = strtolower(pathinfo(preg_replace('/\s*\[.*\]$/', '', $fileName), PATHINFO_EXTENSION) ?: 'xlsx');
                    }
                }
            }
        }

        if (empty($rows) && $request->filled('parsed_payload')) {
            $decoded = json_decode($request->parsed_payload, true);
            if (is_array($decoded)) {
                $rows = $this->normalizeRawRows($decoded);
                if ($request->filled('file_name_client')) {
                    $fileName = $request->file_name_client;
                    $ext = strtolower(pathinfo(preg_replace('/\s*\[.*\]$/', '', $fileName), PATHINFO_EXTENSION) ?: 'xlsx');
                }
            }
        }

        if (empty($rows) && $request->hasFile('financial_file')) {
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
                $rows = $this->parseXlsxMultiSheet($file->getRealPath());
            }
        }

        if (empty($rows)) {
            return back()->with('error', 'File keuangan gagal dibaca atau tidak berisi baris nominal transaksi yang valid.');
        }

        $totalPemasukan = collect($rows)->where('type', 'pemasukan')->sum('amount');
        $totalPengeluaran = collect($rows)->where('type', 'pengeluaran')->sum('amount');
        $imported = false;
        $skipped = 0;

        DB::beginTransaction();
        try {
            if ($request->import_mode === 'import_now') {
                $skipped = $this->insertRowsToTransactions($rows);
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
                'imported_to_transactions' => self::flag($imported),
            ]);

            DB::commit();

            return redirect()->route('uploads.index', ['view' => $upload->id, 'ok' => 1, 'lewat' => $skipped]);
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
            // Kunci baris agar klik ganda tidak mengimpor dua kali.
            if (FinancialUpload::lockForUpdate()->findOrFail($upload->id)->imported_to_transactions) {
                DB::rollBack();
                return back()->with('error', 'Data dari file ini sudah pernah diimpor ke transaksi kas utama.');
            }
            $skipped = $this->insertRowsToTransactions($rows);
            $this->markImported($upload);
            DB::commit();

            return redirect()->route('uploads.index', ['view' => $upload->id, 'ok' => 1, 'lewat' => $skipped]);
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

    /**
     * Masukkan baris file ke buku kas. Baris yang sudah tercatat (tanggal, jenis, nominal, serta
     * keterangan atau nomor bukti sama) dilewati agar file yang sama aman diunggah ulang.
     *
     * @return int jumlah baris yang dilewati
     */
    private function insertRowsToTransactions(array $rows): int
    {
        $total = count($rows);
        $rows = $this->withoutRecorded($rows);
        $this->guardOpeningBalance($rows);

        $existingCategories = Category::all();
        $categoryCache = [];

        foreach ($existingCategories as $cat) {
            $key = strtolower($cat->type . '|' . $cat->name);
            $categoryCache[$key] = $cat->id;
        }

        $now = now();
        $userId = auth()->id();
        $insertBatch = [];

        foreach ($rows as $row) {
            $cacheKey = strtolower($row['type'] . '|' . $row['category']);

            if (!isset($categoryCache[$cacheKey])) {
                $newCat = Category::create([
                    'name' => $row['category'],
                    'type' => $row['type'],
                ]);
                $categoryCache[$cacheKey] = $newCat->id;
            }

            $insertBatch[] = [
                'user_id' => $userId,
                'category_id' => $categoryCache[$cacheKey],
                'type' => $row['type'],
                'amount' => $row['amount'],
                'transaction_date' => $row['transaction_date'],
                'description' => $row['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($insertBatch, 100) as $chunk) {
            Transaction::insert($chunk);
        }

        return $total - count($rows);
    }

    private function withoutRecorded(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $dates = array_column($rows, 'transaction_date');
        $recorded = Transaction::whereBetween('transaction_date', [min($dates), max($dates)])
            ->get(['transaction_date', 'type', 'amount', 'description'])->all();

        // Saldo awal tidak diperlukan bila buku kas sudah punya catatan sebelum periode file.
        $rows = array_filter($rows, fn ($row) => $row['category'] !== self::OPENING_CATEGORY
            || Transaction::where('transaction_date', '<=', $row['transaction_date'])->doesntExist());

        $key = fn ($row, $label) =>
            implode('|', [substr((string) $row['transaction_date'], 0, 10), $row['type'], number_format((float) $row['amount'], 2, '.', ''), $label]);
        $sameText = fn ($text) => $text;
        // Keterangan mungkin sudah dikoreksi di aplikasi; nomor buktinya tetap sama.
        $sameProof = fn ($text) => preg_match('/\(Bukti #([^()•]+?)(?: • [^()]*)?\)$/u', $text, $m) ? $m[1] : null;

        foreach ([$sameText, $sameProof] as $label) {
            $available = [];
            foreach ($recorded as $i => $t) {
                if (($text = $label($t->description)) !== null) {
                    $available[$key($t, $text)][] = $i;
                }
            }
            foreach ($rows as $n => $row) {
                $text = $label($row['description']);
                if ($text !== null && !empty($available[$k = $key($row, $text)])) {
                    unset($recorded[array_pop($available[$k])], $rows[$n]);
                }
            }
        }

        return array_values($rows);
    }

    /** Transaksi yang lebih lama dari saldo awal tercatat akan terhitung dua kali. */
    private function guardOpeningBalance(array $rows): void
    {
        $date = Transaction::whereHas('category', fn ($q) => $q->where('name', self::OPENING_CATEGORY))->min('transaction_date');
        if ($date && $rows && min(array_column($rows, 'transaction_date')) <= $date) {
            throw new \RuntimeException('Buku kas sudah memiliki Saldo Awal per ' . Carbon::parse($date)->translatedFormat('j F Y')
                . '. Hapus Saldo Awal itu dahulu bila ingin mengimpor transaksi yang lebih lama.');
        }
    }

    private function parseCsvFile(string $path): array
    {
        $content = file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', trim($content));

        if (count($lines) < 2) {
            return [];
        }

        $firstLine = $lines[0];
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $matrix = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $matrix[] = str_getcsv($line, $delimiter);
        }

        $rawAssoc = $this->extractTableFromMatrix($matrix, 'CSV');
        return $this->normalizeRawRows($rawAssoc);
    }

    private function parseXlsxMultiSheet(string $path): array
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

        $sheetFiles = [];
        $relsMap = [];
        if (($relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels')) !== false) {
            $rXml = @simplexml_load_string($relsXml);
            if ($rXml) {
                foreach ($rXml->Relationship as $rel) {
                    $id = (string) $rel['Id'];
                    $target = (string) $rel['Target'];
                    if (str_contains($target, 'worksheets/')) {
                        $relsMap[$id] = 'xl/' . ltrim($target, '/');
                    }
                }
            }
        }

        if (($wbXml = $zip->getFromName('xl/workbook.xml')) !== false) {
            $wXml = @simplexml_load_string($wbXml);
            if ($wXml && isset($wXml->sheets->sheet)) {
                foreach ($wXml->sheets->sheet as $sh) {
                    $name = (string) $sh['name'];
                    $attrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rid = isset($attrs['id']) ? (string) $attrs['id'] : '';
                    if ($rid && isset($relsMap[$rid])) {
                        $sheetFiles[] = ['name' => $name, 'path' => $relsMap[$rid]];
                    }
                }
            }
        }

        if (empty($sheetFiles)) {
            for ($s = 1; $s <= 20; $s++) {
                $p = "xl/worksheets/sheet{$s}.xml";
                if ($zip->locateName($p) !== false) {
                    $sheetFiles[] = ['name' => "Sheet{$s}", 'path' => $p];
                }
            }
        }

        $allRawAssoc = [];
        foreach ($sheetFiles as $sf) {
            $sheetXml = $zip->getFromName($sf['path']);
            if ($sheetXml === false) {
                continue;
            }
            $xml = @simplexml_load_string($sheetXml);
            if (!$xml || !isset($xml->sheetData->row)) {
                continue;
            }

            $matrix = [];
            foreach ($xml->sheetData->row as $row) {
                $rowCells = [];
                foreach ($row->c as $c) {
                    $ref = (string) $c['r'];
                    $colLetters = preg_replace('/[0-9]/', '', $ref);
                    $colIndex = $this->columnIndexFromString($colLetters);

                    $type = (string) $c['t'];
                    $val = isset($c->v) ? (string) $c->v : '';
                    if ($type === 's') {
                        $val = $sharedStrings[(int) $val] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $val = isset($c->is->t) ? (string) $c->is->t : '';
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

            $sheetAssoc = $this->extractTableFromMatrix($matrix, $sf['name']);
            foreach ($sheetAssoc as $item) {
                $allRawAssoc[] = $item;
            }
        }

        $zip->close();

        return $this->normalizeRawRows($allRawAssoc);
    }

    private function extractTableFromMatrix(array $matrix, string $sheetName = ''): array
    {
        if (count($matrix) < 2) {
            return [];
        }

        $headerRowIdx = 0;
        $headerKeywords = ['tanggal', 'tgl', 'date', 'keterangan', 'uraian', 'masuk', 'keluar', 'pemasukan', 'pengeluaran', 'nominal', 'jumlah', 'amount'];

        for ($i = 0; $i < min(15, count($matrix)); $i++) {
            $matches = 0;
            foreach ($matrix[$i] as $cell) {
                $cleanCell = strtolower(trim((string) $cell));
                if (in_array($cleanCell, $headerKeywords)) {
                    $matches++;
                }
            }
            if ($matches >= 2) {
                $headerRowIdx = $i;
                break;
            }
        }

        $headers = array_map(fn($h) => strtolower(trim((string) $h)), $matrix[$headerRowIdx]);
        $rawAssoc = [];

        for ($r = $headerRowIdx + 1; $r < count($matrix); $r++) {
            $item = ['_sheet' => $sheetName];
            $hasContent = false;
            foreach ($headers as $idx => $hName) {
                if ($hName !== '') {
                    $val = isset($matrix[$r][$idx]) ? trim((string) $matrix[$r][$idx]) : '';
                    $item[$hName] = $val;
                    if ($val !== '') {
                        $hasContent = true;
                    }
                }
            }
            if ($hasContent) {
                $rawAssoc[] = $item;
            }
        }

        return $rawAssoc;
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
        [$rows, $_] = $this->normalizeRawRowsWithState($rawRows, null, true);
        return $rows;
    }

    private function normalizeRawRowsWithState(array $rawRows, ?string $initialCarryDate = null, bool $isStart = false): array
    {
        $normalized = [];
        $opening = 0.0;
        $lastValidDate = $initialCarryDate ?: now()->toDateString();

        foreach ($rawRows as $raw) {
            if (!is_array($raw)) {
                continue;
            }

            $lower = [];
            foreach ($raw as $k => $v) {
                $cleanKey = strtolower(trim(preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $k), '_'));
                $lower[$cleanKey] = is_scalar($v) ? trim((string) $v) : '';
            }

            $sheetTag = $lower['sheet'] ?? ($lower['_sheet'] ?? '');

            // Nama lembar tidak ikut diperiksa; lembar bernama "Buku Kas" bukan baris judul.
            $joinedRow = strtolower(implode(' ', array_diff_key($lower, ['sheet' => 1, '_sheet' => 1])));

            // Sisa periode sebelumnya, mis. baris "BUKU KAS" dengan angka di kolom SALDO AKHIR.
            // Cukup dari lembar pertama; saldo awal lembar berikutnya hanya lanjutan lembar sebelumnya.
            if (
                $isStart && $normalized === []
                && preg_match('/buku kas|saldo awal|(sisa|saldo) (kas )?(tahun|bulan) lalu/', $joinedRow)
                && $this->pickValue($lower, ['masuk', 'pemasukan', 'debit', 'kas_masuk', 'nominal', 'jumlah', 'amount', 'nilai']) === ''
            ) {
                $opening = $this->parseAmount($this->pickValue($lower, ['saldo_awal', 'saldo_akhir', 'saldo']));
                continue;
            }

            if (
                str_contains($joinedRow, 'sub total') ||
                str_contains($joinedRow, 'subtotal') ||
                str_contains($joinedRow, 'grand total') ||
                str_contains($joinedRow, 'buku kas') ||
                str_contains($joinedRow, 'buku bank') ||
                str_contains($joinedRow, 'mengetahui,') ||
                str_contains($joinedRow, 'dibuat oleh')
            ) {
                continue;
            }

            $dateRaw = $this->pickValue($lower, ['tanggal', 'date', 'transaction_date', 'tgl', 'tanggal_transaksi']);
            if ($dateRaw !== '' && $dateRaw !== '`' && $dateRaw !== '-') {
                $parsed = $this->tryParseDate($dateRaw);
                if ($parsed !== null) {
                    $lastValidDate = $parsed;
                }
            }

            $typeRaw = strtolower($this->pickValue($lower, ['tipe', 'type', 'jenis', 'jenis_transaksi', 'arus']));
            $posRaw = $this->pickValue($lower, ['kategori', 'category', 'kode_nama_rekening_pos', 'pos', 'pos_kas', 'akun']);
            $bidangRaw = $this->pickValue($lower, ['bidang', 'seksi', 'unit']);
            $buktiRaw = $this->pickValue($lower, ['no_bukti', 'nobukti', 'bukti', 'kwitansi']);
            $descRaw = $this->pickValue($lower, ['keterangan', 'description', 'uraian', 'catatan', 'deskripsi']);

            $inRaw = $this->pickValue($lower, ['masuk', 'pemasukan', 'debit', 'kas_masuk']);
            $outRaw = $this->pickValue($lower, ['keluar', 'pengeluaran', 'kredit', 'kas_keluar']);
            $amountRaw = $this->pickValue($lower, ['nominal', 'jumlah', 'amount', 'nilai']);

            $amount = 0.0;
            $type = 'pemasukan';

            if ($inRaw !== '' || $outRaw !== '') {
                $inVal = $this->parseAmount($inRaw);
                $outVal = $this->parseAmount($outRaw);
                if ($inVal > 0) {
                    $type = 'pemasukan';
                    $amount = $inVal;
                } elseif ($outVal > 0) {
                    $type = 'pengeluaran';
                    $amount = $outVal;
                }
            }

            if ($amount <= 0 && $amountRaw !== '') {
                $amount = $this->parseAmount($amountRaw);
                if (in_array($typeRaw, ['pengeluaran', 'keluar', 'out', 'expense', 'kredit', 'belanja'])) {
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

            $categoryName = $this->inferCategory($posRaw, $descRaw, $bidangRaw, $type);

            $description = $descRaw !== '' ? $descRaw : ('Transaksi ' . $categoryName);
            $metaParts = [];
            if ($buktiRaw !== '') {
                $metaParts[] = 'Bukti #' . $buktiRaw;
            }
            if ($bidangRaw !== '') {
                $metaParts[] = 'Bidang: ' . $bidangRaw;
            }
            if (!empty($metaParts)) {
                $description .= ' (' . implode(' • ', $metaParts) . ')';
            }

            if ($opening > 0) {
                // Dicatat pada hari terakhir sebelum bulan transaksi pertama.
                $openingDate = Carbon::parse($lastValidDate)->startOfMonth()->subDay();
                $normalized[] = [
                    'sheet' => $sheetTag,
                    'transaction_date' => $openingDate->toDateString(),
                    'type' => 'pemasukan',
                    'category' => self::OPENING_CATEGORY,
                    'description' => 'Sisa kas per ' . $openingDate->translatedFormat('j F Y'),
                    'amount' => $opening,
                ];
                $opening = 0.0;
            }

            $normalized[] = [
                'sheet' => $sheetTag,
                'transaction_date' => $lastValidDate,
                'type' => $type,
                'category' => $categoryName,
                'description' => mb_substr($description, 0, 250),
                'amount' => $amount,
            ];
        }

        return [$normalized, $lastValidDate];
    }

    private function inferCategory(string $pos, string $desc, string $bidang, string $type): string
    {
        if ($pos !== '') {
            return $pos;
        }

        $d = strtolower($desc);
        $b = strtolower($bidang);

        if ($type === 'pemasukan') {
            if (str_contains($d, 'misa') || str_contains($d, 'ibada') || str_contains($d, 'kolekte') || str_contains($d, 'koin')) {
                return 'Kolekte I (Mingguan)';
            }
            if (str_contains($d, 'parkir')) {
                return 'Penerimaan Parkir Gereja';
            }
            if (str_contains($d, 'syukur') || str_contains($d, 'baptis') || str_contains($d, 'manten') || str_contains($d, 'intensi')) {
                return 'Intensi Misa & Syukur';
            }
            return 'Donasi / Iuran Umat';
        }

        if (str_contains($d, 'listrik') || str_contains($d, 'air') || str_contains($d, 'internet') || str_contains($d, 'wifi')) {
            return 'Listrik, Air & Internet';
        }
        if (str_contains($d, 'lilin') || str_contains($d, 'hosti') || str_contains($d, 'misa') || str_contains($d, 'natal') || str_contains($d, 'paskah') || $b === 'liturgi') {
            return 'Operasional Liturgi & Sakramen';
        }
        if (
            str_contains($d, 'lampu') || str_contains($d, 'sound') || str_contains($d, 'mic') ||
            str_contains($d, 'kebersihan') || str_contains($d, 'rumput') || str_contains($d, 'kebun') ||
            str_contains($d, 'kran') || str_contains($d, 'bensin') || str_contains($d, 'busi') ||
            in_array($b, ['sarpras', 'sapras', 'sarpas'])
        ) {
            return 'Pemeliharaan & Kebersihan';
        }
        if (str_contains($d, 'dss') || str_contains($d, 'bantuan') || str_contains($d, 'sumbangan') || str_contains($d, 'iuran')) {
            return 'Sosial Karitatif & Setoran Stasi';
        }
        if ($bidang !== '') {
            return 'Operasional ' . ucfirst($bidang);
        }

        return 'Pengeluaran Operasional Stasi';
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
        $clean = preg_replace('/[^0-9,.-]/', '', $val);
        if ($clean === '' || $clean === '-') {
            return 0;
        }

        $lastComma = strrpos($clean, ',');
        $lastDot = strrpos($clean, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($lastDot !== false) {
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

    private function tryParseDate(string $val): ?string
    {
        $val = trim($val);
        if ($val === '' || $val === '`') {
            return null;
        }

        if (is_numeric($val) && (float) $val > 25000 && (float) $val < 80000) {
            $unix = ((int) round((float) $val) - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }

        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{2,4})$#', $val, $m)) {
            $yr = (int) $m[3];
            if ($yr < 100) {
                $yr += 2000;
            }
            if (checkdate((int) $m[2], (int) $m[1], $yr)) {
                return sprintf('%04d-%02d-%02d', $yr, (int) $m[2], (int) $m[1]);
            }
        }

        // Angka pendek (mis. "5" atau "2025") bukan tanggal lengkap.
        if (ctype_digit($val) && strlen($val) < 8) {
            return null;
        }

        // Nama bulan Indonesia, mis. "5 Agustus 2025" atau "17 Des 2025".
        $val = preg_replace_callback('/[a-z]+/i', fn ($m) => [
            'januari' => 'January', 'februari' => 'February', 'pebruari' => 'February', 'maret' => 'March',
            'mei' => 'May', 'juni' => 'June', 'juli' => 'July', 'agustus' => 'August', 'agu' => 'August',
            'ags' => 'August', 'agt' => 'August', 'september' => 'September', 'oktober' => 'October',
            'okt' => 'October', 'nopember' => 'November', 'nop' => 'November', 'desember' => 'December',
            'des' => 'December', 'senin' => '', 'selasa' => '', 'rabu' => '', 'kamis' => '', 'jumat' => '',
            'sabtu' => '', 'minggu' => '',
        ][strtolower($m[0])] ?? $m[0], $val);
        $val = trim($val, " ,");

        try {
            return Carbon::parse($val)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
