<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * When a policy revision was written to the history
 *
 * The one published read of a revision's date. Every read goes to the history; nothing is kept in memory.
 *
 * @api
 */
interface RevisionDateInterface
{
    /**
     * When this revision was written, in UTC
     *
     * @param int $revision
     * @return \DateTimeImmutable|null null for a number the history holds no row for: a gap left by a raise that
     *     was rolled back or refused, or any revision of an installation whose history is still empty
     */
    public function raisedAt(int $revision): ?\DateTimeImmutable;
}
