<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;

/**
 * Records every announcement and every flush
 */
class PolicyChangeFake implements PolicyChangeInterface
{
    /**
     * @var list<list<int>>
     */
    public array $announced = [];

    /**
     * @var int
     */
    public int $flushes = 0;

    public function announce(array $storeIds = []): void
    {
        $this->announced[] = $storeIds;
    }

    public function flush(): void
    {
        ++$this->flushes;
    }
}
