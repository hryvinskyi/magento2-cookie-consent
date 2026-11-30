<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

/**
 * Words a moment as a day for the person reading, in their language and the configured time zone
 */
interface DateWordingInterface
{
    /**
     * The day and month, with the year only when it is not this year: "2 November", "2 November 2025"
     *
     * @param int $at unix seconds
     * @return string
     */
    public function day(int $at): string;
}
