<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake;

use Hryvinskyi\CookieConsent\Model\Category\StoreIdsInterface;

/**
 * The store ids the test gives
 */
class StoreIdsFake implements StoreIdsInterface
{
    /**
     * @param list<int> $ids
     */
    public function __construct(private readonly array $ids = [0, 1, 2])
    {
    }

    public function all(): array
    {
        return $this->ids;
    }
}
