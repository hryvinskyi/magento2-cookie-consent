<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Psr\Clock\ClockInterface;

/**
 * A clock that moves on by a fixed step every time it is read, so a run's time bound can be reached
 */
class SteppingClock implements ClockInterface
{
    /**
     * How many times it was read
     *
     * @var int
     */
    public int $reads = 0;

    public function __construct(public int $now = 1794657600, public int $step = 0)
    {
    }

    public function now(): \DateTimeImmutable
    {
        ++$this->reads;
        $now = $this->now;
        $this->now += $this->step;

        return new \DateTimeImmutable('@' . $now);
    }
}
