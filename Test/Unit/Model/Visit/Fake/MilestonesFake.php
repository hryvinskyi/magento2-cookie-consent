<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake;

use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;

/**
 * Moments in memory, by code, with every call recorded
 */
class MilestonesFake implements MilestonesInterface
{
    /**
     * @var list<array{0: string, 1: string, 2: int|null}>
     */
    public array $calls = [];

    /**
     * @param array<string, int> $moments
     */
    public function __construct(public array $moments = [])
    {
    }

    public function record(string $code, int $at): void
    {
        $this->calls[] = ['record', $code, $at];
        $this->moments[$code] = $at;
    }

    public function clear(string $code): void
    {
        $this->calls[] = ['clear', $code, null];
        unset($this->moments[$code]);
    }

    public function get(string $code): ?int
    {
        return $this->moments[$code] ?? null;
    }
}
