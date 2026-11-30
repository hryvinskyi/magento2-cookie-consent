<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake;

use Hryvinskyi\CookieConsent\Model\Document\StoreFactsInterface;

/**
 * One store view the test describes; any other id names a deleted one
 */
class StoreFactsFake implements StoreFactsInterface
{
    public function __construct(
        private readonly int $storeId = 1,
        private readonly string $storeName = 'Luma Store',
        private readonly string $viewName = 'English',
        private readonly ?string $locale = 'en_GB'
    ) {
    }

    public function storeName(int $storeId): ?string
    {
        return $storeId === $this->storeId ? $this->storeName : null;
    }

    public function viewName(int $storeId): ?string
    {
        return $storeId === $this->storeId ? $this->viewName : null;
    }

    public function viewLocale(int $storeId): ?string
    {
        return $storeId === $this->storeId ? $this->locale : null;
    }
}
