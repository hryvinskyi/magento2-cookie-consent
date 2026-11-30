<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Cron;

use Hryvinskyi\CookieConsent\Cron\AdviseWaiting;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RecordingAdvising;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionSettingsFake;
use PHPUnit\Framework\TestCase;

/**
 * The scheduled job runs the advising with the configured bounds and nothing else
 */
class AdviseWaitingTest extends TestCase
{
    public function testTheJobRunsTheAdvisingWithTheConfiguredBounds(): void
    {
        $advising = new RecordingAdvising();

        (new AdviseWaiting($advising, new SuggestionSettingsFake(120, 40)))->execute();

        self::assertSame([['waiting', 120, 40]], $advising->calls);
    }
}
