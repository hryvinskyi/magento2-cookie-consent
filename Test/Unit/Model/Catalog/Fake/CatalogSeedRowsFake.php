<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\CatalogSeedRowsInterface;

/**
 * Keeps every list of entries it was asked to insert
 */
class CatalogSeedRowsFake implements CatalogSeedRowsInterface
{
    /**
     * @var list<list<KnownTrackerInterface>>
     */
    public array $calls = [];

    public function insertMissing(array $entries): void
    {
        $this->calls[] = $entries;
    }
}
