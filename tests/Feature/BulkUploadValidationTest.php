<?php

namespace Tests\Feature;

use App\Services\BulkUpload\BulkUploadRowValidator;
use Tests\TestCase;

class BulkUploadValidationTest extends TestCase
{
    public function test_us_zip_and_state_validation(): void
    {
        $validator = new BulkUploadRowValidator;
        $refs = [];

        $errors = $validator->validate([
            'recipient_name' => 'Test',
            'address1' => '1 Main',
            'city' => 'LA',
            'state' => 'XX',
            'zip' => 'bad',
            'country' => 'US',
            'weight_oz' => 10,
            'length_in' => 10,
            'width_in' => 8,
            'height_in' => 6,
            'service_level' => 'ground',
        ], $refs);

        $fields = array_column($errors, 'field');
        $this->assertContains('state', $fields);
        $this->assertContains('zip', $fields);
    }

    public function test_duplicate_reference_is_warning_not_error(): void
    {
        $validator = new BulkUploadRowValidator;
        $refs = [];

        $row = [
            'recipient_name' => 'A',
            'address1' => '1 Main',
            'city' => 'LA',
            'state' => 'CA',
            'zip' => '90001',
            'country' => 'US',
            'weight_oz' => 10,
            'length_in' => 10,
            'width_in' => 8,
            'height_in' => 6,
            'reference_number' => 'DUP-1',
            'service_level' => 'ground',
        ];

        $validator->validate($row, $refs);
        $errors = $validator->validate($row, $refs);

        $this->assertTrue($validator->rowIsValid($errors));
        $this->assertSame('warning', $errors[0]['severity']);
    }

    public function test_international_detection(): void
    {
        $validator = new BulkUploadRowValidator;

        $this->assertTrue($validator->isInternational(['country' => 'DE']));
        $this->assertFalse($validator->isInternational(['country' => 'US']));
    }
}
