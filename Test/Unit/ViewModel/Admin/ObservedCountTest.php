<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed\Fake\ObservedInboxFake;
use Hryvinskyi\CookieConsent\ViewModel\Admin\ObservedCount;
use PHPUnit\Framework\TestCase;

/**
 * The Observed tab of the module's navigation counts the names that wait for a decision, and nothing else
 */
class ObservedCountTest extends TestCase
{
    public function testTheCountIsTheWaitingNames(): void
    {
        $inbox = new ObservedInboxFake([], 4, ['waiting' => 7, 'declared' => 2, 'ignored' => 3]);

        self::assertSame(7, (new ObservedCount($inbox))->count());
    }

    public function testNothingWaitingCountsNothing(): void
    {
        self::assertSame(0, (new ObservedCount(new ObservedInboxFake()))->count());
    }
}
