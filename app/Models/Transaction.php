<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'type',
        'amount',
        'transaction_date',
        'description',
        'proof_file'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /** Saldo kas (sisa) dari seluruh transaksi sebelum tanggal yang diberikan. */
    public static function saldoSebelum(string $date): float
    {
        return (float) static::where('transaction_date', '<', $date)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'pemasukan' THEN amount WHEN type = 'pengeluaran' THEN -amount ELSE 0 END), 0) AS saldo")
            ->value('saldo');
    }
}
