<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

/**
 * The three cookie names the consent cookie setting stands for, whatever the request
 *
 * The configured name is the visitors' consent cookie. Test mode derives two more from it: the consent cookie of a
 * test request, so a tester's real choice is never touched, and the marker that keeps a browser in test mode.
 */
interface ConsentCookieNamesInterface
{
    /**
     * The consent cookie's configured name; the documented default when the setting holds no usable name
     *
     * @return string
     */
    public function configured(): string;

    /**
     * The consent cookie's name in a test request: the configured name and `_test`
     *
     * @return string
     */
    public function testVariant(): string;

    /**
     * The test marker cookie's name: the configured name and `_test_mode`
     *
     * @return string
     */
    public function marker(): string;
}
