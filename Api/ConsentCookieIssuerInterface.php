<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Sets the consent cookie again from the server, so that it lives its whole lifetime
 *
 * A browser may cut the life of a cookie a script wrote, but keeps one the server set for as long as the server
 * said. The cookie is set only when the request's own consent cookie already holds this very consent — it decodes
 * to a decided state with the same id — so setting it can only extend that cookie's life: a late answer for an
 * old decision never replaces a newer one the visitor made since. The value is the server's own spelling of the
 * state it was handed, never text a client sent. The cookie expires at the decided time plus the lifetime, the
 * same moment whenever it is set; once that moment has passed nothing is set. It is readable by the storefront
 * script (not HttpOnly), and its name, path, domain, `Secure` flag and `SameSite` value are the ones the
 * storefront script writes it with.
 *
 * @api
 */
interface ConsentCookieIssuerInterface
{
    /**
     * Set the cookie to the state, if the request's cookie holds the same consent; whether it was set
     *
     * @param int $storeId
     * @param \Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface $state a decided state the server made itself
     * @param int $lifetime how long the consent applies, in seconds, under the policy it was decided under
     * @return bool
     */
    public function reissue(
        int $storeId,
        \Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface $state,
        int $lifetime
    ): bool;
}
