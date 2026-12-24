<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(Request $request, $type)
    {
        abort_unless(in_array($type, ['pemasukan', 'pengeluaran']), 404);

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

        if ($request->filled('q')) {
            // LIKE di PostgreSQL membedakan huruf besar dan kecil.
            $query->whereRaw('LOWER(description) LIKE ?', ['%' . mb_strtolower($request->q) . '%']);
        }

        $totalNominal = (clone $query)->sum('amount');
        $transactions = $query->latest('transaction_date')->latest('id')->paginate(10);
        $categories = Category::where('type', $type)->orderBy('name')->get();

        return view('transactions.index', compact('transactions', 'categories', 'type', 'totalNominal'));
    }

    private function categoryRule(string $type): array
    {
        return ['required', 'integer', Rule::exists('categories', 'id')->where('type', $type)];
    }

    public function store(Request $request, $type)
    {
        abort_unless(in_array($type, ['pemasukan', 'pengeluaran']), 404);

        $request->validate([
            'category_id' => $this->categoryRule($type),
            'amount' => 'required|numeric|min:100|max:9999999999999',
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:255',
            'proof_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048'
        ], ['category_id.exists' => 'Kategori tidak sesuai dengan jenis transaksi.']);

        $filePath = null;
        if ($request->hasFile('proof_file')) {
            try {
                $filePath = $request->file('proof_file')->store('proofs', 'public');
            } catch (\Throwable $e) {
                $filePath = $request->file('proof_file')->getClientOriginalName();
            }
        }

        Transaction::create([
            'user_id' => auth()->id(),
            'category_id' => $request->category_id,
            'type' => $type,
            'amount' => $request->amount,
            'transaction_date' => $request->transaction_date,
            'description' => $request->description,
            'proof_file' => $filePath
        ]);

        return back()->with('success', 'Data ' . ucfirst($type) . ' berhasil dicatat.');
    }

    public function update(Request $request, Transaction $transaction)
    {
        $request->validate([
            'category_id' => $this->categoryRule($transaction->type),
            'amount' => 'required|numeric|min:100|max:9999999999999',
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:255',
        ], ['category_id.exists' => 'Kategori tidak sesuai dengan jenis transaksi.']);

        $transaction->update([
            'category_id' => $request->category_id,
            'amount' => $request->amount,
            'transaction_date' => $request->transaction_date,
            'description' => $request->description,
        ]);

        return back()->with('success', 'Data transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction)
    {
        if ($transaction->proof_file) {
            try {
                Storage::disk('public')->delete($transaction->proof_file);
            } catch (\Throwable $e) {
                // Abaikan pada lingkungan ephemeral serverless
            }
        }
        $transaction->delete();

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }
}
