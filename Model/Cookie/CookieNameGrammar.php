<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

/**
 * What a configured consent cookie name may be
 *
 * One to 64 characters of the cookie-name token alphabet — letters, digits and ``!#$%&'*+-.^_`|~`` — the alphabet
 * the storefront script's settings parser accepts, and not ending in one of the endings test mode adds to it: a
 * name that ended in one could be the test cookie or the test marker of another configured name.
 */
class CookieNameGrammar
{
    public const MAX_LENGTH = 64;

    /** What test mode appends to the configured name for the consent cookie of a test request */
    public const TEST_SUFFIX = '_test';

    /** What test mode appends to the configured name for the cookie that marks a browser as testing */
    public const MARKER_SUFFIX = '_test_mode';

    private const TOKEN = "/^[!#$%&'*+\\-.^_`|~0-9A-Za-z]{1,64}\\z/";

    /**
     * Whether the name is one to 64 characters of the cookie-name token alphabet
     *
     * @param string $name
     * @return bool
     */
    public function isToken(string $name): bool
    {
        return preg_match(self::TOKEN, $name) === 1;
    }

    /**
     * Whether the name ends in an ending test mode appends
     *
     * @param string $name
     * @return bool
     */
    public function hasTestEnding(string $name): bool
    {
        return str_ends_with($name, self::TEST_SUFFIX) || str_ends_with($name, self::MARKER_SUFFIX);
    }

    /**
     * Whether the name may be configured as the consent cookie's
     *
     * @param string $name
     * @return bool
     */
    public function isUsable(string $name): bool
    {
        return $this->isToken($name) && !$this->hasTestEnding($name);
    }
}
