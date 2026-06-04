<?php

namespace App\Services\BulkUpload;

use App\Enums\ValidationSeverity;
use App\Support\ShipmentFieldDefinitions;
use App\Support\UsStateValidator;

class BulkUploadRowValidator
{
    /**
     * @param  array<string, mixed>  $parsed
     * @param  array<string, true>  $seenReferences
     * @return array<int, array{field: string, message: string, severity: string}>
     */
    public function validate(array $parsed, array &$seenReferences = []): array
    {
        $errors = [];

        foreach (ShipmentFieldDefinitions::requiredFields() as $field) {
            if (empty($parsed[$field]) && $parsed[$field] !== 0 && $parsed[$field] !== 0.0) {
                $errors[] = $this->issue($field, 'This field is required.', ValidationSeverity::Error);
            }
        }

        $country = strtoupper((string) ($parsed['country'] ?? ''));
        $isInternational = $country !== '' && $country !== 'US';

        if ($country === 'US' || $country === '') {
            if (! empty($parsed['state']) && ! UsStateValidator::isValid($parsed['state'])) {
                $errors[] = $this->issue('state', 'State must be a valid 2-letter US abbreviation.', ValidationSeverity::Error);
            }

            if (! empty($parsed['zip']) && ! $this->isValidUsZip($parsed['zip'])) {
                $errors[] = $this->issue('zip', 'ZIP must be 5 digits or ZIP+4 format (e.g. 90210 or 90210-1234).', ValidationSeverity::Error);
            }
        }

        if (isset($parsed['weight_oz']) && $parsed['weight_oz'] !== null && $parsed['weight_oz'] !== '') {
            $weight = (float) $parsed['weight_oz'];
            if ($weight < 1 || $weight > 1500) {
                $errors[] = $this->issue('weight_oz', 'Weight must be between 1 and 1500 oz.', ValidationSeverity::Error);
            }
        }

        foreach (['length_in', 'width_in', 'height_in'] as $dim) {
            if (isset($parsed[$dim]) && $parsed[$dim] !== null && $parsed[$dim] !== '') {
                $value = (float) $parsed[$dim];
                if ($value < 1 || $value > 108) {
                    $errors[] = $this->issue($dim, 'Dimension must be between 1 and 108 inches.', ValidationSeverity::Error);
                }
            }
        }

        if (
            isset($parsed['length_in'], $parsed['width_in'], $parsed['height_in'])
            && is_numeric($parsed['length_in'])
            && is_numeric($parsed['width_in'])
            && is_numeric($parsed['height_in'])
        ) {
            $girth = (float) $parsed['length_in']
                + (2 * (float) $parsed['width_in'])
                + (2 * (float) $parsed['height_in']);

            if ($girth > 165) {
                $errors[] = $this->issue(
                    'length_in',
                    'Girth (Length + 2×Width + 2×Height) must not exceed 165 inches.',
                    ValidationSeverity::Error
                );
            }
        }

        if (! empty($parsed['service_level'])) {
            if (! in_array($parsed['service_level'], ShipmentFieldDefinitions::SERVICE_LEVELS, true)) {
                $errors[] = $this->issue(
                    'service_level',
                    'Service level must be one of: ground, express, overnight.',
                    ValidationSeverity::Error
                );
            }
        }

        if (! empty($parsed['email']) && ! filter_var($parsed['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = $this->issue('email', 'Email address is invalid.', ValidationSeverity::Error);
        }

        $reference = $parsed['reference_number'] ?? null;
        if (! empty($reference)) {
            $key = strtolower(trim((string) $reference));
            if (isset($seenReferences[$key])) {
                $errors[] = $this->issue(
                    'reference_number',
                    'Duplicate reference number within this upload.',
                    ValidationSeverity::Warning
                );
            } else {
                $seenReferences[$key] = true;
            }
        }

        return $errors;
    }

    public function isInternational(array $parsed): bool
    {
        $country = strtoupper((string) ($parsed['country'] ?? 'US'));

        return $country !== 'US';
    }

    public function rowIsValid(array $validationErrors): bool
    {
        foreach ($validationErrors as $error) {
            if (($error['severity'] ?? ValidationSeverity::Error->value) === ValidationSeverity::Error->value) {
                return false;
            }
        }

        return true;
    }

    private function isValidUsZip(string $zip): bool
    {
        return (bool) preg_match('/^\d{5}(-\d{4})?$/', trim($zip));
    }

    private function issue(string $field, string $message, ValidationSeverity $severity): array
    {
        return [
            'field' => $field,
            'message' => $message,
            'severity' => $severity->value,
        ];
    }
}
