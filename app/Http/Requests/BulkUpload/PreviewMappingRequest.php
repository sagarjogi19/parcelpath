<?php

namespace App\Http\Requests\BulkUpload;

use Illuminate\Foundation\Http\FormRequest;

class PreviewMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view', $this->route('bulkUpload')) ?? false;
    }

    public function rules(): array
    {
        return [
            'mapping' => ['required', 'array'],
            'mapping.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}
