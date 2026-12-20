<?php

namespace App\Services\Cvss;

/**
 * Strategy Pattern: the context class.
 *
 * It holds a list of strategies and asks each in turn until one finds a
 * score. To support a new feed format, write a new strategy class and add
 * it to the list in AppServiceProvider. Nothing here needs to change.
 */
class CvssScoreExtractor
{
    /** @var CvssExtractionStrategy[] */
    private array $strategies;

    public function __construct(CvssExtractionStrategy ...$strategies)
    {
        $this->strategies = $strategies;
    }

    public function extract(array $record): ?float
    {
        foreach ($this->strategies as $strategy) {
            $score = $strategy->extract($record);
            if ($score !== null) {
                return $score;
            }
        }

        return null;
    }

    /** @return string[] the strategy names, in the order they are tried */
    public function strategyNames(): array
    {
        return array_map(fn (CvssExtractionStrategy $s) => $s->name(), $this->strategies);
    }
}
