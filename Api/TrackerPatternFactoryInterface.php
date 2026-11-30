<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;

/**
 * Creates tracker patterns
 *
 * @api
 */
interface TrackerPatternFactoryInterface
{
    /**
     * A tracker pattern
     *
     * @param string $value
     * @return TrackerPatternInterface
     * @throws InvalidPatternException
     */
    public function create(string $value): TrackerPatternInterface;
}
