<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why saving or deleting a category was refused
 *
 * A save of a new category checks, in this order: the code's grammar, the essential flag, whether the code is
 * taken, the texts, the sort order, the number of active categories. A save of an existing one checks: the code,
 * the essential flag, that the essential category stays active, then the same last three. Texts are checked one
 * by one in store-id order (store, name, description), then whether the default text supplies what no phrase
 * does. A delete checks the essential flag, then whether anything still uses the category. The first failure is
 * the reason.
 *
 * @api
 */
enum CategoryRuleReason: string
{
    /** The code is outside the category-code grammar */
    case CodeInvalid = 'code_invalid';

    /** A new category is marked essential: the one essential category exists by installation */
    case EssentialNew = 'essential_new';

    /** Another category already has the code */
    case CodeTaken = 'code_taken';

    /** The code differs from the stored one: a code never changes */
    case CodeChanged = 'code_changed';

    /** The essential flag differs from the stored one: it never changes */
    case EssentialChanged = 'essential_changed';

    /** The essential category is being made inactive: it is always active */
    case EssentialInactive = 'essential_inactive';

    /** A text names a store that does not exist */
    case TextStore = 'text_store';

    /** A name is longer than 100 characters after trimming, holds a control character or is not UTF-8 */
    case NameInvalid = 'name_invalid';

    /**
     * A description is longer than 1000 characters after trimming, holds a control character other than a line
     * feed, or is not UTF-8
     */
    case DescriptionInvalid = 'description_invalid';

    /** The category has no name phrase, and its default text supplies no name */
    case NameRequired = 'name_required';

    /** The category has no description phrase, and its default text supplies no description */
    case DescriptionRequired = 'description_required';

    /** The sort order is outside 0 to 9999 */
    case SortOrder = 'sort_order';

    /** The save would leave more than 32 active categories, the most a policy holds */
    case TooManyActive = 'too_many_active';

    /** The essential category is being deleted */
    case EssentialDeleted = 'essential_deleted';

    /** Something still refers to the category */
    case InUse = 'in_use';
}
