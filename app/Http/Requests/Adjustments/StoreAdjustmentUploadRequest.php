<?php

namespace App\Http\Requests\Adjustments;

use App\Models\AdjustmentUpload;
use Illuminate\Foundation\Http\FormRequest;

class StoreAdjustmentUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', AdjustmentUpload::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240', 'mimes:csv,xlsx,txt'],
        ];
    }
}
