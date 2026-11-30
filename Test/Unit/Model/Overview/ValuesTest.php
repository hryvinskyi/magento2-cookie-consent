<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Overview;

use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceBucket;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceOverview;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceSplit;
use Hryvinskyi\CookieConsent\Model\Status\ConsentStatus;
use PHPUnit\Framework\TestCase;

/**
 * The values of the overview and the status refuse what contradicts them
 */
class ValuesTest extends TestCase
{
    public function testASplitWhosePartsMissTheTotalIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChoiceSplit(ChoiceBasis::Visits, 10, 5, 0, 0, 0, 100, 0, 0, 0, 0, 0);
    }

    public function testASplitOnTheDecisionsWithANoChoiceIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChoiceSplit(ChoiceBasis::Decisions, 10, 5, 0, 0, 5, 50, 0, 0, 50, 0, 0);
    }

    public function testAShareAboveAWholeIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChoiceSplit(ChoiceBasis::Decisions, 1, 1, 0, 0, 0, 101, 0, 0, 0, 0, 0);
    }

    public function testABarThatEndsBeforeItBeginsIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChoiceBucket('2026-11-10', '2026-11-09', $this->empty(ChoiceBasis::Visits));
    }

    public function testAPeriodWithAPartOnAnotherBasisIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChoiceOverview(
            7,
            '2026-11-09',
            '2026-11-15',
            null,
            null,
            $this->empty(ChoiceBasis::Decisions),
            0,
            [],
            [new ChoiceBucket('2026-11-09', '2026-11-09', $this->empty(ChoiceBasis::Visits))],
            []
        );
    }

    public function testALiveStatusWithoutAStoreViewIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ConsentStatus(true, 0, true, 1, []);
    }

    public function testAStatusThatIsOffWithASwitchOnMomentIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ConsentStatus(false, 0, true, 1, [], 1000);
    }

    private function empty(ChoiceBasis $basis): ChoiceSplit
    {
        return new ChoiceSplit($basis, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0);
    }
}
