<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How a person's declaration of one observation ended
 *
 * Every refusal left everything as it was: no tracker, no rule, the observation as it stood.
 *
 * @api
 */
enum DeclareResult: string
{
    /** The tracker was created and the observation is declared as it */
    case Declared = 'declared';

    /** A declared tracker already gave the observed name: nothing was created, and the observation is gone */
    case AlreadyDeclared = 'already_declared';

    /** No observation has the id: another person's act or the nightly prune removed it */
    case Gone = 'gone';

    /** The observation no longer waits: another person decided it first */
    case NotWaiting = 'not_waiting';

    /** The pattern does not match the observed name */
    case PatternMismatch = 'pattern_mismatch';

    /** The tracker rules refused the tracker; the outcome's detail is their reason */
    case TrackerRefused = 'tracker_refused';

    /** The blocking rule rules refused the rule for the host; the outcome's detail is their reason */
    case RuleRefused = 'rule_refused';

    /** It could not be stored; reported for one observation of several, the others carried on */
    case Failed = 'failed';
}
