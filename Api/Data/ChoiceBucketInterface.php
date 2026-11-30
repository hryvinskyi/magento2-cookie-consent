<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One bar of the choices chart: a day, or an ISO week (Monday to Sunday, UTC) cut to the period
 *
 * A week the period starts or ends inside is a bucket of its own, holding only the period's days of it.
 *
 * @api
 */
interface ChoiceBucketInterface
{
    /**
     * The bucket's first day inside the period, YYYY-MM-DD, by which the bar is labelled
     *
     * @return string
     */
    public function getDay(): string;

    /**
     * The bucket's last day inside the period, YYYY-MM-DD; the first day again for a bucket of one day
     *
     * @return string
     */
    public function getLastDay(): string;

    /**
     * How the bucket's visitors chose
     *
     * @return ChoiceSplitInterface
     */
    public function getSplit(): ChoiceSplitInterface;
}
