<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;

/**
 * Creates the answer of a raise from a seen revision
 *
 * @api
 */
interface RevisionRaiseResultFactoryInterface
{
    /**
     * The answer for this revision
     *
     * @param int $revision the current revision after the call, at least 1
     * @param bool $raised whether the call raised it
     * @return RevisionRaiseResultInterface
     * @throws \InvalidArgumentException the revision is below 1
     */
    public function create(int $revision, bool $raised): RevisionRaiseResultInterface;
}
