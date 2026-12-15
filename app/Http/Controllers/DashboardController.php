<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->input('period', 'bulanan'); // mingguan | bulanan | tahunan

        $totalPemasukan = Transaction::where('type', 'pemasukan')->sum('amount');
        $totalPengeluaran = Transaction::where('type', 'pengeluaran')->sum('amount');
        $saldoKas = $totalPemasukan - $totalPengeluaran;

        $labels = [];
        $incomeSeries = [];
        $expenseSeries = [];

        if ($period === 'mingguan') {
            for ($i = 6; $i >= 0; $i--) {
                $d = Carbon::today()->subDays($i);
                $labels[] = $d->translatedFormat('d M');
                $incomeSeries[] = (float) Transaction::where('type', 'pemasukan')->whereDate('transaction_date', $d)->sum('amount');
                $expenseSeries[] = (float) Transaction::where('type', 'pengeluaran')->whereDate('transaction_date', $d)->sum('amount');
            }
        } elseif ($period === 'tahunan') {
            $currentYear = now()->year;
            for ($y = $currentYear - 4; $y <= $currentYear; $y++) {
                $labels[] = (string) $y;
                $incomeSeries[] = (float) Transaction::where('type', 'pemasukan')->whereYear('transaction_date', $y)->sum('amount');
                $expenseSeries[] = (float) Transaction::where('type', 'pengeluaran')->whereYear('transaction_date', $y)->sum('amount');
            }
        } else {
            $year = now()->year;
            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            for ($m = 1; $m <= 12; $m++) {
                $labels[] = $months[$m - 1];
                $incomeSeries[] = (float) Transaction::where('type', 'pemasukan')->whereYear('transaction_date', $year)->whereMonth('transaction_date', $m)->sum('amount');
                $expenseSeries[] = (float) Transaction::where('type', 'pengeluaran')->whereYear('transaction_date', $year)->whereMonth('transaction_date', $m)->sum('amount');
            }
        }

        return view('dashboard.index', compact(
            'totalPemasukan',
            'totalPengeluaran',
            'saldoKas',
            'period',
            'labels',
            'incomeSeries',
            'expenseSeries'
        ));
    }
}
