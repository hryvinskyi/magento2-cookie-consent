<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture;

use Psr\Clock\ClockInterface;

/**
 * A clock that starts at the real time and moves on only when the test says so
 */
class MovableClock implements ClockInterface
{
    /**
     * @var int
     */
    private int $now;

    public function __construct()
    {
        $this->now = time();
    }

    /**
     * @inheritDoc
     */
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('@' . $this->now);
    }

    /**
     * Move to the same time of the next UTC day
     *
     * @return void
     */
    public function nextDay(): void
    {
        $this->now += 86400;
    }
}
