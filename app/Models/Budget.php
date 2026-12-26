<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    protected $fillable = ['category_id', 'year', 'allocated_amount', 'notes'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Sisa anggaran pada suatu tahun, termasuk sisa yang dibawa dari tahun-tahun sebelumnya.
     *
     * Hanya anggaran pengeluaran; anggaran pemasukan adalah target, bukan uang yang boleh dipakai.
     * Realisasi hanya dihitung untuk kategori yang memang dianggarkan pada tahun yang sama.
     * Kelebihan belanja tahun lalu mengurangi sisa yang dibawa.
     */
    public static function ringkasan(int $year): array
    {
        $budgets = static::where('year', '<=', $year)
            ->whereHas('category', fn ($q) => $q->where('type', 'pengeluaran'))
            ->selectRaw('category_id, year, SUM(allocated_amount) AS nominal')
            ->groupBy('category_id', 'year')->get();

        $used = Transaction::where('type', 'pengeluaran')
            ->where('transaction_date', '<', ($year + 1) . '-01-01')
            ->whereIn('category_id', $budgets->pluck('category_id')->unique())
            ->selectRaw('category_id, EXTRACT(YEAR FROM transaction_date) AS tahun, SUM(amount) AS nominal')
            ->groupByRaw('category_id, EXTRACT(YEAR FROM transaction_date)')->get()
            ->mapWithKeys(fn ($row) => [$row->category_id . '|' . (int) $row->tahun => (float) $row->nominal]);

        $result = ['ada' => $budgets->isNotEmpty(), 'pagu' => 0.0, 'realisasi' => 0.0, 'sisa_lalu' => 0.0, 'sisa_lalu_kategori' => []];
        foreach ($budgets as $budget) {
            $pagu = (float) $budget->nominal;
            $realisasi = $used[$budget->category_id . '|' . $budget->year] ?? 0.0;
            if ((int) $budget->year === $year) {
                $result['pagu'] += $pagu;
                $result['realisasi'] += $realisasi;
            } else {
                $result['sisa_lalu'] += $pagu - $realisasi;
                $result['sisa_lalu_kategori'][$budget->category_id] =
                    ($result['sisa_lalu_kategori'][$budget->category_id] ?? 0) + $pagu - $realisasi;
            }
        }
        $result['sisa'] = $result['sisa_lalu'] + $result['pagu'] - $result['realisasi'];

        return $result;
    }
}
