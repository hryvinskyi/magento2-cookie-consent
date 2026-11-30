<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How urgent a thing that needs attention is
 *
 * @api
 */
enum AttentionSeverity: string
{
    /** Visitors are affected now: something breaks the consent they gave */
    case Error = 'error';

    /** The setup is incomplete or out of date */
    case Warning = 'warning';

    /** Worth knowing; nothing is wrong yet */
    case Info = 'info';

    /**
     * The place of the severity in the list: errors first, then warnings, then the rest
     *
     * @return int
     */
    public function rank(): int
    {
        return match ($this) {
            self::Error => 0,
            self::Warning => 1,
            self::Info => 2,
        };
    }
}
