<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function resolveDates(Request $request): array
    {
        $preset = $request->input('preset');
        if ($preset === 'hari_ini') {
            return [now()->toDateString(), now()->toDateString()];
        } elseif ($preset === 'minggu_ini') {
            return [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()];
        } elseif ($preset === 'bulan_ini') {
            return [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()];
        } elseif ($preset === 'tahun_ini') {
            return [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()];
        }

        // Tanggal kosong atau tidak valid memakai awal/akhir tahun berjalan.
        $startDate = $this->validDate($request->input('start_date')) ?? now()->startOfYear()->toDateString();
        $endDate = $this->validDate($request->input('end_date')) ?? now()->endOfYear()->toDateString();
        return $startDate <= $endDate ? [$startDate, $endDate] : [$endDate, $startDate];
    }

    private function validDate($value): ?string
    {
        return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)
            && (int) $m[1] > 0 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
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

        return view('reports.index', compact(
            'transactions',
            'totalPemasukan',
            'totalPengeluaran',
            'saldo',
            'saldoAwal',
            'filtered',
            'startDate',
            'endDate',
            'typeFilter'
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
        // Saldo awal hanya bermakna bila pemasukan dan pengeluaran ditampilkan bersama.
        $filtered = in_array($typeFilter, ['pemasukan', 'pengeluaran'], true);
        $saldoAwal = $filtered ? 0.0 : Transaction::saldoSebelum($startDate);
        $saldo = $saldoAwal + $totalPemasukan - $totalPengeluaran;

        $ketuaUser = User::where('role', 'ketua_stasi')->first();
        $bendaharaUser = User::where('role', 'bendahara')->first();

        return view('reports.print', compact(
            'transactions',
            'totalPemasukan',
            'totalPengeluaran',
            'saldo',
            'saldoAwal',
            'filtered',
            'startDate',
            'endDate',
            'ketuaUser',
            'bendaharaUser'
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
