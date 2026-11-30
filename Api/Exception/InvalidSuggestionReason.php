<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why a suggestion could not be created
 *
 * Checked in this order, and the first failure is the reason: the advisor's code, the category code, the pattern's
 * grammar, whether the pattern matches the observed name, the confidence, the provider, the provider's address, the
 * purpose, the retention. A text is refused as it is given: nothing is trimmed, cut or stripped to make it fit.
 *
 * @api
 */
enum InvalidSuggestionReason: string
{
    /** The advisor's code is outside the category-code grammar */
    case AdvisorInvalid = 'advisor_invalid';

    /** The category code is outside the category-code grammar */
    case CategoryCodeInvalid = 'category_code_invalid';

    /** The pattern is outside the tracker-pattern grammar; the exception carries the pattern's own reason */
    case PatternInvalid = 'pattern_invalid';

    /** The pattern does not match the observed name */
    case PatternMismatch = 'pattern_mismatch';

    /** The confidence is not a finite number from 0 to 1 */
    case ConfidenceInvalid = 'confidence_invalid';

    /**
     * The provider is longer than 100 characters, is not UTF-8, or holds `<`, `>` or a control character
     */
    case ProviderInvalid = 'provider_invalid';

    /** The provider's address is neither empty nor an absolute https address of at most 1024 characters */
    case ProviderUrlInvalid = 'provider_url_invalid';

    /**
     * The purpose is longer than 1000 characters, is not UTF-8, or holds `<`, `>` or a control character other
     * than a line feed
     */
    case PurposeInvalid = 'purpose_invalid';

    /**
     * The retention is longer than 100 characters, is not UTF-8, or holds `<`, `>` or a control character
     */
    case RetentionInvalid = 'retention_invalid';
}
