<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\Store\StoreViewAddressInterface;

/**
 * Store views by id with their codes: those listed share their website's address and are named with the store
 * parameter, every other address is left as it is
 */
class StoreViewAddressFake implements StoreViewAddressInterface
{
    /**
     * @param array<int, string> $sharing store view id → its code, for the store views that share their address
     */
    public function __construct(public array $sharing = [])
    {
    }

    public function reach(int $storeId, string $address): string
    {
        $code = $this->sharing[$storeId] ?? null;
        if ($code === null) {
            return $address;
        }
        $hash = strpos($address, '#');
        $head = $hash === false ? $address : substr($address, 0, $hash);
        $fragment = $hash === false ? null : substr($address, $hash + 1);

        return $head . (str_contains($head, '?') ? '&' : '?') . self::STORE_PARAM . '=' . $code
            . ($fragment === null ? '' : '#' . $fragment);
    }
}
