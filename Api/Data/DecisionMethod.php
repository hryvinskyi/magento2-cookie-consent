<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What the visitor did to reach a consent
 *
 * The method is kept as given: a custom choice that happens to equal every category, or none, stays custom.
 *
 * @api
 */
enum DecisionMethod: string
{
    case AcceptAll = 'accept_all';
    case RejectAll = 'reject_all';
    case Custom = 'custom';
    case Withdraw = 'withdraw';

    /** A browser privacy signal applied as a refusal */
    case PrivacySignal = 'gpc';

    /**
     * Whether the method grants every category of the policy, whatever was chosen
     *
     * @return bool
     */
    public function grantsEveryCategory(): bool
    {
        return $this === self::AcceptAll;
    }

    /**
     * Whether the chosen codes count; every other method ignores them
     *
     * @return bool
     */
    public function honoursChoice(): bool
    {
        return $this === self::Custom;
    }

    /**
     * Whether the method answers the banner with a choice: accept all, an own choice or reject all
     *
     * A withdrawal and a privacy signal are decisions too, but no answer to being asked.
     *
     * @return bool
     */
    public function isChoice(): bool
    {
        return match ($this) {
            self::AcceptAll, self::Custom, self::RejectAll => true,
            self::Withdraw, self::PrivacySignal => false,
        };
    }
}
