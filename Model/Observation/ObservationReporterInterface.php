<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * Records names seen on the storefront that no declared tracker matches
 *
 * Internal on purpose: the evidence is chosen by the caller, so only code of this module that knows who saw the
 * name may call it — the server's own guard with server evidence, an anonymous endpoint always with browser
 * evidence. No published contract lets a caller choose it.
 *
 * A report never throws and never creates a tracker. It costs no query when every name it carries is matched or
 * was already counted today with evidence that cannot rise; it writes nothing while the caller holds an open
 * transaction.
 */
interface ObservationReporterInterface
{
    /**
     * Note that these names were seen on a store and no tracker declares them
     *
     * Nothing is recorded while collecting names is switched off for the store.
     *
     * @param int $storeId the store the names were seen on
     * @param list<string> $names at most 50 are looked at
     * @param StorageKind $kind
     * @param Evidence $evidence
     * @param string $path the page path; kept only when it is a pathname
     * @param string $initiator the host of the script that wrote the names; kept only when it is one host
     * @return void
     */
    public function report(
        int $storeId,
        array $names,
        StorageKind $kind,
        Evidence $evidence,
        string $path = '',
        string $initiator = ''
    ): void;
}
