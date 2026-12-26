<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /** Basis data yang sudah berjalan tidak pernah menjalankan migrasi, jadi tabel dibuat saat pertama diperlukan. */
    protected function siapkanTabel(): void
    {
        if (Schema::hasTable('transaction_proofs') && Schema::hasTable('login_attempts')) {
            return;
        }

        DB::unprepared('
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
            ALTER TABLE transaction_proofs ENABLE ROW LEVEL SECURITY;
            ALTER TABLE login_attempts ENABLE ROW LEVEL SECURITY;
        ');
    }
}
