<?php

namespace App\Http\Requests\BulkUpload;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseLabelsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('bulkUpload')) ?? false;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'max:128'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('idempotency_key') && $this->header('Idempotency-Key')) {
            $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
        }
    }
}
