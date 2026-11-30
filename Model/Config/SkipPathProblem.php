<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * Why a line of the never-block page list is not a page path
 */
enum SkipPathProblem: string
{
    /** The line does not start with a slash */
    case Start = 'start';

    /** The line holds a query or fragment mark, whitespace or a control character, or is not UTF-8 */
    case Character = 'character';

    /** The line is longer than a page path may be */
    case Length = 'length';
}
