<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake;

use Hryvinskyi\CookieConsent\Model\Config\GateSettingsInterface;

/**
 * The blocking switch and the never-block lines it was given, for every store, with the stores each was asked for
 */
class HoldBackSettingsFake implements GateSettingsInterface
{
    /**
     * Each read: the method and the store it was asked for
     *
     * @var list<array{0: string, 1: int}>
     */
    public array $reads = [];

    /**
     * @param bool $holdsBack
     * @param list<string> $lines
     */
    public function __construct(public bool $holdsBack = true, public array $lines = [])
    {
    }

    public function holdsBack(int $storeId): bool
    {
        $this->reads[] = ['holdsBack', $storeId];

        return $this->holdsBack;
    }

    public function skipPaths(int $storeId): array
    {
        $this->reads[] = ['skipPaths', $storeId];

        return $this->lines;
    }
}
