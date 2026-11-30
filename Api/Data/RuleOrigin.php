<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How a stored blocking rule came to be, which the rule's source line says
 *
 * Fixed when the rule is created.
 *
 * @api
 */
enum RuleOrigin: string
{
    /** A merchant added the rule by hand */
    case Hand = 'hand';

    /** A merchant added the rule for a host the storefront reported setting trackers */
    case Observed = 'observed';

    /** The setup wizard added the rule */
    case Setup = 'setup';
}
