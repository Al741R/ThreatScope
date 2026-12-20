<?php

namespace App\Services\Cvss;

/** Strategy for older flat records ({"cvss3": 7.5} or {"cvss": 5.0}). */
class LegacyCvssStrategy implements CvssExtractionStrategy
{
    private const FIELDS = ['cvss3', 'cvss', 'cvss_score'];

    public function name(): string
    {
        return 'Legacy';
    }

    public function extract(array $record): ?float
    {
        foreach (self::FIELDS as $field) {
            if (isset($record[$field]) && is_numeric($record[$field])) {
                return round((float) $record[$field], 1);
            }
        }

        return null;
    }
}
