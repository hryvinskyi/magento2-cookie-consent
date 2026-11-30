<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake;

use Hryvinskyi\CookieConsent\Model\Config\GateSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Gate\StoreSkipPathsInterface;

/**
 * Whether a store holds back at all, and its never-block pages as absolute paths
 */
class GateFake implements GateSettingsInterface, StoreSkipPathsInterface
{
    /**
     * @param list<string> $skipPaths
     */
    public function __construct(public bool $holdsBack = true, public array $skipPaths = [])
    {
    }

    public function holdsBack(int $storeId): bool
    {
        return $this->holdsBack;
    }

    public function skipPaths(int $storeId): array
    {
        return $this->skipPaths;
    }

    public function forStore(int $storeId): array
    {
        return $this->skipPaths;
    }
}
