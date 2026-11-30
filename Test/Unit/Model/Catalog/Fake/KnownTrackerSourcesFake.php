<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSourcesInterface;

/**
 * The catalogue pool's answer, given by the test
 */
class KnownTrackerSourcesFake implements KnownTrackerSourcesInterface
{
    /**
     * @param list<KnownTrackerInterface> $entries
     */
    public function __construct(private readonly array $entries = [])
    {
    }

    public function entries(): array
    {
        return $this->entries;
    }
}
