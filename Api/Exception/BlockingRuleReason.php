<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why saving a blocking rule was refused
 *
 * A save checks, in this order: the number of patterns, each pattern in its target's grammar, no pattern twice,
 * the target against the stored rule, whether another rule of the target has one of the patterns, whether the
 * category exists, the name, the placeholder title, the provider. The first failure is the reason. A delete is never
 * refused for a reason of its own.
 *
 * @api
 */
enum BlockingRuleReason: string
{
    /** A pattern is outside its target's grammar; the pattern's own reason is the detail */
    case PatternInvalid = 'pattern_invalid';

    /** The target differs from the stored one: a rule's target never changes */
    case TargetChanged = 'target_changed';

    /**
     * Another stored rule of the same target has one of the patterns, compared as the database compares text:
     * without regard to letter case
     */
    case PatternTaken = 'pattern_taken';

    /** No category has the code */
    case CategoryUnknown = 'category_unknown';

    /** The name is longer than 100 characters, holds a control character or is not UTF-8 */
    case LabelInvalid = 'label_invalid';

    /** The rule has no pattern */
    case PatternsEmpty = 'patterns_empty';

    /** The rule has more than 10 patterns */
    case PatternsTooMany = 'patterns_too_many';

    /**
     * The rule has one pattern twice, compared as normalised and as the database compares text: without regard to
     * letter case
     */
    case PatternDuplicate = 'pattern_duplicate';

    /** The placeholder title is longer than 100 characters, holds a control character or is not UTF-8 */
    case PlaceholderTitleInvalid = 'placeholder_title_invalid';

    /** The provider is longer than 100 characters, holds a control character or is not UTF-8 */
    case ProviderInvalid = 'provider_invalid';
}
