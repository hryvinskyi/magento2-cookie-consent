<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionDate;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RevisionHistoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Revision\Fake\DateTimeImmutableFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Revision\Fake\GeneratedDateFactoryStandIn;
use PHPUnit\Framework\TestCase;

/**
 * A stored revision's date is when its row was written, in UTC; a number with no row has none
 */
class RevisionDateTest extends TestCase
{
    /**
     * @var DateTimeImmutableFactoryFake
     */
    private DateTimeImmutableFactoryFake $dates;

    protected function setUp(): void
    {
        GeneratedDateFactoryStandIn::standInForDateFactory();
        $this->dates = new DateTimeImmutableFactoryFake();
    }

    public function testAStoredRevisionIsDatedWhenItsRowWasWrittenInUtc(): void
    {
        $history = RevisionHistoryFake::holding([1]);
        $history->writeOnce(3, RevisionCause::Manual, '');
        $history->writtenAt[3] = 1788307200;

        $date = (new RevisionDate($history, $this->dates))->raisedAt(3);

        self::assertNotNull($date);
        self::assertSame('2026-09-02T00:00:00+00:00', $date->format(DATE_ATOM));
        self::assertSame('+00:00', $date->getTimezone()->getName());
        self::assertSame([['datetime' => '@1788307200']], $this->dates->created);
    }

    public function testAGapHasNoDate(): void
    {
        $history = RevisionHistoryFake::holding([1, 3]);

        self::assertNull((new RevisionDate($history, $this->dates))->raisedAt(2));
        self::assertSame([], $this->dates->created);
    }

    public function testAnEmptyHistoryHasNoDateEvenForRevisionOne(): void
    {
        self::assertNull((new RevisionDate(new RevisionHistoryFake(), $this->dates))->raisedAt(1));
    }
}
