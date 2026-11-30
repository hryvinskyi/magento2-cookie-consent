<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

/**
 * The cookie names the guard writes whatever the declaration says
 */
interface ExemptNamesInterface
{
    /**
     * Whether the name is one the guard never refuses
     *
     * @param string $name
     * @return bool
     */
    public function covers(string $name): bool;
}
