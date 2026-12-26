<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Category::withCount('transactions');
        if ($request->filled('type') && in_array($request->type, ['pemasukan', 'pengeluaran'])) {
            $query->where('type', $request->type);
        }
        $categories = $query->latest()->paginate(10);
        return view('categories.index', compact('categories'));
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
