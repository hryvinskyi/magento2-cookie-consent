<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why a decision or a consent state was refused
 *
 * The four reasons a decision can yield are repeated by the storefront script and pinned by the shared decision
 * vectors: a decision checks the consent id, then the time, then each chosen code in the order given (grammar
 * before membership), and the first failure is the reason.
 *
 * @api
 */
enum InvalidDecisionReason: string
{
    /** The consent id is not a lower-case UUID v4, or an undecided value carries one */
    case InvalidId = 'invalid_id';

    /** The decided time is not ten digits of unix seconds, or an undecided value carries one */
    case InvalidTime = 'invalid_time';

    /** A code is outside the category-code grammar, repeated, or the codes are none or more than 32 */
    case InvalidCode = 'invalid_code';

    /** A chosen code is not one the policy holds */
    case UnknownCode = 'unknown_code';

    /**
     * A consent state's revision is outside 1 to 999 999 999, or an undecided state carries one
     *
     * No decision yields it: a policy with such a revision cannot be built. Only a consent state built
     * directly can be refused for it.
     */
    case InvalidRevision = 'invalid_revision';
}
