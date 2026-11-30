<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Whether an action of text help can be asked now
 *
 * @api
 */
enum TextHelpAvailability: string
{
    /** It can be asked */
    case Available = 'available';

    /** Nothing is set up to answer it: the screen shows the set-up line and its link instead of the button */
    case NotConfigured = 'not_configured';

    /** It is set up but cannot answer for now; the availability carries the implementation's worded reason */
    case Paused = 'paused';

    /**
     * Whether the action can be asked now
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return $this === self::Available;
    }
}
