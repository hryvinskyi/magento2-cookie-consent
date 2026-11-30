<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What text help can be asked to do
 *
 * Each action has its own availability: an implementation may offer one and switch the other off.
 *
 * @api
 */
enum TextHelpAction: string
{
    /** Propose a purpose for a tracker, and optionally its category, provider, provider page and retention */
    case Suggest = 'suggest';

    /** Write a text in the language of another store view */
    case Translate = 'translate';
}
