<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait MemuatPenanggungJawab
{
    protected const JABATAN = ['bendahara_1' => 'Bendahara I', 'bendahara_2' => 'Bendahara II', 'ketua' => 'Ketua Stasi'];

    /** Nama di bawah laporan cetak; yang kosong dicetak sebagai garis untuk diisi tangan. */
    protected function penanggungJawab(): Collection
    {
        $nama = Schema::hasTable('penanggung_jawab') ? DB::table('penanggung_jawab')->pluck('nama', 'jabatan') : collect();

        return collect(self::JABATAN)->map(fn ($label, $kunci) => ['jabatan' => $label, 'nama' => $nama[$kunci] ?? null]);
    }
}
