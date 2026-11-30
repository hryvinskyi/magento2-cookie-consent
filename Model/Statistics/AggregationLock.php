<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

use Magento\Framework\Lock\LockManagerInterface;

/**
 * The counting run's named lock, through the platform's lock manager
 *
 * The lock is the installation's as far as the configured lock backend makes it so: the database's is, while a cache
 * entry can be taken by two callers at once and a lock file guards one server only. So it is an optimisation and
 * not the guard: it is taken with a timeout of 0, and a run that does not get it returns at once instead of waiting
 * on the watermark's row lock, which is what keeps two runs from counting a record twice.
 */
class AggregationLock implements AggregationLockInterface
{
    public const NAME = 'hryvinskyi_cookie_consent_statistics';

    /**
     * @param LockManagerInterface $locks
     */
    public function __construct(private readonly LockManagerInterface $locks)
    {
    }

    /**
     * @inheritDoc
     */
    public function acquire(): bool
    {
        return $this->locks->lock(self::NAME, 0);
    }

    /**
     * @inheritDoc
     */
    public function release(): void
    {
        $this->locks->unlock(self::NAME);
    }
}
