<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MembacaNominal;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    use MembacaNominal;

    public function index(Request $request)
    {
        $year = filter_var($request->input('year'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => 9999]]) ?: now()->year;
        $type = $request->input('type') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
        $categories = Category::where('type', $type)->orderBy('name')->get();
        $budgets = Budget::whereIn('category_id', $categories->modelKeys())->where('year', $year)->get()->groupBy('category_id')
            // Data lama bisa berisi dua anggaran untuk satu kategori: tampilkan jumlahnya.
            ->map(fn ($rows) => $rows->first()->forceFill(['allocated_amount' => $rows->sum('allocated_amount')]));

        // Realisasi tahun terpilih per kategori
        $realisasiByCat = Transaction::where('type', $type)
            ->whereYear('transaction_date', $year)
            ->selectRaw('category_id, SUM(amount) as total_used')
            ->groupBy('category_id')
            ->pluck('total_used', 'category_id');

        $anggaran = Budget::ringkasan($year);
        $years = Budget::distinct()->pluck('year')->merge(range(now()->year - 2, now()->year + 1))
            ->push($year)->map(fn ($y) => (int) $y)->unique()->sortDesc();

        return view('budgets.index', compact('budgets', 'categories', 'year', 'years', 'type', 'realisasiByCat', 'anggaran'));
    }

    /** Menyimpan seluruh tabel sekaligus. Jumlah yang dikosongkan berarti kategori itu tidak dianggarkan. */
    public function store(Request $request)
    {
        if (is_array($request->nilai)) {
            $request->merge(['nilai' => array_map($this->angka(...), $request->nilai)]);
        }
        $request->validate([
            'year' => 'required|digits:4|integer|min:1000',
            'type' => 'required|in:pemasukan,pengeluaran',
            'nilai' => 'required|array',
            'nilai.*' => 'nullable|numeric|min:0|max:9999999999999',
            'catatan' => 'array',
            'catatan.*' => 'nullable|string|max:500',
        ], [], ['nilai.*' => 'jumlah anggaran', 'catatan.*' => 'catatan']);

        $nilai = $request->input('nilai');
        $ids = Category::where('type', $request->type)->whereKey(array_filter(array_keys($nilai), 'is_int'))->pluck('id');

        DB::transaction(function () use ($request, $nilai, $ids) {
            foreach ($ids as $id) {
                $key = ['category_id' => $id, 'year' => (int) $request->year];
                if ($nilai[$id] === null) {
                    Budget::where($key)->delete();
                } else {
                    $budget = Budget::updateOrCreate($key, ['allocated_amount' => $nilai[$id], 'notes' => $request->input("catatan.$id")]);
                    Budget::where($key)->whereKeyNot($budget->id)->delete();
                }
            }
        });

        return back()->with('success', 'Perubahan anggaran berhasil disimpan.');
    }
}
