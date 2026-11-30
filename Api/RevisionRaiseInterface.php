<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;

/**
 * Ask every visitor again, unless that already happened after the revision the caller saw
 *
 * A raise that is safe to repeat: a person presses Save twice, a request is retried, or two people save at the same
 * moment, and every visitor is asked again once. The caller names the revision it saw when it read it, and the
 * raise happens only while that revision is still the current one: it claims the very next number, and two claims
 * of one number cannot both succeed. A number the history handed out to a raise that was rolled back may be claimed:
 * no consent was ever given under it.
 *
 * "Not raised" is not a failure. It means the revision is already past the one the caller saw — the caller's own
 * earlier request, or somebody else, raised it in the meantime — so every visitor is asked again after the
 * caller's view all the same.
 *
 * The cause, the detail and the limit are checked as a plain raise checks them. A raise announces a policy change
 * for every store; a call that writes nothing announces nothing. Inside a caller's transaction the raise lives or
 * dies with that transaction, as a plain raise does.
 *
 * @api
 */
interface RevisionRaiseInterface
{
    /**
     * Raise the revision from the one the caller saw, unless it is already higher
     *
     * @param int $seen the current revision when the caller read it
     * @param RevisionCause $cause any cause but the installation's
     * @param string $detail the category code of an automatic raise, a person's note for a manual one; trimmed
     * @return RevisionRaiseResultInterface the current revision after the call, and whether this call raised it
     * @throws InvalidRevisionException the cause or the detail is refused, the revision seen is below 1 or above
     *     the current one, or the revision cannot go higher
     */
    public function raiseFrom(int $seen, RevisionCause $cause, string $detail = ''): RevisionRaiseResultInterface;
}
