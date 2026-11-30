<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Request;

/**
 * What this request says about test mode, whether test mode is on or not
 */
interface TestModeRequestInterface
{
    /** The request parameter that enters (`1`) or leaves (`0`) test mode */
    public const PARAM = 'consent_test';

    public const ENTER = '1';
    public const LEAVE = '0';

    /** The test marker cookie's value */
    public const MARKER_VALUE = '1';

    /**
     * Whether the request carries `consent_test=1`
     *
     * @return bool
     */
    public function asksToEnter(): bool;

    /**
     * Whether the request carries `consent_test=0`
     *
     * @return bool
     */
    public function asksToLeave(): bool;

    /**
     * Whether the request carries the test marker cookie
     *
     * @return bool
     */
    public function carriesMarker(): bool;
}
