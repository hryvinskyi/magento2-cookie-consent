<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Attention;

/**
 * Counts the trackers declared without a person and not reviewed since
 */
interface UnreviewedTrackerCountInterface
{
    /**
     * How many declared trackers are not reviewed, in one query
     *
     * @return int
     */
    public function count(): int;
}
