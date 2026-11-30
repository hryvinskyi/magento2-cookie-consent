<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a raise from a seen revision did: the revision it left, and whether it was this call that raised it
 *
 * Immutable. The revision is at least 1.
 *
 * @api
 */
interface RevisionRaiseResultInterface
{
    /**
     * The current revision after the call
     *
     * @return int
     */
    public function getRevision(): int;

    /**
     * Whether this call raised the revision; false when it was already past the revision the caller saw
     *
     * @return bool
     */
    public function isRaised(): bool;
}
