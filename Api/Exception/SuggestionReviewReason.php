<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why a person's act on a suggestion was refused
 *
 * @api
 */
enum SuggestionReviewReason: string
{
    /** The observation has no stored suggestion of that advisor */
    case NoSuggestion = 'no_suggestion';

    /** The observation is not waiting: it was declared, ignored, or changed by someone else meanwhile */
    case NotWaiting = 'not_waiting';

    /** The tracker was reviewed by a person: only a tracker not reviewed yet can be undone */
    case Reviewed = 'reviewed';

    /** No declared observation names the tracker, so there is nothing to put back */
    case NoObservation = 'no_observation';
}
