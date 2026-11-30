<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Purge\Fake;

use Hryvinskyi\CookieConsent\Model\Config\RecordRetentionInterface;

/**
 * A retention the test sets, and how often it was read
 */
class RetentionFake implements RecordRetentionInterface
{
    /**
     * @var int
     */
    public int $reads = 0;

    public function __construct(public int $days = self::DEFAULT_RETENTION_DAYS)
    {
    }

    public function getRetentionDays(): int
    {
        $this->reads++;

        return $this->days;
    }
}
