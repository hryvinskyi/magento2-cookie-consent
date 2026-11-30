<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * The one lock every advising run takes, so that two never run at once
 */
interface RunLockInterface
{
    /**
     * Take the lock without waiting
     *
     * @return bool false when another run holds it
     */
    public function acquire(): bool;

    /**
     * Give the lock back
     *
     * @return void
     */
    public function release(): void;
}
