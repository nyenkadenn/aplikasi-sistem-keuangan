<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MenyaringDaftar;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    use MenyaringDaftar;

    public function index(Request $request)
    {
        $query = Category::withCount('transactions')->withSum('transactions', 'amount')->withMax('transactions', 'transaction_date');
        if ($pola = $this->polaCari($request)) {
            $query->whereRaw("LOWER(CONCAT(name, ' ', description)) LIKE ?", [$pola]);
        }
        if ($request->filled('type') && in_array($request->type, ['pemasukan', 'pengeluaran'])) {
            $query->where('type', $request->type);
        }
        $perPage = $this->barisPerHalaman($request);
        $categories = $query->latest()->latest('id')->paginate($perPage);

        // Kategori tidak punya bidang sendiri; yang ditampilkan adalah bidang pada transaksinya.
        $bidang = Transaction::whereIn('category_id', $categories->modelKeys())->where('description', 'like', '%Bidang: %')
            ->distinct()->get(['category_id', 'description'])->groupBy('category_id')
            ->map(fn ($rows) => $rows->pluck('bidang')->filter()->unique(fn ($b) => mb_strtolower($b))->sort()->implode(', '));

        return view('categories.index', compact('categories', 'perPage', 'bidang'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:pemasukan,pengeluaran',
            'description' => 'nullable|string|max:255'
        ]);

        Category::create($request->only('name', 'type', 'description'));
        return back()->with('success', 'Kategori baru berhasil disimpan.');
    }

    public function update(Request $request, Category $kategori)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:pemasukan,pengeluaran',
            'description' => 'nullable|string|max:255'
        ]);

        // Mengubah jenis akan membuat transaksi/anggaran lama tidak cocok dengan kategorinya.
        if ($request->type !== $kategori->type && ($kategori->transactions()->exists() || $kategori->budgets()->exists())) {
            throw ValidationException::withMessages([
                'type' => 'Jenis kategori tidak dapat diubah karena sudah dipakai transaksi atau anggaran.',
            ]);
        }

        $kategori->update($request->only('name', 'type', 'description'));
        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $kategori)
    {
        if ($kategori->transactions()->exists() || $kategori->budgets()->exists()) {
            return back()->with('error', 'Kategori “' . $kategori->name . '” tidak dapat dihapus karena masih dipakai transaksi atau anggaran. Pindahkan atau hapus dahulu isinya.');
        }
        $kategori->delete();
        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
