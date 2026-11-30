<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * How an attribute of a start tag was written
 */
enum AttributeQuote: string
{
    /** `name="value"` */
    case Double = 'double';

    /** `name='value'` */
    case Single = 'single';

    /** `name=value`, and `name=` directly before the end of the tag, whose value is empty */
    case Unquoted = 'unquoted';

    /** `name` alone: the value is empty */
    case Absent = 'absent';
}
