<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records\Fake;

use Hryvinskyi\CookieConsent\Api\RecordKeepingInterface;

/**
 * How records are kept, as given: the days, the address mode of each store view and of every store view, the user agent
 */
class RecordKeepingFake implements RecordKeepingInterface
{
    /**
     * @param array<int, string> $modes the address mode by store view id
     */
    public function __construct(
        private readonly int $days = 730,
        private readonly array $modes = [],
        private readonly ?string $everyMode = null,
        private readonly bool $userAgent = true
    ) {
    }

    public function getRetentionDays(): int
    {
        return $this->days;
    }

    public function getAddressMode(?int $storeId): ?string
    {
        return $storeId === null ? $this->everyMode : ($this->modes[$storeId] ?? $this->everyMode);
    }

    public function keepsUserAgent(): bool
    {
        return $this->userAgent;
    }
}
