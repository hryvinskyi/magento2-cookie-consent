<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StoreCoverageInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreCoverage;
use Hryvinskyi\CookieConsent\Model\Text\StoreCoverageFactoryInterface;

/**
 * Builds the real store coverage value, as the container would
 */
class StoreCoverageFactoryFake implements StoreCoverageFactoryInterface
{
    public function create(int $storeId, string $locale, array $missingByPart): StoreCoverageInterface
    {
        return new StoreCoverage($storeId, $locale, $missingByPart);
    }
}
