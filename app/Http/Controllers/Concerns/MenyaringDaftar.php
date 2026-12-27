<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

trait MenyaringDaftar
{
    /** Tanggal YYYY-MM-DD yang benar-benar ada, atau null. */
    protected function validDate($value): ?string
    {
        return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)
            && (int) $m[1] > 0 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }

    /** Kata pencarian dalam bentuk pola LIKE, atau null bila kosong atau salah tulis. */
    protected function polaCari(Request $request): ?string
    {
        $q = $request->query('q');
        if (!is_string($q) || $q === '' || !preg_match('/^[^\0]*$/u', $q)) {
            $request->query->remove('q');
            return null;
        }

        // LIKE di PostgreSQL membedakan huruf besar dan kecil.
        return '%' . mb_strtolower($q) . '%';
    }

    protected function barisPerHalaman(Request $request): int
    {
        return in_array($request->query('per_page'), ['25', '50'], true) ? (int) $request->query('per_page') : 10;
    }

    /** Isi filter cepat (partials.quick-period): hari, bulan, dan tahun yang cocok dengan periode ini. */
    protected function pilihanCepat(?string $startDate, ?string $endDate): array
    {
        $awal = $startDate && $endDate ? Carbon::parse($startDate) : null;
        $sehari = $awal && $startDate === $endDate;
        $sebulan = $awal && $awal->day === 1 && $endDate === $awal->copy()->endOfMonth()->toDateString();

        return [
            'hari' => $sehari ? $awal->day : null,
            'bulan' => $sehari || $sebulan ? $awal->month : null,
            'tahun' => $awal?->year,
            'jumlah_hari' => $awal?->daysInMonth,
            'daftar_tahun' => Transaction::selectRaw('DISTINCT EXTRACT(YEAR FROM transaction_date) AS tahun')->pluck('tahun')
                ->push(now()->year, $awal?->year)->filter()->map(fn ($tahun) => (int) $tahun)->unique()->sortDesc(),
        ];
    }
}
