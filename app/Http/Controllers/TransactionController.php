<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Services\FinancialFileService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TransactionController extends Controller
{
    public function __construct(private FinancialFileService $files)
    {
    }

    public function index(string $type)
    {
        abort_unless(in_array($type, ['pemasukan', 'pengeluaran'], true), 404);

        $transactions = Transaction::with(['category', 'user', 'attachments'])
            ->where('type', $type)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15);

        $categories = Category::where('type', $type)->orderBy('name')->get();

        return view('transactions.index', compact('transactions', 'categories', 'type'));
    }

    public function store(StoreTransactionRequest $request, string $type)
    {
        abort_unless(in_array($type, ['pemasukan', 'pengeluaran'], true), 404);

        $data = $request->validated();
        unset($data['attachments']);

        $data['user_id'] = Auth::id();
        $data['type']    = $type;

        $transaction = Transaction::create($data);

        if ($request->hasFile('attachments')) {
            $this->files->attachMany($transaction, $request->file('attachments'), Auth::id());
        }

        return redirect()
            ->route('transactions.index', $type)
            ->with('success', ucfirst($type) . ' berhasil disimpan' . ($request->hasFile('attachments') ? ' beserta lampiran.' : '.'));
    }

    public function show(Transaction $transaction)
    {
        $transaction->load(['category', 'user', 'attachments.uploader']);

        return view('transactions.show', compact('transaction'));
    }

    public function download(TransactionAttachment $attachment)
    {
        $disk = Storage::disk(FinancialFileService::DISK);

        abort_unless($disk->exists($attachment->storage_path), 404);

        return $disk->download($attachment->storage_path, $attachment->original_name);
    }

    public function destroy(Transaction $transaction)
    {
        foreach ($transaction->attachments as $attachment) {
            $this->files->delete($attachment);
        }

        $transaction->delete();

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }
}
