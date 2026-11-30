<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\ObservationCountsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRowsInterface;

/**
 * Counts the inbox by status, with no search: one count on the status index a call
 */
class ObservationCounts implements ObservationCountsInterface
{
    /**
     * @param ObservationListRowsInterface $rows
     */
    public function __construct(private readonly ObservationListRowsInterface $rows)
    {
    }

    /**
     * @inheritDoc
     */
    public function waiting(): int
    {
        return $this->rows->count(ObservationStatus::Waiting, '');
    }

    /**
     * @inheritDoc
     */
    public function declared(): int
    {
        return $this->rows->count(ObservationStatus::Declared, '');
    }

    /**
     * @inheritDoc
     */
    public function ignored(): int
    {
        return $this->rows->count(ObservationStatus::Ignored, '');
    }
}
