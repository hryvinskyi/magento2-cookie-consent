<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake;

use Hryvinskyi\CookieConsent\Model\Observation\UndeclarableNamesInterface;

/**
 * Counts in memory, and records every addition
 */
class UndeclarableNamesFake implements UndeclarableNamesInterface
{
    /**
     * @var list<int>
     */
    public array $additions = [];

    public function add(int $count): void
    {
        $this->additions[] = $count;
    }

    public function total(): int
    {
        return array_sum($this->additions);
    }
}
