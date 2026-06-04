<?php

namespace App\Http\Requests\Adjustments;

use App\Models\ShipmentAdjustment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('shipmentAdjustment')) ?? false;
    }

    public function rules(): array
    {
        return [
            'billed_amount' => ['sometimes', 'numeric'],
            'original_amount' => ['sometimes', 'numeric'],
        ];
    }
}
