<?php

namespace App\Services\Cvss;

/**
 * Strategy Pattern: one way of reading a CVSS base score from a CVE record.
 *
 * CIRCL mixes several feed formats in one response (CVE 5.x, NVD 2.0 and
 * older flat records). Each format gets its own strategy class.
 */
interface CvssExtractionStrategy
{
    /** A short label for this format, e.g. "CVE 5.x". */
    public function name(): string;

    /** The base score rounded to one decimal, or null if this format does not apply. */
    public function extract(array $record): ?float;
}
