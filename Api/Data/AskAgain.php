<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * When the visitor behind a record is asked again, as a kind; only `At` carries a time
 *
 * Raising the policy revision asks every visitor again whatever the kind says: that is the page's to word.
 *
 * @api
 */
enum AskAgain: string
{
    /** When the consent expires: the decided time plus the lifetime the snapshot's policy held */
    case At = 'at';

    /** On the visitor's next visit: a withdrawn consent asks again at once */
    case NextVisit = 'next_visit';

    /** Not while the browser sends its privacy signal */
    case WhileSignal = 'while_signal';

    /** The snapshot the record names no longer reads back, so the lifetime it held is not known */
    case Unknown = 'unknown';
}
