<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Client;

/**
 * What the server notes about the caller of the current request
 */
interface ClientFingerprintInterface
{
    /**
     * The current caller's anonymised address (as the store's setting decides), user agent and throttle subject
     *
     * @return ClientFingerprint
     */
    public function current(): ClientFingerprint;
}
