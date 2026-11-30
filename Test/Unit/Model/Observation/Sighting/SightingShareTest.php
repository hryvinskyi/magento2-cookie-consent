<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting;

use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Observation\SightingShare;
use PHPUnit\Framework\TestCase;

/**
 * A name's share: of the visits when they were counted the whole period, else of the sessions that reported; never a
 * division by zero and never more than the whole
 */
class SightingShareTest extends TestCase
{
    public function testWhileVisitsWereCountedThroughoutTheShareIsOfTheVisits(): void
    {
        self::assertSame(
            ['basis' => ShareBasis::Visits, 'whole' => 2000],
            (new SightingShare())->whole(true, 2000, 300)
        );
    }

    public function testWhileVisitsWereNotCountedThroughoutTheShareIsOfTheReportingSessions(): void
    {
        self::assertSame(
            ['basis' => ShareBasis::Reports, 'whole' => 300],
            (new SightingShare())->whole(false, 2000, 300)
        );
    }

    public function testANegativeWholeCountsAsNothing(): void
    {
        self::assertSame(0, (new SightingShare())->whole(true, -5, 10)['whole']);
        self::assertSame(0, (new SightingShare())->whole(false, 10, -5)['whole']);
    }

    public function testTheShareIsTheSightingsOverTheWhole(): void
    {
        self::assertSame(0.31, (new SightingShare())->share(620, 2000));
        self::assertSame(0.5, (new SightingShare())->share(150, 300));
    }

    public function testAWholeOfNothingGivesEveryNameAShareOfNothing(): void
    {
        self::assertSame(0.0, (new SightingShare())->share(40, 0));
        self::assertSame(0.0, (new SightingShare())->share(40, -3));
    }

    public function testNoSightingsIsAShareOfNothing(): void
    {
        self::assertSame(0.0, (new SightingShare())->share(0, 2000));
        self::assertSame(0.0, (new SightingShare())->share(-1, 2000));
    }

    public function testTwoEstimatesThatCrossGiveTheWholeAtMost(): void
    {
        self::assertSame(1.0, (new SightingShare())->share(130, 120));
    }
}
