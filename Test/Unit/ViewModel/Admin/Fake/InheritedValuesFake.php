<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake;

use Hryvinskyi\CookieConsent\Model\Banner\Preview\InheritedValuesInterface;

/**
 * Answers every path as inherited at a website or a store view, the value naming its scope, and notes each call
 */
class InheritedValuesFake implements InheritedValuesInterface
{
    /**
     * @var list<array{0: int, 1: int, 2: list<string>}>
     */
    public array $calls = [];

    public function at(int $websiteId, int $storeId, array $paths): array
    {
        $this->calls[] = [$websiteId, $storeId, $paths];
        if ($websiteId === 0 && $storeId === 0) {
            return [];
        }
        $values = [];
        foreach ($paths as $path) {
            $values[$path] = 'inherited at ' . $websiteId . '/' . $storeId;
        }

        return $values;
    }
}
