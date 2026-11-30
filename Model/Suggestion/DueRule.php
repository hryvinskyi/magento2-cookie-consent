<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * Whether an advisor is due for an observation
 *
 * It is while it has stored no suggestion for the observation, has attempts left — or has no limit — and was not
 * asked about it today (UTC). An advisor that was never asked is due. The query that picks the observations of a
 * run (DueObservationsInterface) selects by the same rule.
 *
 * @phpstan-import-type AskedRow from SuggestionRowsInterface
 */
class DueRule
{
    /**
     * Whether the advisor is due, given what its row says
     *
     * @param AskedRow|null $asked the advisor's row for the observation; null when it was never asked
     * @param int $maxAttempts the advisor's limit; 0 for none
     * @param string $today the UTC day, YYYY-MM-DD
     * @return bool
     */
    public function isDue(?array $asked, int $maxAttempts, string $today): bool
    {
        if ($asked === null) {
            return true;
        }
        if ($asked['has_suggestion']) {
            return false;
        }
        if ($maxAttempts > 0 && $asked['attempts'] >= $maxAttempts) {
            return false;
        }

        return $asked['last_asked_on'] === null || strcmp($asked['last_asked_on'], $today) < 0;
    }
}
