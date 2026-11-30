<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;

/**
 * The advisors every module contributes, in the order they are asked
 */
interface AdvisorPoolInterface
{
    /**
     * Every advisor that can be asked, keyed by its code, in pool order
     *
     * @return array<string,ObservationAdvisorInterface>
     */
    public function advisors(): array;

    /**
     * Each advisor's attempt limit as it said when the pool was read, keyed by its code, in pool order; 0 for none
     *
     * @return array<string,int>
     */
    public function maxAttempts(): array;
}
