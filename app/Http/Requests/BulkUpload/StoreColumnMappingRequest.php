<?php

namespace App\Http\Requests\BulkUpload;

use App\Services\BulkUpload\ColumnMappingService;
use App\Support\ShipmentFieldDefinitions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreColumnMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('bulkUpload')) ?? false;
    }

    public function rules(): array
    {
        return [
            'mapping' => ['required', 'array'],
            'mapping.*' => ['nullable', 'string', 'max:255'],
            'profile_name' => ['nullable', 'string', 'max:100'],
            'save_profile' => ['sometimes', 'boolean'],
            'save_as_default' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $mapping = $this->input('mapping', []);
            $errors = app(ColumnMappingService::class)->validateMappingCompleteness($mapping);

            foreach ($errors as $field => $message) {
                $validator->errors()->add("mapping.{$field}", $message);
            }

            $headers = $this->route('bulkUpload')?->file_headers ?? [];
            foreach ($mapping as $field => $column) {
                if ($column && ! in_array($column, $headers, true)) {
                    $label = ShipmentFieldDefinitions::systemFields()[$field]['label'] ?? $field;
                    $validator->errors()->add(
                        "mapping.{$field}",
                        "{$label}: selected column is not present in the uploaded file."
                    );
                }
            }
        });
    }
}
