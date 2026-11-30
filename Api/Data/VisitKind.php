<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What the consent in force was when a visit began
 *
 * A visit is one browser session. Its kind is read once, on the session's first page view, as soon as the consent
 * of that page view is known; a decision made later in the session does not change it.
 *
 * @api
 */
enum VisitKind: string
{
    /** No decision was in force, so the visitor was asked on the visit's first page */
    case Asked = 'asked';

    /** The consent in force came from the browser's privacy signal, applied on this visit or an earlier one */
    case Signal = 'signal';

    /** A decision the visitor made on an earlier visit was in force */
    case Returning = 'returning';
}
