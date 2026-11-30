<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why a policy or one of its categories was refused
 *
 * @api
 */
enum InvalidPolicyReason: string
{
    /** The revision is outside 1 to 999 999 999: the consent cookie spells it in at most nine digits */
    case InvalidRevision = 'invalid_revision';

    /** The lifetime is not a positive number of seconds */
    case InvalidLifetime = 'invalid_lifetime';

    /** More than 32 categories */
    case TooManyCategories = 'too_many_categories';

    /** A category code is outside the category-code grammar */
    case InvalidCode = 'invalid_code';

    /** Two categories share a code */
    case DuplicateCode = 'duplicate_code';

    /** No category is essential */
    case MissingEssential = 'missing_essential';

    /** More than one category is essential */
    case SeveralEssential = 'several_essential';
}
