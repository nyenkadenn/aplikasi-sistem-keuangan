<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait MenyiapkanTabel
{
    /** Basis data yang sudah berjalan tidak pernah menjalankan migrasi, jadi disiapkan saat login. */
    protected function siapkanTabel(): void
    {
        // Tanpa RLS, tabel bisa dibaca lewat API publik Supabase. Aplikasi ini tidak terpengaruh karena masuk sebagai pemilik tabel.
        $belumTerkunci = "FROM pg_class WHERE relkind = 'r' AND NOT relrowsecurity
            AND relnamespace = current_schema()::regnamespace AND relowner = (SELECT oid FROM pg_roles WHERE rolname = current_user)
            AND relname IN ('users', 'categories', 'budgets', 'transactions', 'financial_uploads', 'cadangan_transaksi',
                'settings', 'transaction_attachments', 'migrations', 'transaction_proofs', 'login_attempts', 'penanggung_jawab')";

        if (Schema::hasTable('transaction_proofs') && Schema::hasTable('login_attempts') && Schema::hasTable('penanggung_jawab')
            && DB::select("SELECT 1 {$belumTerkunci} LIMIT 1") === []) {
            return;
        }

        // Kunci: dua orang yang masuk bersamaan tidak boleh membuat tabel yang sama sekaligus.
        DB::unprepared("
            SELECT pg_advisory_xact_lock(5120);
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
            CREATE TABLE IF NOT EXISTS penanggung_jawab (
                jabatan VARCHAR(20) PRIMARY KEY,
                nama VARCHAR(100) NOT NULL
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
