<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * How long a consent record is kept, for the whole installation
 *
 * A record is the proof of a consent, so it must outlive the consent it proves. A consent lives at most as long as
 * the longest lifetime a store view can read, and the retention can never be read as less than that: the floor is
 * that same number of days. So the rule holds by construction, whatever a form, a console command or a deployment
 * file stores, and no save has to compare the two settings. A stored value that is not a whole number within the
 * bounds reads as the default.
 */
interface RecordRetentionInterface
{
    /** The longest a consent can live; a record is never kept for less */
    public const MIN_RETENTION_DAYS = LifetimeRange::MAX_DAYS;
    public const MAX_RETENTION_DAYS = 3650;
    public const DEFAULT_RETENTION_DAYS = 1095;

    /**
     * For how many days a record is kept after the server recorded it, 400 to 3 650
     *
     * @return int
     */
    public function getRetentionDays(): int;
}
