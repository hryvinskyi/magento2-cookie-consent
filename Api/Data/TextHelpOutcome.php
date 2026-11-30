<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How one request for text help ended: answered, or the reason it was not
 *
 * @api
 */
enum TextHelpOutcome: string
{
    /** It answered; the result carries the texts */
    case Answered = 'answered';

    /** Nothing is set up to answer */
    case NotConfigured = 'not_configured';

    /** It is set up but cannot answer for now, such as a limit reached or the action switched off */
    case Paused = 'paused';

    /** It was asked and gave no answer in time */
    case NoAnswer = 'no_answer';

    /** It was asked too often; asking again later may work */
    case SlowDown = 'slow_down';

    /** It refused to answer, such as a key that is not accepted */
    case Refused = 'refused';

    /** It answered with something that cannot be used, such as an empty text once cleaned */
    case Unusable = 'unusable';

    /** The request failed for any other reason */
    case Failed = 'failed';

    /**
     * Whether the result carries texts
     *
     * @return bool
     */
    public function isAnswered(): bool
    {
        return $this === self::Answered;
    }
}
