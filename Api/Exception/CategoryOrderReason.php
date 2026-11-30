<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why a new order of the categories was refused
 *
 * An order names every stored category once, the essential one first. Checked in this order: a code given twice,
 * a code no category has, a category left out, then the essential category's place. The first failure is the
 * reason. The values travel to the browser, so they never change.
 *
 * @api
 */
enum CategoryOrderReason: string
{
    /** A code is given more than once */
    case Duplicate = 'order_duplicate';

    /** A code is given that no stored category has */
    case Unknown = 'order_unknown';

    /** A stored category is left out */
    case Missing = 'order_missing';

    /** The essential category is not first: it always heads the list */
    case EssentialNotFirst = 'order_essential_first';
}
