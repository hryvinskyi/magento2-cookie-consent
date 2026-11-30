<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

/**
 * How many browser sessions one report stands for, from the share of sessions that report
 *
 * Every count browsers report — visits, observed names, the sessions that reported anything — is weighed by this one
 * rule at the moment the server takes the report, so counts read side by side are scaled alike. The caller never
 * says what its report weighs.
 */
class SampleWeight
{
    /**
     * The sessions one report stands for: `round(1 / sample)`, at least one
     *
     * A sample of 0 or less means no session should report; a report that arrives anyway stands for itself.
     *
     * @param float $sample the share of sessions that report, from 0 to 1
     * @return int 1 or more
     */
    public function weight(float $sample): int
    {
        return $sample > 0.0 ? max(1, (int) round(1 / $sample)) : 1;
    }
}
