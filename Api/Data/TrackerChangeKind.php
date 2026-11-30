<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What happened to a declared tracker since the policy revision was last raised
 *
 * The values are stored in the change journal, so they never change.
 *
 * @api
 */
enum TrackerChangeKind: string
{
    /** The tracker was declared */
    case Added = 'added';

    /** Something a visitor reads of the tracker changed: its pattern, category, provider, or a text */
    case Edited = 'edited';

    /** The tracker was deleted */
    case Removed = 'removed';
}
