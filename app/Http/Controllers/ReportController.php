<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function resolveDates(Request $request): array
    {
        // Tanggal kosong atau tidak valid memakai awal/akhir tahun berjalan.
        $startDate = $this->validDate($request->input('start_date')) ?? now()->startOfYear()->toDateString();
        $endDate = $this->validDate($request->input('end_date')) ?? now()->endOfYear()->toDateString();
        return $startDate <= $endDate ? [$startDate, $endDate] : [$endDate, $startDate];
    }

    /** Hari, bulan, dan tahun yang tampil terpilih di filter cepat untuk periode ini. */
    private function pilihanCepat(string $startDate, string $endDate): array
    {
        $awal = Carbon::parse($startDate);
        $sehari = $startDate === $endDate;
        $sebulan = $awal->day === 1 && $endDate === $awal->copy()->endOfMonth()->toDateString();

        return [
            'hari' => $sehari ? $awal->day : null,
            'bulan' => $sehari || $sebulan ? $awal->month : null,
            'tahun' => $awal->year,
            'jumlah_hari' => $awal->daysInMonth,
        ];
    }

    public function index(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDates($request);
        $typeFilter = $request->input('type', '');

        $query = Transaction::with(['category', 'user'])
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc');

        if (in_array($typeFilter, ['pemasukan', 'pengeluaran'])) {
            $query->where('type', $typeFilter);
        }

        $transactions = $query->get();

        $totalPemasukan = $transactions->where('type', 'pemasukan')->sum('amount');
        $totalPengeluaran = $transactions->where('type', 'pengeluaran')->sum('amount');
        // Saldo awal hanya bermakna bila pemasukan dan pengeluaran ditampilkan bersama.
        $filtered = in_array($typeFilter, ['pemasukan', 'pengeluaran'], true);
        $saldoAwal = $filtered ? 0.0 : Transaction::saldoSebelum($startDate);
        $saldo = $saldoAwal + $totalPemasukan - $totalPengeluaran;

        $tahun = Transaction::selectRaw('DISTINCT EXTRACT(YEAR FROM transaction_date) AS tahun')->pluck('tahun')
            ->push(now()->year, substr($startDate, 0, 4))->map(fn ($y) => (int) $y)->unique()->sortDesc();
        $pilihan = $this->pilihanCepat($startDate, $endDate);

        return view('reports.index', compact(
            'transactions',
            'totalPemasukan',
            'totalPengeluaran',
            'saldo',
            'saldoAwal',
            'filtered',
            'startDate',
            'endDate',
            'typeFilter',
            'tahun',
            'pilihan'
        ));
    }

    public function print(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDates($request);
        $typeFilter = $request->input('type', '');

        $query = Transaction::with(['category', 'user'])
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc');

        if (in_array($typeFilter, ['pemasukan', 'pengeluaran'])) {
            $query->where('type', $typeFilter);
        }

        $transactions = $query->get();

        $totalPemasukan = $transactions->where('type', 'pemasukan')->sum('amount');
        $totalPengeluaran = $transactions->where('type', 'pengeluaran')->sum('amount');
        $filtered = in_array($typeFilter, ['pemasukan', 'pengeluaran'], true);

        return view('reports.print', compact(
            'transactions',
            'totalPemasukan',
            'totalPengeluaran',
            'filtered',
            'startDate',
            'endDate'
        ));
    }

    public function exportCsv(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDates($request);

        $transactions = Transaction::with(['category', 'user'])
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->when(in_array($request->input('type'), ['pemasukan', 'pengeluaran'], true),
                fn ($query) => $query->where('type', $request->input('type')))
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $filename = 'laporan_kas_st_martinus_' . $startDate . '_sd_' . $endDate . '.csv';
        $lines = ['tanggal,tipe,kategori,keterangan,nominal,petugas'];

        foreach ($transactions as $t) {
            $cat = str_replace('"', '""', $t->category->name ?? '-');
            $desc = str_replace('"', '""', $t->description);
            $user = str_replace('"', '""', $t->user->name ?? '-');
            $lines[] = sprintf(
                '%s,%s,"%s","%s",%s,"%s"',
                $t->transaction_date,
                $t->type,
                $cat,
                $desc,
                $t->amount,
                $user
            );
        }

        $csv = "\xEF\xBB\xBF" . implode("\n", $lines);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
