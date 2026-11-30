<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document;

/**
 * Words times for one reader: in the reader's language and time zone
 */
interface TimeFormatterInterface
{
    /**
     * The day and the time to the second, such as `13 November 2026, 20:41:55`
     *
     * @param int $at unix seconds
     * @return string
     */
    public function dateTime(int $at): string;

    /**
     * The day, such as `13 November 2026`
     *
     * @param int $at unix seconds
     * @return string
     */
    public function date(int $at): string;

    /**
     * The reader's offset from UTC at that moment, such as `UTC+1`, `UTC-3:30` or `UTC`
     *
     * @param int $at unix seconds
     * @return string
     */
    public function offset(int $at): string;
}
