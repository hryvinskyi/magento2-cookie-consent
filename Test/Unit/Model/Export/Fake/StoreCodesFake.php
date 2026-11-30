<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Hryvinskyi\CookieConsent\Model\Export\StoreCodesInterface;

/**
 * Store view codes by id, as the test gives them; an unknown id is written in digits
 */
class StoreCodesFake implements StoreCodesInterface
{
    /**
     * @param array<int, string> $codes
     */
    public function __construct(private readonly array $codes = [1 => 'default'])
    {
    }

    public function code(int $storeId): string
    {
        return $this->codes[$storeId] ?? (string) $storeId;
    }
}
