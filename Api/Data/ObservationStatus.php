<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Where an observation stands in the inbox
 *
 * Only a person moves an observation between the statuses: a waiting one is declared or ignored, an ignored one is
 * restored to waiting. Being seen again never changes a status.
 *
 * @api
 */
enum ObservationStatus: string
{
    /** Seen, and nobody has said what it is yet */
    case Waiting = 'waiting';

    /** A tracker was declared for it */
    case Declared = 'declared';

    /** A person decided it needs no tracker; it is never declared automatically */
    case Ignored = 'ignored';
}
