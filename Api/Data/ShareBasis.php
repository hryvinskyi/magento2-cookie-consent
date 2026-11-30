<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What the share of an observed name is a share of
 *
 * Both are estimates scaled by the same browser sample as the sightings, so the share is a ratio of two estimates
 * scaled alike.
 *
 * @api
 */
enum ShareBasis: string
{
    /** Visits were counted the whole period: the share is of every visit of the period */
    case Visits = 'visits';

    /**
     * Visits were not counted the whole period: the share is of the browser sessions that reported anything in the
     * period, each counted on its first report
     */
    case Reports = 'reports';
}
