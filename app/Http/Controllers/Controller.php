<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /** Tanggal YYYY-MM-DD yang benar-benar ada, atau null. */
    protected function validDate($value): ?string
    {
        return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)
            && (int) $m[1] > 0 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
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

    /** Basis data yang sudah berjalan tidak pernah menjalankan migrasi, jadi disiapkan saat login. */
    protected function siapkanTabel(): void
    {
        // Tanpa RLS, tabel bisa dibaca lewat API publik Supabase. Aplikasi ini tidak terpengaruh karena masuk sebagai pemilik tabel.
        $belumTerkunci = "FROM pg_class WHERE relkind = 'r' AND NOT relrowsecurity
            AND relnamespace = current_schema()::regnamespace AND relowner = (SELECT oid FROM pg_roles WHERE rolname = current_user)
            AND relname IN ('users', 'categories', 'budgets', 'transactions', 'financial_uploads', 'cadangan_transaksi',
                'settings', 'transaction_attachments', 'migrations', 'transaction_proofs', 'login_attempts')";

        if (Schema::hasTable('transaction_proofs') && Schema::hasTable('login_attempts')
            && DB::select("SELECT 1 {$belumTerkunci} LIMIT 1") === []) {
            return;
        }

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS transaction_proofs (
                transaction_id BIGINT PRIMARY KEY REFERENCES transactions(id) ON DELETE CASCADE,
                mime VARCHAR(100) NOT NULL,
                data_base64 TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS login_attempts (
                username VARCHAR(255) NOT NULL,
                ip VARCHAR(45) NOT NULL,
                created_at TIMESTAMP NOT NULL
            );
            DO \$\$
            DECLARE tabel regclass;
            BEGIN
                FOR tabel IN SELECT oid {$belumTerkunci} LOOP
                    EXECUTE format('ALTER TABLE %s ENABLE ROW LEVEL SECURITY', tabel);
                END LOOP;
            END \$\$;
        ");
    }
}
