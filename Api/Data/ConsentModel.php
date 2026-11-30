<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How a store treats a visitor who has not decided yet
 *
 * @api
 */
enum ConsentModel: string
{
    /** Nothing beyond the essential category before a decision */
    case OptIn = 'opt_in';

    /** Every category is granted until the visitor refuses */
    case OptOut = 'opt_out';

    /** The banner only informs; every category is granted */
    case Notice = 'notice';

    /**
     * Whether an undecided visitor (without a privacy signal) is granted every category
     *
     * @return bool
     */
    public function grantsBeforeDecision(): bool
    {
        return $this !== self::OptIn;
    }
}
