<?php

namespace App\Http\Requests\Adjustments;

use App\Models\AdjustmentUpload;
use Illuminate\Foundation\Http\FormRequest;

class ApplyAdjustmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('apply', $this->route('adjustmentUpload')) ?? false;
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
