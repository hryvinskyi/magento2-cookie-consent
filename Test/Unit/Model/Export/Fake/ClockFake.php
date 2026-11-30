<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Psr\Clock\ClockInterface;

/**
 * A clock that moves on by a fixed step every time it is read, or stands still with a step of 0
 */
class ClockFake implements ClockInterface
{
    public function __construct(public int $now = 1794657600, public int $step = 0)
    {
    }

    public function now(): \DateTimeImmutable
    {
        $now = $this->now;
        $this->now += $this->step;

        return new \DateTimeImmutable('@' . $now);
    }
}
