<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Request;

/**
 * Whether the browser of this request sends a privacy signal
 */
interface PrivacySignalInterface
{
    /**
     * Whether the request carries the signal; whether a store applies it is not asked here
     *
     * @return bool
     */
    public function isRaised(): bool;
}
