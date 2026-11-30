<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a declaration did about the host that wrote the observed name
 *
 * @api
 */
enum HoldBackResult: string
{
    /** Nothing: not asked, the name has no host, or the declaration did not happen */
    case None = 'none';

    /** A script rule for the host was created, waiting for the tracker's category */
    case Created = 'created';

    /** A stored rule already has the host, or an active one already holds back scripts from it: none was created */
    case Existing = 'existing';
}
