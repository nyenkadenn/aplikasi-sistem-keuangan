<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'transaction_date' => ['required', 'date'],
            'category_id'      => ['required', 'integer', 'exists:categories,id'],
            'amount'           => ['required', 'numeric', 'min:100'],
            'description'      => ['required', 'string', 'max:255'],
            'attachments'      => ['nullable', 'array', 'max:10'],
            'attachments.*'    => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'attachments.*.mimes' => 'Format file harus JPG, JPEG, PNG, atau PDF.',
            'attachments.*.max'   => 'Ukuran tiap file maksimal 5 MB.',
            'attachments.max'     => 'Maksimal 10 file per transaksi.',
        ];
    }
}
