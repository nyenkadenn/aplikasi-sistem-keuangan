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

    /** Keterangan tanpa tambahan "(Bukti #… • Bidang: …)" yang dibuat saat impor. */
    public function getJudulAttribute(): string
    {
        return self::pisahKeterangan((string) $this->description)[0];
    }

    public function getRincianAttribute(): string
    {
        return self::pisahKeterangan((string) $this->description)[1];
    }

    public function getBuktiAttribute(): string
    {
        return preg_match('/\(Bukti #([^()•]+?)(?: • [^()]*)?\)$/u', (string) $this->description, $m) ? $m[1] : '';
    }

    public function getBidangAttribute(): string
    {
        return preg_match('/[(•] ?Bidang: ([^()]*)\)$/u', (string) $this->description, $m) ? $m[1] : '';
    }

    /** Kebalikan pisahKeterangan: nomor bukti dan bidang disimpan di akhir keterangan, sama seperti hasil impor. */
    public static function gabungKeterangan(string $judul, string $bukti, string $bidang): string
    {
        $rincian = array_filter([$bukti !== '' ? 'Bukti #' . $bukti : '', $bidang !== '' ? 'Bidang: ' . $bidang : '']);

        return $judul . ($rincian ? ' (' . implode(' • ', $rincian) . ')' : '');
    }

    public static function pisahKeterangan(string $text): array
    {
        if (!preg_match('/^(.+?)\s*\(((?:Bukti #|Bidang: )[^()]*)\)$/u', $text, $m)) {
            return [$text, ''];
        }

        return [$m[1], str_replace([' • ', 'Bukti #', 'Bidang: '], [', ', 'Bukti ', 'bidang '], $m[2])];
    }
}
