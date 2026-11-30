<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;

/**
 * Spells a consent state as the value of the consent cookie, version 1
 *
 * Six fields joined by "." — `1.<consent id>.<revision>.<decided at>.<method>.<codes joined by ->`, for example
 * `1.3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90.7.1794528000.custom.necessary-statistics`. Every character is in
 * `[A-Za-z0-9._-]`, so neither a script nor the cookie manager percent-encodes any of it.
 *
 * @api
 */
interface ConsentCookieCodecInterface
{
    /**
     * The cookie value of a state; an empty string for an undecided one
     *
     * @param ConsentStateInterface $state
     * @return string
     */
    public function encode(ConsentStateInterface $state): string;

    /**
     * The state a cookie value says; never throws
     *
     * Anything that is not exactly a version-1 value of a state that can exist is undecided. Decoding an
     * encoded state yields an equal state.
     *
     * @param string|null $value
     * @return ConsentStateInterface
     */
    public function decode(?string $value): ConsentStateInterface;
}
