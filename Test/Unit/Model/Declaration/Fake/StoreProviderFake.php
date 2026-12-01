<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProviderInterface;

/**
 * Names the store of each store view from a map; a store view it does not know has no name
 */
class StoreProviderFake implements StoreProviderInterface
{
    /**
     * @param array<int, string> $names
     */
    public function __construct(private readonly array $names = [])
    {
    }

    public function name(int $storeId): string
    {
        return $this->names[$storeId] ?? '';
    }

    public function shown(string $provider, int $storeId): string
    {
        return $provider === TrackerInterface::PROVIDER_STORE ? $this->name($storeId) : $provider;
    }

    public function stored(string $provider, int $storeId): string
    {
        return $provider !== '' && $provider === $this->name($storeId) ? TrackerInterface::PROVIDER_STORE : $provider;
    }
}
