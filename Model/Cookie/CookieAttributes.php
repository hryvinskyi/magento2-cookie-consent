<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

/**
 * How the consent cookie is spelled on a store: its name, path, domain, `Secure` flag and `SameSite` value
 */
class CookieAttributes
{
    /**
     * @param string $name
     * @param string $path
     * @param string $domain empty for the host that served the page
     * @param bool $secure
     * @param string $sameSite `Lax`, `Strict` or `None`
     */
    public function __construct(
        private readonly string $name,
        private readonly string $path,
        private readonly string $domain,
        private readonly bool $secure,
        private readonly string $sameSite
    ) {
    }

    /**
     * The cookie's name
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * The path the cookie is sent for
     *
     * @return string
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * The domain the cookie is sent for; empty for the host that served the page
     *
     * @return string
     */
    public function getDomain(): string
    {
        return $this->domain;
    }

    /**
     * Whether the cookie is sent over HTTPS only
     *
     * @return bool
     */
    public function isSecure(): bool
    {
        return $this->secure;
    }

    /**
     * The cookie's `SameSite` value
     *
     * @return string
     */
    public function getSameSite(): string
    {
        return $this->sameSite;
    }
}
