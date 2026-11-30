<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Api\ObservationCountsInterface;

/**
 * The number beside the Observed tab of the module navigation: how many observed names wait for a decision
 *
 * One indexed count, read on every consent admin page.
 */
class ObservedCount implements NavigationCountInterface
{
    /**
     * @param ObservationCountsInterface $counts
     */
    public function __construct(private readonly ObservationCountsInterface $counts)
    {
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return $this->counts->waiting();
    }
}
