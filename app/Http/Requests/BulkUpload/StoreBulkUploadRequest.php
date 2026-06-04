<?php

namespace App\Http\Requests\BulkUpload;

use App\Models\BulkUpload;
use Illuminate\Foundation\Http\FormRequest;

class StoreBulkUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BulkUpload::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:5120',
                'mimes:csv,txt,xlsx',
                'mimetypes:text/csv,text/plain,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'The upload file must not exceed 5 MB.',
            'file.mimes' => 'Only .csv and .xlsx files are supported.',
        ];
    }
}
