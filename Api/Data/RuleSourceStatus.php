<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a contributed blocking rule source does on a store view
 *
 * @api
 */
enum RuleSourceStatus: string
{
    /** Its rules hold scripts back until a category is allowed */
    case HeldBack = 'held_back';

    /** Its tags run and get the visitor's choice another way: nothing is held back here */
    case PassedThrough = 'passed_through';

    /** It does nothing on the store view */
    case Off = 'off';

    /**
     * Whether rules hold something back until a category is allowed, so that the category is named
     *
     * @return bool
     */
    public function holdsBack(): bool
    {
        return $this === self::HeldBack;
    }
}
