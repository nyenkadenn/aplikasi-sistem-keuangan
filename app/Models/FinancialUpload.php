<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialUpload extends Model
{
    protected $fillable = [
        'user_id',
        'file_name',
        'file_type',
        'total_rows',
        'total_pemasukan',
        'total_pengeluaran',
        'rows_json',
        'imported_to_transactions',
    ];

    protected $casts = [
        'rows_json' => 'array',
        'imported_to_transactions' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
