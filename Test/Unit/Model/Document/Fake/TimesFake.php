<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake;

use Hryvinskyi\CookieConsent\Model\Document\TimeFormatterInterface;

/**
 * Times in English at a fixed offset from UTC, named as the test says
 */
class TimesFake implements TimeFormatterInterface
{
    public function __construct(
        private readonly int $offsetSeconds = 3600,
        private readonly string $offsetName = 'UTC+1'
    ) {
    }

    public function dateTime(int $at): string
    {
        return gmdate('j F Y, H:i:s', $at + $this->offsetSeconds);
    }

    public function date(int $at): string
    {
        return gmdate('j F Y', $at + $this->offsetSeconds);
    }

    public function offset(int $at): string
    {
        return $this->offsetName;
    }
}
