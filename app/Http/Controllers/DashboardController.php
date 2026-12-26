<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = now()->startOfDay();
        $canWrite = in_array($request->user()->role, ['admin', 'bendahara'], true);
        $categories = $canWrite ? Category::orderBy('name')->get() : collect();

        // Ringkasan dan komposisi mengikuti tahun buku berjalan; tahun sebelumnya masuk sebagai sisa.
        $rows = Transaction::query()
            ->leftJoin('categories', 'transactions.category_id', '=', 'categories.id')
            ->whereBetween('transaction_date', [
                $today->copy()->startOfYear()->toDateString(), $today->copy()->endOfYear()->toDateString()
            ])
            ->selectRaw('transactions.type, categories.name, SUM(transactions.amount) AS nominal, COUNT(*) AS entries')
            ->groupBy('transactions.type', 'categories.name')->orderByDesc('nominal')->get();
        $totals = $composition = [];
        foreach (['pemasukan', 'pengeluaran'] as $type) {
            $group = $rows->where('type', $type);
            $totals[$type] = ['amount' => $group->sum('nominal'), 'count' => $group->sum('entries')];
            $composition[$type] = $group->where('nominal', '>', 0)->map(fn ($row) => [
                'name' => $row->name ?? 'Tanpa kategori', 'amount' => (float) $row->nominal
            ])->values();
        }
        $saldoLalu = Transaction::saldoSebelum($today->copy()->startOfYear()->toDateString());
        $saldoKas = $saldoLalu + $totals['pemasukan']['amount'] - $totals['pengeluaran']['amount'];
        $anggaran = Budget::ringkasan($today->year);
        $recent = Transaction::with('category', 'user')->latest('transaction_date')->latest('id')->limit(5)->get();
        $dateRange = Transaction::selectRaw('MIN(transaction_date) AS first_date, MAX(transaction_date) AS last_date')->first();

        // Satu agregasi harian untuk ketiga rentang grafik, termasuk pergantian tahun.
        $week = $today->copy()->subDays(6);
        $first = $today->copy()->startOfYear()->subYears(4);
        $charts = [];
        foreach ([
            'mingguan' => [$week, 7, 'day', 'd M', $week->translatedFormat('d M Y').' – '.$today->translatedFormat('d M Y')],
            'bulanan' => [$today->copy()->startOfYear(), 12, 'month', 'M', (string) $today->year],
            'tahunan' => [$first, 5, 'year', 'Y', $first->year.' – '.$today->year],
        ] as $key => [$start, $count, $unit, $format, $range]) {
            $labels = [];
            for ($i = 0; $i < $count; $i++) {
                $labels[] = $start->copy()->addUnit($unit, $i)->translatedFormat($format);
            }
            $charts[$key] = [
                'labels' => $labels, 'range' => $range, 'sampai' => $count,
                'pemasukan' => array_fill(0, $count, 0), 'pengeluaran' => array_fill(0, $count, 0),
            ];
        }
        // Garis berhenti di bulan ini, supaya bulan yang belum terjadi tidak tampak nol.
        $charts['bulanan']['sampai'] = $today->month;
        $series = Transaction::whereBetween('transaction_date', [
            $first->toDateString(), $today->copy()->endOfYear()->toDateString()
        ])->selectRaw('type, transaction_date, SUM(amount) AS nominal')->groupBy('type', 'transaction_date')->get();
        foreach ($series as $item) {
            $d = \Carbon\Carbon::parse($item->transaction_date);
            if (!isset($totals[$item->type])) {
                continue;
            }
            $charts['tahunan'][$item->type][$d->year - $first->year] += $item->nominal;
            if ($d->year === $today->year) {
                $charts['bulanan'][$item->type][$d->month - 1] += $item->nominal;
                $charts['bulanan']['sampai'] = max($charts['bulanan']['sampai'], $d->month);
            }
            if ($d->betweenIncluded($week, $today)) {
                $charts['mingguan'][$item->type][(int) $week->diffInDays($d)] += $item->nominal;
            }
        }
        $period = $request->query('period');
        if (!is_string($period) || !isset($charts[$period])) {
            $period = 'bulanan';
        }

        return view('dashboard.index', compact(
            'categories', 'canWrite', 'totals', 'saldoKas', 'saldoLalu', 'anggaran', 'composition', 'recent', 'dateRange', 'period', 'charts'
        ));
    }
}
