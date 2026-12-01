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
 * The parts a store's page starts, each with its settings slice
 *
 * This is the one answer to which parts are active for a store: the store's script, the settings document's `active`
 * list and its slices all read it, and every other reader of a store's active parts asks it too, so no two readers
 * can disagree about a part.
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
