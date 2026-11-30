<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Plugin;

use Hryvinskyi\CookieConsent\Model\Guard\CookieGuardInterface;
use Magento\Framework\Stdlib\Cookie\PublicCookieMetadata;
use Magento\Framework\Stdlib\CookieManagerInterface;

/**
 * Holds back a public cookie the cookie guard refuses: the write is simply not made
 *
 * An around plugin, because only not proceeding can stop a write; the method returns nothing, so a write that is
 * not made keeps its contract. Every argument reaches the cookie manager exactly as it was given. The guard never
 * throws and lets a write through whenever it cannot decide.
 *
 * Outside it by construction: cookies written through `setSensitiveCookie` (the HttpOnly ones), cookies a raw
 * `setcookie()` or `header()` call writes, and the areas this plugin is not declared in.
 */
class CookieWriteGuard
{
    /**
     * @param CookieGuardInterface $guard
     */
    public function __construct(private readonly CookieGuardInterface $guard)
    {
    }

    /**
     * Write the cookie only when the guard allows its name
     *
     * @param CookieManagerInterface $subject the cookie manager; the decision needs nothing of it
     * @param callable $proceed
     * @param string $name
     * @param string $value
     * @param PublicCookieMetadata|null $metadata
     * @return void
     */
    public function aroundSetPublicCookie(
        CookieManagerInterface $subject,
        callable $proceed,
        $name,
        $value,
        ?PublicCookieMetadata $metadata = null
    ): void {
        if (!$this->guard->allows((string) $name)) {
            return;
        }

        $proceed($name, $value, $metadata);
    }
}
