<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FinancialFileService
{
    public const DISK = 'financial';

    public function attachMany(Transaction $transaction, array $files, int $userId): void
    {
        foreach ($files as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $this->attachOne($transaction, $file, $userId);
            }
        }
    }

    public function attachOne(Transaction $transaction, UploadedFile $file, int $userId): TransactionAttachment
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $filename  = Str::uuid()->toString() . '.' . $extension;
        $path      = $this->buildPath($transaction, $filename);

        Storage::disk(self::DISK)->put($path, file_get_contents($file));

        return TransactionAttachment::create([
            'transaction_id' => $transaction->id,
            'uploaded_by'    => $userId,
            'original_name'  => $file->getClientOriginalName(),
            'storage_path'   => $path,
            'mime_type'      => $file->getClientMimeType(),
            'size_bytes'     => (int) $file->getSize(),
        ]);
    }

    public function delete(TransactionAttachment $attachment): void
    {
        if ($attachment->storage_path && Storage::disk(self::DISK)->exists($attachment->storage_path)) {
            Storage::disk(self::DISK)->delete($attachment->storage_path);
        }

        $attachment->delete();
    }

    public function url(TransactionAttachment $attachment): string
    {
        return Storage::disk(self::DISK)->url($attachment->storage_path);
    }

    protected function buildPath(Transaction $transaction, string $filename): string
    {
        $year  = $transaction->transaction_date->format('Y');
        $month = $transaction->transaction_date->format('m');

        return "transactions/{$year}/{$month}/{$transaction->id}/{$filename}";
    }
}
