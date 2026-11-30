<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake;

use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\StorefrontInterface;

/**
 * Store views by id, each with a code and one base address; the store views listed as sharing it are reached with
 * the store parameter, the others by the address alone
 */
class StorefrontFake implements StorefrontInterface
{
    /**
     * @param string $base
     * @param array<int,string> $codes
     * @param list<int> $sharing the store views whose addresses do not name them
     */
    public function __construct(
        public string $base = 'https://shop.example/',
        public array $codes = [1 => 'default'],
        public array $sharing = []
    ) {
    }

    public function exists(int $storeId): bool
    {
        return isset($this->codes[$storeId]);
    }

    public function code(int $storeId): string
    {
        return $this->codes[$storeId] ?? '';
    }

    public function secureBase(int $storeId): string
    {
        if (!$this->exists($storeId)) {
            throw new CheckRefusedException(CheckRefusedException::UNKNOWN_STORE);
        }

        return $this->base;
    }

    public function linkBase(int $storeId): string
    {
        return $this->secureBase($storeId);
    }

    public function reach(int $storeId, string $address): string
    {
        if (!in_array($storeId, $this->sharing, true) || !$this->exists($storeId)) {
            return $address;
        }
        $hash = strpos($address, '#');
        $head = $hash === false ? $address : substr($address, 0, $hash);
        $fragment = $hash === false ? null : substr($address, $hash + 1);

        return $head . (str_contains($head, '?') ? '&' : '?') . '___store=' . $this->codes[$storeId]
            . ($fragment === null ? '' : '#' . $fragment);
    }
}
