<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Magento\Framework\Lock\LockManagerInterface;

/**
 * The advising run's named lock, through the platform's lock manager
 *
 * The lock is the installation's, whichever process or server asks for it, as far as the configured lock backend
 * shares it (the default one is the database's). It is taken with a timeout of 0: a second run does not wait.
 */
class AdvisingRunLock implements RunLockInterface
{
    public const NAME = 'hryvinskyi_cookie_consent_advising';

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
