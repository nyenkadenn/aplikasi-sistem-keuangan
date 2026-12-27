<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MembacaNominal;
use App\Http\Controllers\Concerns\MenyaringDaftar;
use App\Http\Controllers\Concerns\MenyiapkanTabel;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    use MembacaNominal, MenyaringDaftar, MenyiapkanTabel;

    public function index(Request $request, $type)
    {
        abort_unless(in_array($type, ['pemasukan', 'pengeluaran']), 404);

        // Filter yang salah tulis di alamat diabaikan, bukan menjadi halaman galat.
        $valid = [
            'start_date' => $this->validDate($request->start_date) !== null,
            'end_date' => $this->validDate($request->end_date) !== null,
            'category_id' => filter_var($request->category_id, FILTER_VALIDATE_INT) !== false,
        ];
        foreach (array_keys($valid, false) as $name) {
            $request->query->remove($name);
        }

        $query = Transaction::with('category', 'user')->where('type', $type);

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($pola = $this->polaCari($request)) {
            $query->whereRaw('LOWER(description) LIKE ?', [$pola]);
        }

        $totalNominal = (clone $query)->sum('amount');
        $sisaLalu = (clone $query)->whereHas('category', fn ($q) => $q->where('name', FinancialUploadController::OPENING_CATEGORY))->sum('amount');
        $transactions = $query->latest('transaction_date')->latest('id')->paginate(10);
        $categories = Category::where('type', $type)->orderBy('name')->get();

        $pilihan = $this->pilihanCepat($request->start_date, $request->end_date);

        return view('transactions.index', compact('transactions', 'categories', 'type', 'totalNominal', 'sisaLalu', 'pilihan'));
    }

    private function categoryRule(string $type): array
    {
        return ['required', 'integer', Rule::exists('categories', 'id')->where('type', $type)];
    }

    private const PROOF_RULE = 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048';

    /** Tanda ini memisahkan nomor bukti dan bidang di dalam keterangan. */
    private const DETAIL_RULE = ['nullable', 'string', 'max:50', 'not_regex:/[()•]/u'];
    private const MESSAGES = [
        'category_id.exists' => 'Kategori tidak sesuai dengan jenis transaksi.',
        'not_regex' => ':Attribute tidak boleh memakai tanda kurung atau •.',
    ];

    private function fullDescription(Request $request): string
    {
        $text = Transaction::gabungKeterangan($request->description, (string) $request->bukti, (string) $request->bidang);
        if (mb_strlen($text) > 255) {
            throw ValidationException::withMessages(['description' => 'Keterangan terlalu panjang. Persingkat sedikit.']);
        }

        return $text;
    }

    /** Disimpan di basis data karena berkas di server Vercel tidak permanen. */
    private function saveProof(Request $request, Transaction $transaction): void
    {
        if (!$file = $request->file('proof_file')) {
            return;
        }
        DB::table('transaction_proofs')->updateOrInsert(['transaction_id' => $transaction->id], [
            'mime' => $file->getMimeType(),
            'data_base64' => base64_encode($file->get()),
        ]);
        $transaction->update(['proof_file' => mb_substr($file->getClientOriginalName(), 0, 255)]);
    }

    public function proof(Transaction $transaction)
    {
        $this->siapkanTabel();
        $proof = DB::table('transaction_proofs')->where('transaction_id', $transaction->id)->first();
        if (!$proof) {
            return redirect()->route('transactions.index', $transaction->type)
                ->with('error', 'File bukti ini tidak tersimpan. Lampirkan ulang lewat tombol Edit pada transaksinya.');
        }

        return response(base64_decode($proof->data_base64), 200, [
            'Content-Type' => $proof->mime,
            'Content-Disposition' => 'inline; filename="bukti-' . $transaction->id . '.' . basename($proof->mime) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function store(Request $request, $type)
    {
        abort_unless(in_array($type, ['pemasukan', 'pengeluaran']), 404);

        $request->merge(['amount' => $this->angka($request->amount)]);
        $request->validate([
            'category_id' => $this->categoryRule($type),
            'amount' => 'required|numeric|min:100|max:9999999999999',
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:255',
            'bukti' => self::DETAIL_RULE,
            'bidang' => self::DETAIL_RULE,
            'proof_file' => self::PROOF_RULE,
        ], self::MESSAGES);
        $description = $this->fullDescription($request);

        $this->siapkanTabel();
        DB::transaction(fn () => $this->saveProof($request, Transaction::create([
            'user_id' => auth()->id(),
            'category_id' => $request->category_id,
            'type' => $type,
            'amount' => $request->amount,
            'transaction_date' => $request->transaction_date,
            'description' => $description,
        ])));

        return back()->with('success', 'Data ' . ucfirst($type) . ' berhasil dicatat.');
    }

    public function update(Request $request, Transaction $transaction)
    {
        $request->merge(['amount' => $this->angka($request->amount)]);
        $request->validate([
            'category_id' => $this->categoryRule($transaction->type),
            'amount' => 'required|numeric|min:100|max:9999999999999',
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:255',
            'bukti' => self::DETAIL_RULE,
            'bidang' => self::DETAIL_RULE,
            'proof_file' => self::PROOF_RULE,
        ], self::MESSAGES);
        $description = $this->fullDescription($request);

        $this->siapkanTabel();
        DB::transaction(function () use ($request, $transaction, $description) {
            $transaction->update($request->only('category_id', 'amount', 'transaction_date') + ['description' => $description]);
            $this->saveProof($request, $transaction);
        });

        return back()->with('success', 'Data transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction)
    {
        $transaction->delete();

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }
}
