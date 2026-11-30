<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\PolicyChange;

/**
 * One thing to do, once, after what some stores ask has changed
 *
 * The steps run in the order the pool declares them. A step that throws is logged and the next one still runs, so
 * a step does not rely on an earlier one having succeeded.
 */
interface StepInterface
{
    /**
     * Act on a change of what these stores ask
     *
     * @param list<int> $storeIds never empty
     * @return void
     */
    public function apply(array $storeIds): void;
}
