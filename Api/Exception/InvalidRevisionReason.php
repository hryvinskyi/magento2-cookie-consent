<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why raising the policy revision was refused
 *
 * Checked in this order: the cause, the detail, for a raise from a seen revision whether that revision can have
 * existed, then whether the revision can go any higher. The first failure is the reason, and a refused raise leaves
 * the history as it was.
 *
 * @api
 */
enum InvalidRevisionReason: string
{
    /** The cause is the installation's: only the installation writes the first revision */
    case Cause = 'cause';

    /** The detail is longer than 255 characters after trimming, holds a control character or is not UTF-8 */
    case Detail = 'detail';

    /** The revision is 999 999 999 already, the highest the consent cookie can spell */
    case Exhausted = 'exhausted';

    /** The revision a raise was asked to start from is below 1 or above the current one: it never existed */
    case UnknownRevision = 'unknown_revision';
}
