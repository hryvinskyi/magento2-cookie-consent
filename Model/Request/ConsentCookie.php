<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Request;

use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNameInterface;
use Magento\Framework\Stdlib\Cookie\CookieReaderInterface;

/**
 * Reads the consent cookie of the request's name — the configured one, or its test variant in a test request —
 * through the platform's cookie reader
 */
class ConsentCookie implements ConsentCookieInterface
{
    /**
     * @param CookieReaderInterface $cookies
     * @param ConsentCookieNameInterface $cookieName
     */
    public function __construct(
        private readonly CookieReaderInterface $cookies,
        private readonly ConsentCookieNameInterface $cookieName
    ) {
    }

    /**
     * @inheritDoc
     */
    public function value(): ?string
    {
        $value = $this->cookies->getCookie($this->cookieName->name());

        return is_string($value) ? $value : null;
    }
}
