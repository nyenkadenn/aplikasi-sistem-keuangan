<?php

namespace App\Http\Controllers\Concerns;

trait MembacaNominal
{
    /** "250.000" atau "250.000,50" menjadi angka biasa. Tanpa ini PHP membaca "250.000" sebagai 250. */
    protected function angka($nilai)
    {
        return is_string($nilai) && preg_match('/^(\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d{0,2}))?$/', trim($nilai), $m)
            ? str_replace('.', '', $m[1]) . (($m[2] ?? '') === '' ? '' : '.' . $m[2]) : $nilai;
    }
}
