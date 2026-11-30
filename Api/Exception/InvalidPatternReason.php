<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why a tracker pattern, a rule pattern or a declaration built on one was refused
 *
 * The storefront script refuses the same patterns for the same reasons; the shared pattern and rule vectors pin
 * both. A pattern's characters are checked before its length, so a value with a character outside the alphabet is
 * refused for the character whatever its length in bytes or in characters.
 *
 * @api
 */
enum InvalidPatternReason: string
{
    /** The value is empty */
    case Empty = 'empty';

    /** An inline fragment is shorter than four characters */
    case TooShort = 'too_short';

    /** A tracker pattern is longer than 128 characters, or an inline fragment longer than 256 */
    case TooLong = 'too_long';

    /** A character outside the pattern's alphabet */
    case Character = 'character';

    /** A tracker pattern holds more than three wildcards, or two in a row */
    case Wildcards = 'wildcards';

    /** The host of an address pattern is outside the host grammar or longer than 253 characters */
    case Host = 'host';

    /** The path of an address pattern is outside the path grammar or longer than 200 characters */
    case Path = 'path';

    /** A declared tracker, a blocking rule or a rule match names a code outside the category-code grammar */
    case CategoryCode = 'category_code';
}
