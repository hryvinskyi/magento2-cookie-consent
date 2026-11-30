<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What the choice figures of a period are counted against
 *
 * @api
 */
enum ChoiceBasis: string
{
    /**
     * Visits counting ran the whole period: the total is the visits that were asked, and the visits asked without a
     * decision are shown as "No choice"
     */
    case Visits = 'visits';

    /**
     * Visits were not counted the whole period: the total is the decisions with a choice (accept all, own choice,
     * reject all), and there is no "No choice"
     */
    case Decisions = 'decisions';
}
