<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit;

use EnrolmentSync\Lib\Normaliser;
use PHPUnit\Framework\TestCase;

final class NormaliserTest extends TestCase {
    private Normaliser $normaliser;

    protected function setUp(): void {
        $this->normaliser = new Normaliser('Pacific/Auckland');
    }

    public function testNormaliseEmailTrimsAndLowercases(): void {
        self::assertSame(
            'sofia.obrien@example.com',
            $this->normaliser->normaliseEmail('  Sofia.OBRIEN@Example.COM '),
        );
    }

    public function testNormaliseCourseCodeTrimsAndUppercases(): void {
        self::assertSame(
            'ENG120',
            $this->normaliser->normaliseCourseCode('  eng120  '),
        );
    }

    public function testNormaliseNameTrimsCollapsesWhitespaceAndTitleCases(): void {
        self::assertSame('Sofia Marie', $this->normaliser->normaliseName('  sOFIA   marie '));
        self::assertSame("O'Brien", $this->normaliser->normaliseName(" o'brien "));
        self::assertSame('', $this->normaliser->normaliseName('   '));
    }

    public function testParseLocalToUtcConvertsNzdtAndNzst(): void {
        // March 11 is NZDT (UTC+13)
        $nzdt = $this->normaliser->parseLocalToUtc('2026-03-11T09:00:00');
        self::assertNotNull($nzdt);
        self::assertSame('2026-03-10T20:00:00Z', $nzdt->format('Y-m-d\TH:i:s\Z'));

        // July 11 is NZST (UTC+12)
        $nzst = $this->normaliser->parseLocalToUtc('2026-07-11 09:00:00');
        self::assertNotNull($nzst);
        self::assertSame('2026-07-10T21:00:00Z', $nzst->format('Y-m-d\TH:i:s\Z'));
    }

    public function testParseLocalToUtcRejectsOffsetsAndInvalidDates(): void {
        self::assertNull($this->normaliser->parseLocalToUtc(''));
        self::assertNull($this->normaliser->parseLocalToUtc('2026-03-11T09:00:00Z'));
        self::assertNull($this->normaliser->parseLocalToUtc('2026-03-11T09:00:00+13:00'));
        self::assertNull($this->normaliser->parseLocalToUtc('2026-02-30T09:00:00'));
    }
}
