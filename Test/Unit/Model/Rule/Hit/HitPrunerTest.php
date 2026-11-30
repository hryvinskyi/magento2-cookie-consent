<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitPruner;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\HitPruneRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * Hit and report days go once they lie more than 90 days back, held-back addresses once unseen for 30 days, in
 * bounded batches
 */
class HitPrunerTest extends TestCase
{
    /** 2026-11-15 12:00 UTC */
    private const NOW = 1794744000;

    public function testEachKindIsDeletedBeforeItsOwnDay(): void
    {
        $rows = new HitPruneRowsFake(3, 2, 1);

        self::assertSame(6, (new HitPruner($rows, new ClockFake(self::NOW)))->prune());
        self::assertSame(
            ['hits 2026-08-17 500', 'reports 2026-08-17 500', 'seen 2026-10-16 500'],
            $rows->deletes
        );
    }

    public function testAFullBatchIsFollowedByAnotherUntilOneIsNotFull(): void
    {
        $rows = new HitPruneRowsFake(1200);

        self::assertSame(1200, (new HitPruner($rows, new ClockFake(self::NOW)))->prune());
        $hitBatches = array_filter($rows->deletes, static fn (string $d): bool => str_starts_with($d, 'hits'));
        self::assertCount(3, $hitBatches);
    }

    public function testARunStopsAfterTheMostBatches(): void
    {
        $rows = new HitPruneRowsFake(HitPruner::BATCH_SIZE * (HitPruner::MAX_BATCHES + 5));

        self::assertSame(
            HitPruner::BATCH_SIZE * HitPruner::MAX_BATCHES,
            (new HitPruner($rows, new ClockFake(self::NOW)))->prune()
        );
    }
}
