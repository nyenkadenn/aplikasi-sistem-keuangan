<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BudgetController extends Controller
{
    public function index(Request $request)
    {
        $year = filter_var($request->input('year'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => 9999]]) ?: now()->year;
        $budgets = Budget::with('category')->where('year', $year)->latest()->paginate(10);
        $categories = Category::where('type', 'pengeluaran')->orderBy('name')->get();

        // Hitung realisasi pengeluaran tahun terpilih per kategori
        $realisasiByCat = Transaction::where('type', 'pengeluaran')
            ->whereYear('transaction_date', $year)
            ->selectRaw('category_id, SUM(amount) as total_used')
            ->groupBy('category_id')
            ->pluck('total_used', 'category_id');

        $anggaran = Budget::ringkasan($year);
        $totalRealisasi = Transaction::where('type', 'pengeluaran')->whereYear('transaction_date', $year)->sum('amount');

        return view('budgets.index', compact('budgets', 'categories', 'year', 'realisasiByCat', 'anggaran', 'totalRealisasi'));
    }

    private function validateBudget(Request $request, ?Budget $budget = null): void
    {
        $request->validate([
            'category_id' => [
                'required', 'integer',
                Rule::exists('categories', 'id')->where('type', 'pengeluaran'),
                Rule::unique('budgets', 'category_id')
                    ->where('year', (int) $request->input('year'))->ignore($budget?->id),
            ],
            'year' => 'required|digits:4|integer|min:1000',
            'allocated_amount' => 'required|numeric|min:0|max:9999999999999',
            'notes' => 'nullable|string'
        ], [
            'category_id.exists' => 'Pilih kategori pengeluaran yang tersedia.',
            'category_id.unique' => 'Kategori ini sudah memiliki anggaran pada tahun tersebut. Ubah anggaran yang ada.',
        ]);
    }

    public function store(Request $request)
    {
        $this->validateBudget($request);

        Budget::create($request->only('category_id', 'year', 'allocated_amount', 'notes'));
        return back()->with('success', 'Rencana Anggaran Biaya (RAB) berhasil disimpan.');
    }

    public function update(Request $request, Budget $anggaran)
    {
        $this->validateBudget($request, $anggaran);

        $anggaran->update($request->only('category_id', 'year', 'allocated_amount', 'notes'));
        return back()->with('success', 'Alokasi RAB berhasil diperbarui.');
    }

    public function destroy(Budget $anggaran)
    {
        $anggaran->delete();
        return back()->with('success', 'Anggaran berhasil dihapus.');
    }
}
