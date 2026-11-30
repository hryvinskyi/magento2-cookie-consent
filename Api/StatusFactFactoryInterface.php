<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;

/**
 * Creates the facts of the status card, so a contributing module never builds one itself
 *
 * @api
 */
interface StatusFactFactoryInterface
{
    /**
     * A fact
     *
     * @param string $code a lower-case letter, then up to 63 of a-z, 0-9 and _
     * @param string $label worded and translated, not empty
     * @param string $value worded and translated, not empty
     * @return StatusFactInterface
     * @throws \InvalidArgumentException for a code outside its grammar, or an empty label or value
     */
    public function create(string $code, string $label, string $value): StatusFactInterface;
}
