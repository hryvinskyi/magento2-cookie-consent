<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake;

use Hryvinskyi\CookieConsent\Model\Statistics\AggregationLockInterface;

/**
 * A lock that is free unless the test says another run holds it
 */
class LockFake implements AggregationLockInterface
{
    /**
     * @var bool
     */
    public bool $heldElsewhere = false;

    /**
     * @var bool
     */
    public bool $held = false;

    /**
     * @var int
     */
    public int $releases = 0;

    public function acquire(): bool
    {
        if ($this->heldElsewhere || $this->held) {
            return false;
        }
        $this->held = true;

        return true;
    }

    public function release(): void
    {
        $this->held = false;
        $this->releases++;
    }
}
