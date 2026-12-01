<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;

/**
 * A fixed list of storefront stores
 */
class StorefrontStoresFake implements StorefrontStoresInterface
{
    /**
     * @param list<int> $ids
     * @param int|null $defaultId the store view the default storefront opens on
     */
    public function __construct(private readonly array $ids = [1], private readonly ?int $defaultId = null)
    {
    }

    public function ids(): array
    {
        return $this->ids;
    }

    public function has(int $storeId): bool
    {
        return in_array($storeId, $this->ids, true);
    }

    public function defaultId(): ?int
    {
        return $this->defaultId;
    }
}
