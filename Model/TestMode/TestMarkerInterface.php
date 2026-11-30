<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TestMode;

/**
 * Keeps a browser's test marker cookie in step with the test mode parameter of its request
 */
interface TestMarkerInterface
{
    /**
     * Write the marker for `consent_test=1`, remove it for `consent_test=0`; with test mode off, write nothing
     *
     * Never throws: a marker that cannot be written leaves the response as it is.
     *
     * @return void
     */
    public function apply(): void;
}
