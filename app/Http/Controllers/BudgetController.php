<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $budgets = Budget::with('category')->where('year', $year)->latest()->paginate(10);
        $categories = Category::where('type', 'pengeluaran')->orderBy('name')->get();

        // Hitung realisasi pengeluaran tahun terpilih per kategori
        $realisasiByCat = Transaction::where('type', 'pengeluaran')
            ->whereYear('transaction_date', $year)
            ->selectRaw('category_id, SUM(amount) as total_used')
            ->groupBy('category_id')
            ->pluck('total_used', 'category_id');

        $totalPagu = Budget::where('year', $year)->sum('allocated_amount');
        $totalRealisasi = Transaction::where('type', 'pengeluaran')->whereYear('transaction_date', $year)->sum('amount');

        return view('budgets.index', compact('budgets', 'categories', 'year', 'realisasiByCat', 'totalPagu', 'totalRealisasi'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'year' => 'required|digits:4|integer',
            'allocated_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string'
        ]);

        Budget::create($request->only('category_id', 'year', 'allocated_amount', 'notes'));
        return back()->with('success', 'Rencana Anggaran Biaya (RAB) berhasil disimpan.');
    }

    public function update(Request $request, Budget $anggaran)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'year' => 'required|digits:4|integer',
            'allocated_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string'
        ]);

        $anggaran->update($request->only('category_id', 'year', 'allocated_amount', 'notes'));
        return back()->with('success', 'Alokasi RAB berhasil diperbarui.');
    }

    public function destroy(Budget $anggaran)
    {
        $anggaran->delete();
        return back()->with('success', 'Anggaran berhasil dihapus.');
    }
}
