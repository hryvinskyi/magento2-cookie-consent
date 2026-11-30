<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * Why a waiting observation is left for a person rather than declared without one
 *
 * The cases are listed in the order the suggestion policy asks; the first that applies is the reason. The values
 * are the reason codes a screen is handed to word.
 */
enum WaitReason: string
{
    /** No advisor has proposed anything for the observation */
    case NoSuggestion = 'no_suggestion';

    /** Automatic declaration is switched off */
    case AutoOff = 'auto_off';

    /** Its automatic tracker was undone, or a person ignored it once: only a person declares it */
    case Barred = 'barred';

    /** The proposed category code is not an active category */
    case CategoryUnknown = 'category_unknown';

    /** The proposed category is the essential one, which only a person may declare into */
    case Essential = 'essential';

    /** The proposal's confidence is below the threshold */
    case BelowThreshold = 'below_threshold';

    /** The proposed pattern is not the observed name itself, and the catalogue did not propose it */
    case Wildcard = 'wildcard';

    /** The proposed provider is not one a catalogue knows or a reviewed tracker carries */
    case ProviderUnknown = 'provider_unknown';

    /** The name was seen on fewer distinct days than the minimum */
    case TooFewDays = 'too_few_days';

    /** This run already declared as many trackers as one run may */
    case RunCap = 'run_cap';

    /** Today (UTC) already saw as many trackers declared as one day may */
    case DayCap = 'day_cap';
}
