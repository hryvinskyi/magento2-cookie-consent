<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\ObservationContext;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SimilarTrackerRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use PHPUnit\Framework\TestCase;

/**
 * Similar trackers share at least three characters of their literal part with the name, longest first
 */
class ObservationContextTest extends TestCase
{
    public function testTrackersSharingTheLongestBeginningComeFirstAndTheLimitHolds(): void
    {
        $rows = $this->rows([
            new TrackerFake('_vxt'),
            new TrackerFake('_vx_*'),
            new TrackerFake('_vx_ABC*'),
            new TrackerFake('_vx'),
            new TrackerFake('_vxc_x'),
        ]);
        $context = new ObservationContext($rows, new TrackerPatternFactoryFake());

        $similar = $context->similarTrackers(Observations::observation(1, '_vx_ABC123'), 3);

        self::assertSame(['_vx_ABC*', '_vx_*', '_vx'], $this->patterns($similar));
        self::assertSame([[StorageKind::Cookie, '_vx']], $rows->asked);
    }

    public function testAWildcardCountsOnlyItsLiteralPart(): void
    {
        $context = new ObservationContext(
            $this->rows([new TrackerFake('_vx*'), new TrackerFake('_vz_1'), new TrackerFake('_vx_1')]),
            new TrackerPatternFactoryFake()
        );

        self::assertSame(
            ['_vx_1', '_vx*'],
            $this->patterns($context->similarTrackers(Observations::observation(1, '_vx_2')))
        );
    }

    public function testTheStorageKindIsTheObservations(): void
    {
        $rows = $this->rows([]);

        (new ObservationContext($rows, new TrackerPatternFactoryFake()))->similarTrackers(
            Observations::observation(1, 'mage-cache-x', StorageKind::LocalStorage)
        );

        self::assertSame([[StorageKind::LocalStorage, 'mag']], $rows->asked);
    }

    public function testAShortNameOrNoLimitReadsNothing(): void
    {
        $rows = $this->rows([new TrackerFake('ab')]);
        $context = new ObservationContext($rows, new TrackerPatternFactoryFake());

        self::assertSame([], $context->similarTrackers(Observations::observation(1, 'ab')));
        self::assertSame([], $context->similarTrackers(Observations::observation(1, 'abcdef'), 0));
        self::assertSame([], $rows->asked);
    }

    /**
     * @param list<TrackerInterface> $trackers
     */
    private function rows(array $trackers): SimilarTrackerRowsFake
    {
        return new SimilarTrackerRowsFake($trackers);
    }

    /**
     * @param list<TrackerInterface> $trackers
     * @return list<string>
     */
    private function patterns(array $trackers): array
    {
        return array_map(static fn (TrackerInterface $tracker): string => $tracker->getPattern(), $trackers);
    }
}
