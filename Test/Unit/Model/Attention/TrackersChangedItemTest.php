<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Attention;

use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\TrackersChangedItem;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake\AttentionItemFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake\ChangesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\DateWordingFake;
use PHPUnit\Framework\TestCase;

/**
 * A warning counts the trackers added after the revision and names the day of the first addition; edits and
 * removals alone raise nothing, and the action opens the Declaration page on what changed
 */
class TrackersChangedItemTest extends TestCase
{
    private const FIRST = 1_794_000_000;

    public function testNothingWasAddedNoItem(): void
    {
        self::assertSame([], $this->provider([])->items(null));
        self::assertSame(
            [],
            $this->provider([[TrackerChangeKind::Edited, self::FIRST], [TrackerChangeKind::Removed, self::FIRST + 5]])
                ->items(2),
            'Edits and removals are listed on the page, not here.'
        );
    }

    public function testOneAddedTrackerIsAWarningInTheSingularWithTheDayOfTheFirstAddition(): void
    {
        $items = $this->provider([
            [TrackerChangeKind::Edited, self::FIRST - 100],
            [TrackerChangeKind::Added, self::FIRST],
        ])->items(1);

        self::assertCount(1, $items);
        self::assertSame(AttentionSeverity::Warning, $items[0]->getSeverity());
        self::assertSame('trackers_added', $items[0]->getCode());
        self::assertSame('1 tracker was added after revision 4', $items[0]->getTitle());
        self::assertSame(
            'Visitors who chose before day ' . gmdate('Y-m-d', self::FIRST) . ' have not been asked about them.',
            $items[0]->getDetail(),
            'The day of the first addition, not of the edit before it.'
        );
        self::assertSame('Ask everyone again', $items[0]->getActionLabel());
        self::assertSame('hryvinskyi_cookieconsent/declaration/index', $items[0]->getActionRoute());
        self::assertSame(['filter' => 'changed'], $items[0]->getActionParams());
    }

    public function testSeveralAddedTrackersAreCountedWhicheverStoreViewIsAsked(): void
    {
        $changes = [
            [TrackerChangeKind::Added, self::FIRST],
            [TrackerChangeKind::Added, self::FIRST + 60],
            [TrackerChangeKind::Added, self::FIRST + 120],
        ];

        $title = '3 trackers were added after revision 4';

        self::assertSame($title, $this->provider($changes)->items(null)[0]->getTitle());
        self::assertSame($title, $this->provider($changes)->items(3)[0]->getTitle());
    }

    /**
     * @param list<array{0: TrackerChangeKind, 1: int}> $changes
     */
    private function provider(array $changes): TrackersChangedItem
    {
        return new TrackersChangedItem(
            new ChangesFake(4, $changes, new \DateTimeImmutable('@0')),
            new DateWordingFake(),
            new AttentionItemFactoryFake()
        );
    }
}
