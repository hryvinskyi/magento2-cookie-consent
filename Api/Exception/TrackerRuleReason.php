<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why saving or deleting a tracker was refused
 *
 * A save checks, in this order: the pattern's grammar; the storage kind, the origin and the required flag against
 * the stored tracker; whether another tracker of the kind has the pattern; whether the category exists; what a
 * required tracker may not do; the origin, then the confidence; the provider's name, then its address; then the
 * texts one by one in store-id order (store, purpose, retention). A delete checks whether the tracker is required.
 * The first failure is the reason.
 *
 * @api
 */
enum TrackerRuleReason: string
{
    /** The pattern is outside the tracker-pattern grammar; the exception carries the pattern's own reason */
    case PatternInvalid = 'pattern_invalid';

    /** The storage kind differs from the stored one: it never changes */
    case KindChanged = 'kind_changed';

    /** The origin differs from the stored one: it never changes */
    case OriginChanged = 'origin_changed';

    /** The required flag differs from the stored one: it never changes */
    case RequiredChanged = 'required_changed';

    /** Another tracker of the same storage kind has the pattern */
    case PatternTaken = 'pattern_taken';

    /** No category has the code; an inactive category counts as existing */
    case CategoryUnknown = 'category_unknown';

    /**
     * A required tracker's pattern changed, its category is not the essential one, or it is being deleted
     */
    case RequiredLocked = 'required_locked';

    /** The origin is neither "manual", "catalog" nor a code in the category-code grammar */
    case OriginInvalid = 'origin_invalid';

    /**
     * The confidence is outside 0 to 1, present on a "manual" or "catalog" tracker, or missing on any other
     */
    case ConfidenceInvalid = 'confidence_invalid';

    /** The provider's name is longer than 100 characters, holds a control character or is not UTF-8 */
    case ProviderInvalid = 'provider_invalid';

    /** The provider's address is neither empty nor an absolute https address of at most 1024 characters */
    case ProviderUrlInvalid = 'provider_url_invalid';

    /** A text names a store that does not exist */
    case TextStore = 'text_store';

    /**
     * A purpose is longer than 1000 characters after trimming, holds a control character other than a line feed,
     * or is not UTF-8
     */
    case PurposeInvalid = 'purpose_invalid';

    /** A retention is longer than 100 characters after trimming, holds a control character or is not UTF-8 */
    case RetentionInvalid = 'retention_invalid';
}
