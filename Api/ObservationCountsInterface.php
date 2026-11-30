<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * How many observations the inbox holds in each status: one indexed count query a call
 *
 * @api
 */
interface ObservationCountsInterface
{
    /**
     * How many observations wait for a decision
     *
     * @return int
     */
    public function waiting(): int;

    /**
     * How many observations are declared and still kept in the inbox
     *
     * @return int
     */
    public function declared(): int;

    /**
     * How many observations are ignored
     *
     * @return int
     */
    public function ignored(): int;
}
