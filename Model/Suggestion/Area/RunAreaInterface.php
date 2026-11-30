<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Area;

/**
 * The application area the advising run is called in
 *
 * The area is the one the application reports at the moment of the call. A process in an allowed area that
 * emulates the storefront (rendering a store's email, for one) reports the storefront for as long as the emulation
 * lasts.
 */
interface RunAreaInterface
{
    /**
     * The code of the current area; empty when the process set none, as a console command does
     *
     * @return string
     */
    public function code(): string;
}
