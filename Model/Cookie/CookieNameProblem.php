<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

/**
 * Why a name cannot be configured as the consent cookie's
 */
enum CookieNameProblem: string
{
    /** Not one to 64 characters of the cookie-name token alphabet */
    case Malformed = 'malformed';

    /** Ends in an ending test mode appends to the configured name */
    case TestEnding = 'test_ending';

    /** The session cookie's name: the consent cookie would replace the session */
    case SessionCookie = 'session_cookie';

    /** A name a cookie the platform requires is declared under */
    case PlatformCookie = 'platform_cookie';
}
