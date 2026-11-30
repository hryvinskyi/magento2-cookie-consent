<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\RuleActivityInterface;

/**
 * When a stored blocking rule is called stale: it probably no longer matches what the storefront loads
 *
 * The rule is on, was stored more than {@see RuleActivityInterface::STALE_DAYS} days ago — a rule stored exactly
 * that long ago is not yet — held nothing back in those last days, and hit reports did arrive in them. Without any
 * report the store may simply not report (no session in the sample, nothing held back anywhere), so silence alone
 * calls no rule stale; and a rule stored too recently has not had the time to match.
 */
class StaleRule
{
    private const SECONDS_PER_DAY = 86400;

    /**
     * Whether the rule is stale
     *
     * @param bool $active whether the rule is on
     * @param int|null $createdAt when the rule was stored, in unix seconds; null when not known
     * @param int $now the current time, in unix seconds
     * @param int $hits its hits over the last STALE_DAYS UTC days
     * @param int $reports the hit reports of every store view over those days
     * @return bool
     */
    public function isStale(bool $active, ?int $createdAt, int $now, int $hits, int $reports): bool
    {
        return $active
            && $createdAt !== null
            && $now - $createdAt > RuleActivityInterface::STALE_DAYS * self::SECONDS_PER_DAY
            && $hits <= 0
            && $reports > 0;
    }
}
