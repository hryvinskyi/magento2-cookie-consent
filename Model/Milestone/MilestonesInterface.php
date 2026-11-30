<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Milestone;

/**
 * Moments the module remembers for the installation, each under a code: when something was switched on, say
 *
 * Each user owns the codes it records and reads; a code is a lower-case letter, then lower-case letters, digits or
 * underscores, at most 64 in all.
 */
interface MilestonesInterface
{
    /**
     * Remember a moment under the code, replacing what was there
     *
     * @param string $code
     * @param int $at unix seconds
     * @return void
     * @throws \InvalidArgumentException for a code outside its grammar or a negative time
     */
    public function record(string $code, int $at): void;

    /**
     * Forget the moment under the code; forgetting one that is not there does nothing
     *
     * @param string $code
     * @return void
     * @throws \InvalidArgumentException for a code outside its grammar
     */
    public function clear(string $code): void;

    /**
     * The moment under the code, in unix seconds; null when none is, or what is stored is not a moment
     *
     * @param string $code
     * @return int|null
     * @throws \InvalidArgumentException for a code outside its grammar
     */
    public function get(string $code): ?int;
}
