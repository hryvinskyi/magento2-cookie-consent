<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent;

/**
 * The spelling of a consent id: a lower-case UUID v4, the whole string
 *
 * The one statement of the rule on the server. A consent state refuses an id it does not match; the record
 * repository asks it before any query, so a malformed id never reaches the database; a record asks it for the
 * consent it replaced; the decision parser asks it for both ids a browser sends.
 */
class ConsentIdGrammar
{
    private const UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/';

    /**
     * Whether the string is a lower-case UUID v4
     *
     * @param string $consentId
     * @return bool
     */
    public function isValid(string $consentId): bool
    {
        return preg_match(self::UUID_V4, $consentId) === 1;
    }
}
