<?php

namespace Tests\Unit;

use App\Services\Cvss\Cve5CvssStrategy;
use App\Services\Cvss\CvssExtractionStrategy;
use App\Services\Cvss\CvssScoreExtractor;
use App\Services\Cvss\LegacyCvssStrategy;
use App\Services\Cvss\Nvd2CvssStrategy;
use PHPUnit\Framework\TestCase;

class CvssScoreExtractorTest extends TestCase
{
    private function extractor(): CvssScoreExtractor
    {
        return new CvssScoreExtractor(new Cve5CvssStrategy, new Nvd2CvssStrategy, new LegacyCvssStrategy);
    }

    public function test_cve5_strategy_reads_cna_and_adp_metrics(): void
    {
        $strategy = new Cve5CvssStrategy;

        $this->assertSame(7.5, $strategy->extract(['containers' => ['cna' => ['metrics' => [['cvssV3_1' => ['baseScore' => 7.5]]]]]]));
        $this->assertSame(6.1, $strategy->extract(['containers' => ['adp' => [['metrics' => [['cvssV3_0' => ['baseScore' => 6.1]]]]]]]));
        $this->assertNull($strategy->extract(['cvss' => 5.0]));
    }

    public function test_nvd2_strategy_reads_cvss_data(): void
    {
        $strategy = new Nvd2CvssStrategy;

        $this->assertSame(8.8, $strategy->extract(['metrics' => ['cvssMetricV31' => [['cvssData' => ['baseScore' => 8.8]]]]]));
        $this->assertNull($strategy->extract([]));
    }

    public function test_legacy_strategy_reads_flat_fields(): void
    {
        $strategy = new LegacyCvssStrategy;

        $this->assertSame(4.3, $strategy->extract(['cvss' => '4.3']));
        $this->assertNull($strategy->extract(['cvss' => 'n/a']));
    }

    public function test_extractor_tries_strategies_in_order(): void
    {
        $record = [
            'containers' => ['cna' => ['metrics' => [['cvssV3_1' => ['baseScore' => 9.1]]]]],
            'cvss' => 2.0,
        ];

        $this->assertSame(9.1, $this->extractor()->extract($record));
        $this->assertSame(2.0, $this->extractor()->extract(['cvss' => 2.0]));
        $this->assertNull($this->extractor()->extract(['nothing' => true]));
        $this->assertSame(['CVE 5.x', 'NVD 2.0', 'Legacy'], $this->extractor()->strategyNames());
    }

    public function test_a_new_strategy_can_be_plugged_in(): void
    {
        $custom = new class implements CvssExtractionStrategy
        {
            public function name(): string
            {
                return 'Custom';
            }

            public function extract(array $record): ?float
            {
                return isset($record['score']) ? (float) $record['score'] : null;
            }
        };

        $this->assertSame(3.3, (new CvssScoreExtractor($custom))->extract(['score' => 3.3]));
    }
}
