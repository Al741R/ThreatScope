<?php

namespace App\Services\Cvss;

/** Strategy for CVE JSON 5.x records (containers.cna / containers.adp metrics). */
class Cve5CvssStrategy implements CvssExtractionStrategy
{
    private const VERSIONS = ['cvssV4_0', 'cvssV3_1', 'cvssV3_0', 'cvssV2_0'];

    public function name(): string
    {
        return 'CVE 5.x';
    }

    public function extract(array $record): ?float
    {
        $metricGroups = [];

        $cnaMetrics = data_get($record, 'containers.cna.metrics');
        if (is_array($cnaMetrics)) {
            $metricGroups = array_merge($metricGroups, $cnaMetrics);
        }

        $adpList = data_get($record, 'containers.adp');
        if (is_array($adpList)) {
            foreach ($adpList as $adp) {
                if (isset($adp['metrics']) && is_array($adp['metrics'])) {
                    $metricGroups = array_merge($metricGroups, $adp['metrics']);
                }
            }
        }

        foreach ($metricGroups as $metric) {
            foreach (self::VERSIONS as $key) {
                $val = data_get($metric, "{$key}.baseScore");
                if (is_numeric($val)) {
                    return round((float) $val, 1);
                }
            }
        }

        return null;
    }
}
