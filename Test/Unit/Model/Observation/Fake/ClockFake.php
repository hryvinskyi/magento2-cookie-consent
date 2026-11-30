<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake;

use Psr\Clock\ClockInterface;

/**
 * A clock that says what the test sets
 */
class ClockFake implements ClockInterface
{
    public function __construct(public int $now = 1794528000)
    {
    }

    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('@' . $this->now);
    }

    /**
     * Move to the same hour of the next UTC day
     */
    public function nextDay(): void
    {
        $this->now += 86400;
    }
}
