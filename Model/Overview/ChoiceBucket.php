<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

use Hryvinskyi\CookieConsent\Api\Data\ChoiceBucketInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterface;

/**
 * A bar of the choices chart, refused unless both its days are written YYYY-MM-DD and run forward
 */
class ChoiceBucket implements ChoiceBucketInterface
{
    private const DAY = '/^\d{4}-\d{2}-\d{2}$/D';

    /**
     * @param string $day
     * @param string $lastDay
     * @param ChoiceSplitInterface $split
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly string $day,
        private readonly string $lastDay,
        private readonly ChoiceSplitInterface $split
    ) {
        if (preg_match(self::DAY, $day) !== 1 || preg_match(self::DAY, $lastDay) !== 1) {
            throw new \InvalidArgumentException('The days of a chart bar are written YYYY-MM-DD.');
        }
        if (strcmp($lastDay, $day) < 0) {
            throw new \InvalidArgumentException('A chart bar cannot end before it begins.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getDay(): string
    {
        return $this->day;
    }

    /**
     * @inheritDoc
     */
    public function getLastDay(): string
    {
        return $this->lastDay;
    }

    /**
     * @inheritDoc
     */
    public function getSplit(): ChoiceSplitInterface
    {
        return $this->split;
    }
}
