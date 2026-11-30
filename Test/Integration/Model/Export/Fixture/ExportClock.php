<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Export\Fixture;

use Psr\Clock\ClockInterface;

/**
 * A clock that starts at the real time, moves on by a step at every read, and jumps when the test says so
 */
class ExportClock implements ClockInterface
{
    /**
     * @var int
     */
    private int $now;

    /**
     * @param int $step seconds added at every read; 0 stands still
     */
    public function __construct(private readonly int $step = 0)
    {
        $this->now = time();
    }

    /**
     * @inheritDoc
     */
    public function now(): \DateTimeImmutable
    {
        $now = $this->now;
        $this->now += $this->step;

        return new \DateTimeImmutable('@' . $now);
    }

    /**
     * Move on by some seconds
     *
     * @param int $seconds
     * @return void
     */
    public function jump(int $seconds): void
    {
        $this->now += $seconds;
    }
}
