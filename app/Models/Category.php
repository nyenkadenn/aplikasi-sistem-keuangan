<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'type', 'description'];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function budgets()
    {
        return $this->hasMany(Budget::class);
    }

    /** Kategori lama hasil impor menyimpan keterangan bawaan yang tidak menjelaskan apa pun. */
    public function getDescriptionAttribute(?string $value): ?string
    {
        return $value === 'Kategori otomatis dari upload file laporan keuangan' ? null : $value;
    }
}
