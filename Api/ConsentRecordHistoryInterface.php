<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;

/**
 * The history of a consent id: the records that replaced one another, as each browser said
 *
 * Back from a record, the record its replaced consent names; forward, the earliest record that names it as the one
 * it replaces. The browser's word is never checked, so two records may claim the same predecessor: only the earlier
 * claimant is followed. A cycle of forged ids stops at the first id seen twice.
 *
 * @api
 */
interface ConsentRecordHistoryInterface
{
    /** The most records followed back, and the most followed forward, from the record asked for */
    public const EACH_WAY = 50;

    /**
     * The records of the consent id's history, oldest first, the record asked for included
     *
     * Upper case is lowered first; an id that is then not a lower-case UUID v4, or names no record, has an empty
     * history. A test-mode record is answered like any other.
     *
     * @param string $consentId
     * @return list<ConsentRecordInterface>
     */
    public function chainOf(string $consentId): array;
}
