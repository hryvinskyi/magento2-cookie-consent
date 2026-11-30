<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How one call to an advisor ended
 *
 * The advising run must tell the last two apart: only a real try spends one of the attempts an advisor has for an
 * observation, and an advisor that did not try is not asked again in the same run.
 *
 * @api
 */
enum AdviceOutcome: string
{
    /** It proposes a tracker; the advice carries the suggestion */
    case Suggested = 'suggested';

    /** It tried and has no proposal; the attempt counts */
    case Nothing = 'nothing';

    /** It did not try: switched off, not configured, over a limit of its own; no attempt counts */
    case Unavailable = 'unavailable';
}
