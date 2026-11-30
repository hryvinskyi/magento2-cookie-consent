<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why a person's act on an observation was refused
 *
 * An act first checks the status the observation must start from, then, when it declares a tracker, whether the
 * pattern matches the observed name. A pattern outside the grammar is refused by the tracker rules, with their own
 * reason.
 *
 * @api
 */
enum ObservationRuleReason: string
{
    /** The observation is not in the status the act starts from */
    case Status = 'status';

    /** The pattern does not match the observed name */
    case PatternMismatch = 'pattern_mismatch';
}
