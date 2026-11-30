<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Native;

/**
 * How the platform's own cookie restriction cookie is spelled: the name it carries, the key it holds for a store's
 * website, and the path, domain, `Secure` flag and `SameSite` value the platform's storefront script writes it with
 *
 * A difference in any attribute between two writers leaves the browser with two cookies of one name.
 */
interface PlatformCookieInterface
{
    /**
     * The cookie's name
     *
     * @return string
     */
    public function getName(): string;

    /**
     * The website id the cookie's flag is keyed by for the store view
     *
     * @param int $storeId
     * @return int
     */
    public function getWebsiteId(int $storeId): int;

    /**
     * The path the cookie is written for
     *
     * @return string
     */
    public function getPath(): string;

    /**
     * The domain the cookie is written for
     *
     * Empty for the host that served the page, else the cookie domain with a leading dot unless it is an IP address.
     *
     * @return string
     */
    public function getDomain(): string;

    /**
     * Whether the cookie is written for secure connections only
     *
     * @return bool
     */
    public function isSecure(): bool;

    /**
     * The cookie's `SameSite` value
     *
     * @return string
     */
    public function getSameSite(): string;
}
