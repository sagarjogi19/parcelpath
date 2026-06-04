<?php

namespace App\Support;

class ShipmentFieldDefinitions
{
    public const SERVICE_LEVELS = ['ground', 'express', 'overnight'];

    /**
     * @return array<string, array{label: string, required: bool}>
     */
    public static function systemFields(): array
    {
        return [
            'recipient_name' => ['label' => 'Recipient Name', 'required' => true],
            'recipient_company' => ['label' => 'Recipient Company', 'required' => false],
            'address1' => ['label' => 'Address Line 1', 'required' => true],
            'address2' => ['label' => 'Address Line 2', 'required' => false],
            'city' => ['label' => 'City', 'required' => true],
            'state' => ['label' => 'State', 'required' => true],
            'zip' => ['label' => 'ZIP', 'required' => true],
            'country' => ['label' => 'Country', 'required' => true],
            'phone' => ['label' => 'Phone', 'required' => false],
            'email' => ['label' => 'Email', 'required' => false],
            'weight_oz' => ['label' => 'Weight (oz)', 'required' => true],
            'length_in' => ['label' => 'Length (in)', 'required' => true],
            'width_in' => ['label' => 'Width (in)', 'required' => true],
            'height_in' => ['label' => 'Height (in)', 'required' => true],
            'reference_number' => ['label' => 'Reference Number', 'required' => false],
            'service_level' => ['label' => 'Service Level', 'required' => true],
        ];
    }

    public static function requiredFields(): array
    {
        return array_keys(array_filter(
            self::systemFields(),
            fn (array $field) => $field['required']
        ));
    }
}
