<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What one advising run did
 *
 * @api
 */
interface AdvisingReportInterface
{
    /** Nothing more was due */
    public const STOPPED_DONE = 'done';

    /** The run reached the number of observations it was allowed to look at */
    public const STOPPED_LIMIT = 'limit';

    /** The run's time was up before the next call to an advisor or the next decision */
    public const STOPPED_TIME = 'time';

    /** Another run held the lock; this one asked nobody */
    public const STOPPED_BUSY = 'busy';

    /**
     * How many observations the run looked at: those for which at least one advisor was called
     *
     * @return int
     */
    public function getObservations(): int;

    /**
     * How many suggestions the run stored
     *
     * @return int
     */
    public function getSuggestions(): int;

    /**
     * How many trackers the run declared without a person
     *
     * @return int
     */
    public function getDeclared(): int;

    /**
     * Why the run ended: STOPPED_DONE, STOPPED_LIMIT, STOPPED_TIME or STOPPED_BUSY
     *
     * @return string
     */
    public function getStoppedBy(): string;
}
