<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Plugin\Fake;

use Hryvinskyi\CookieConsent\Model\TestMode\TestMarkerInterface;

/**
 * Counts how often the marker was applied
 */
class TestMarkerFake implements TestMarkerInterface
{
    /**
     * @var int
     */
    public int $applied = 0;

    public function apply(): void
    {
        ++$this->applied;
    }
}
