<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture;

use Hryvinskyi\CookieConsent\Model\Statistics\AggregationLockInterface;

/**
 * A run lock every run gets, as a lock backend that lets two runs past it would give, so a test sees what the
 * database alone guards
 */
class FreeLock implements AggregationLockInterface
{
    /**
     * @inheritDoc
     */
    public function acquire(): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function release(): void
    {
    }
}
