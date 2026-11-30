<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;

/**
 * The policy revision: the number every consent is given under
 *
 * A consent applies only while its revision is the current one, so raising the revision asks every visitor
 * again. It is one number for the whole installation: the consent cookie is one per cookie domain, and store views
 * that share a domain must agree on it.
 *
 * The revisions form an append-only history whose numbers the database hands out. A raise inside a caller's
 * transaction lives or dies with that transaction; a number handed out and rolled back is not handed out again,
 * so the sequence may have gaps. Only this is promised: a raise returns a number higher than any before it.
 *
 * @api
 */
interface PolicyRevisionInterface
{
    /**
     * The revision every consent is checked against; 1 on a fresh installation
     *
     * @return int
     */
    public function current(): int;

    /**
     * Ask every visitor again
     *
     * @param RevisionCause $cause any cause but the installation's
     * @param string $detail the category code of an automatic raise, a person's note for a manual one; trimmed
     * @return int the new revision
     * @throws InvalidRevisionException
     */
    public function raise(RevisionCause $cause, string $detail = ''): int;
}
