<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

/**
 * How an item's endpoint ended for one row of the body
 *
 * Every row of a save body gets one, so a request sent twice answers "already" where the first answered "saved".
 */
enum RowOutcome: string
{
    /** The row's change is stored now */
    case Saved = 'saved';

    /** The row asked for what was already stored: nothing changed */
    case Already = 'already';

    /** The rules refused the row; the outcome's reason says which rule. The other rows still count */
    case Refused = 'refused';
}
