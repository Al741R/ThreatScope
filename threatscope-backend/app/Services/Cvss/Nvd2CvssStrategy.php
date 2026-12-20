<?php

namespace App\Services\Cvss;

/** Strategy for NVD API 2.0 records (metrics.cvssMetricV31[0].cvssData.baseScore, ...). */
class Nvd2CvssStrategy implements CvssExtractionStrategy
{
    private const PATHS = [
        'metrics.cvssMetricV40.0.cvssData.baseScore',
        'metrics.cvssMetricV31.0.cvssData.baseScore',
        'metrics.cvssMetricV30.0.cvssData.baseScore',
        'metrics.cvssMetricV2.0.cvssData.baseScore',
    ];

    public function name(): string
    {
        return 'NVD 2.0';
    }

    public function extract(array $record): ?float
    {
        foreach (self::PATHS as $path) {
            $val = data_get($record, $path);
            if (is_numeric($val)) {
                return round((float) $val, 1);
            }
        }

        return null;
    }
}
