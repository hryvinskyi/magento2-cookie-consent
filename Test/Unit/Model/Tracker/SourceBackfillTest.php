<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\SourceBackfill;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\SourceBackfillRowsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A tracker stored before the source was recorded gets the source its origin and observations tell, the first rule
 * that holds deciding
 */
class SourceBackfillTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: bool, 2: string}>
     */
    public static function mapping(): array
    {
        return [
            'from a catalogue' => [TrackerInterface::ORIGIN_CATALOG, false, TrackerInterface::SOURCE_KNOWN],
            'from a catalogue, an observation declared as it' => [
                TrackerInterface::ORIGIN_CATALOG,
                true,
                TrackerInterface::SOURCE_KNOWN,
            ],
            'proposed by an advisor' => ['model_advisor', false, TrackerInterface::SOURCE_OBSERVED],
            'proposed by an advisor, an observation declared as it' => [
                'model_advisor',
                true,
                TrackerInterface::SOURCE_OBSERVED,
            ],
            'typed for an observation' => [TrackerInterface::ORIGIN_MANUAL, true, TrackerInterface::SOURCE_OBSERVED],
            'typed by hand' => [TrackerInterface::ORIGIN_MANUAL, false, TrackerInterface::SOURCE_HAND],
        ];
    }

    #[DataProvider('mapping')]
    public function testEachOriginMapsToItsSource(string $origin, bool $observed, string $source): void
    {
        self::assertSame($source, (new SourceBackfill(new SourceBackfillRowsFake([])))->sourceOf($origin, $observed));
    }

    public function testTheSourcesAreWrittenOnePerGroupAndTrackersByHandAreLeftAsTheyAre(): void
    {
        $rows = new SourceBackfillRowsFake([
            ['tracker_id' => 1, 'origin' => TrackerInterface::ORIGIN_CATALOG, 'observed' => false],
            ['tracker_id' => 2, 'origin' => TrackerInterface::ORIGIN_MANUAL, 'observed' => false],
            ['tracker_id' => 3, 'origin' => 'model_advisor', 'observed' => true],
            ['tracker_id' => 4, 'origin' => TrackerInterface::ORIGIN_MANUAL, 'observed' => true],
            ['tracker_id' => 5, 'origin' => TrackerInterface::ORIGIN_CATALOG, 'observed' => true],
        ]);

        $filled = (new SourceBackfill($rows))->fill();

        self::assertSame(4, $filled);
        self::assertSame(
            [TrackerInterface::SOURCE_KNOWN => [1, 5], TrackerInterface::SOURCE_OBSERVED => [3, 4]],
            $rows->filled
        );
    }

    public function testNothingToFillWritesNothing(): void
    {
        $rows = new SourceBackfillRowsFake([]);

        self::assertSame(0, (new SourceBackfill($rows))->fill());
        self::assertSame([], $rows->filled);
    }
}
