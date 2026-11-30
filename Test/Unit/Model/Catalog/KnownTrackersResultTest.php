<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackersResult;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The result keeps both lists in order and answers the reason of a skipped entry by the very object handed in
 */
class KnownTrackersResultTest extends TestCase
{
    public function testItKeepsTheListsAndTheReasonsOfTheSkippedEntries(): void
    {
        $entries = new KnownTrackerFactoryFake();
        $declared = $entries->entry('declared');
        $taken = $entries->entry('taken');
        $locked = $entries->entry('locked');
        $twin = $entries->entry('taken');

        $result = new KnownTrackersResult(
            [$declared],
            [
                ['entry' => $taken, 'reason' => TrackerRuleReason::PatternTaken],
                ['entry' => $locked, 'reason' => TrackerRuleReason::CategoryUnknown],
            ]
        );

        self::assertSame([$declared], $result->getDeclared());
        self::assertSame([$taken, $locked], $result->getSkipped());
        self::assertSame(TrackerRuleReason::PatternTaken, $result->getReason($taken));
        self::assertSame(TrackerRuleReason::CategoryUnknown, $result->getReason($locked));
        self::assertNull($result->getReason($declared));
        self::assertNull($result->getReason($twin), 'An equal entry that was not handed in has no reason.');
    }

    public function testAnEmptyResultHasNothing(): void
    {
        $result = new KnownTrackersResult();

        self::assertSame([], $result->getDeclared());
        self::assertSame([], $result->getSkipped());
    }
}
