<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * What the server makes of a cookie or storage name a check saw
 *
 * The agent in the browser never classifies: it lists names, and the server decides.
 */
enum NameClass: string
{
    /** One of the check agent's own keys: never part of a result */
    case Own = 'own';

    /** A declared tracker of the essential category, or one of the module's consent cookies */
    case Necessary = 'necessary';

    /** A declared tracker of any other category */
    case Optional = 'optional';

    /** A name no tracker declares: optional, and marked as not declared */
    case Undeclared = 'undeclared';

    /**
     * Whether a name of this class must not be set without consent
     *
     * @return bool
     */
    public function needsConsent(): bool
    {
        return $this === self::Optional || $this === self::Undeclared;
    }
}
