<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

/**
 * How many reported names could never be declared and were therefore not stored
 *
 * Only the number is kept, never a name: a name outside the grammar is exactly the text nobody should store.
 */
interface UndeclarableNamesInterface
{
    /**
     * Add to the count, with one write
     *
     * @param int $count above zero
     * @return void
     */
    public function add(int $count): void;

    /**
     * The count so far
     *
     * @return int
     */
    public function total(): int;
}
