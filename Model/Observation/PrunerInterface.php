<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

/**
 * Removes the observations that have served their purpose
 */
interface PrunerInterface
{
    /**
     * Delete waiting observations not seen for the kept days, and declared ones whose tracker is gone or reviewed
     *
     * @return int how many were deleted
     */
    public function prune(): int;
}
