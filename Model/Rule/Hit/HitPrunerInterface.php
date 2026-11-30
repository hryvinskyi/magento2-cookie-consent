<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

/**
 * Deletes, in bounded batches, the rule hit counts no reader looks at any more
 */
interface HitPrunerInterface
{
    /**
     * Delete what is past keeping
     *
     * @return int how many rows were deleted
     */
    public function prune(): int;
}
