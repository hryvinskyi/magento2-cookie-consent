<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;

/**
 * The consent of this request's visitor on the current store
 *
 * The consent cookie is read and judged under the store's policy, at the server's time. A browser's privacy signal
 * (the `Sec-GPC: 1` request header) counts only where the store applies it: an undecided visitor who sends it is
 * then allowed the essential category alone. Where the module does not manage consent on the store for this request
 * (see ConsentActivityInterface::isActive()), there is nothing to refuse: the answer is an undecided consent that
 * allows every category of the policy, whatever the cookie says. A test request reads its own consent cookie, so a
 * tester's real choice is neither read nor changed. The answer is kept for the rest of the request.
 *
 * Never call this while rendering a cacheable block: the cached page is the same for every visitor, and anything
 * printed from one visitor's consent is served to the next.
 *
 * @api
 */
interface VisitorConsentInterface
{
    /**
     * The consent cookie's default name
     *
     * The name is a global setting with this value as its default; the server and the storefront script both use
     * the configured one.
     */
    public const COOKIE_NAME = 'hryvinskyi_cookie_consent';

    /**
     * The visitor's consent as it applies now
     *
     * @return ConsentInterface
     * @throws PolicyUnavailableException the store's policy cannot be built
     */
    public function current(): ConsentInterface;
}
