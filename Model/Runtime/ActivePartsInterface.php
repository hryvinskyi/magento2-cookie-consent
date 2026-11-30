<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;

/**
 * The parts a store's page carries, each with its settings slice
 *
 * The script and the settings document both read this one answer, so a part is either in both or in neither.
 */
interface ActivePartsInterface
{
    /**
     * The active parts in pool order, keyed by code, each with a slice that is plain JSON data
     *
     * A part whose isActive() or config() throws, or whose slice is not plain JSON data, is left out and logged.
     *
     * @param int $storeId
     * @return array<string, array{part: RuntimePartInterface, slice: array<array-key, mixed>}>
     */
    public function forStore(int $storeId): array;
}
