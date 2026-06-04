<?php

namespace App\Http\Requests\BulkUpload;

use App\Support\ShipmentFieldDefinitions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBulkUploadRowRequest extends FormRequest
{
    public function authorize(): bool
    {
        $bulkUpload = $this->route('bulkUpload');
        $row = $this->route('bulkUploadRow');

        return $this->user()?->can('update', $bulkUpload)
            && $row?->bulk_upload_id === $bulkUpload?->id;
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_company' => ['nullable', 'string', 'max:255'],
            'address1' => ['required', 'string', 'max:255'],
            'address2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:10'],
            'zip' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'size:2'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'weight_oz' => ['required', 'numeric', 'min:0.01'],
            'length_in' => ['required', 'numeric', 'min:0.01'],
            'width_in' => ['required', 'numeric', 'min:0.01'],
            'height_in' => ['required', 'numeric', 'min:0.01'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'service_level' => ['required', Rule::in(ShipmentFieldDefinitions::SERVICE_LEVELS)],
        ];
    }
}
