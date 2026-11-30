<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Takes a visitor's browser's report of storage names in the page that no declared tracker matches
 *
 * The caller is anonymous, so what it says is a claim: every name it reports is recorded as seen by a browser,
 * never as anything stronger, and no argument, header or setting changes that. Only names reach the inbox, judged
 * by the inbox's own rules; a page path that is not a bare pathname and an initiator that is not one host are
 * dropped, not refused. Nothing the caller sent is logged or echoed.
 *
 * A browser may also say in which consent state it found the names — `before` a choice, after a decision that
 * `refused` every optional category, or after one that `allowed` one — and whether this is the first report of its
 * session. Both only feed the counts of how widely a name is seen; a state the server does not know reads as unknown,
 * and a caller that sends neither, as an older script does, is counted under the unknown state.
 *
 * The answer is `true` whenever the report was taken or deliberately ignored — also where consent is not managed
 * on the store or the inbox takes no sightings: the browser need not know. A refusal is a web API error:
 * - 400 — the storage is not a storage kind, or the names are not a list of at most 50 texts; the message names
 *   the field, never its value;
 * - 429 — this caller, or the store as a whole, sent too many reports in the last minute.
 * Nothing after a refusal happens.
 *
 * @api
 */
interface ObservationReportInterface
{
    /** The most names one report may carry */
    public const MAX_NAMES = 50;

    /**
     * Report storage names a browser found that no declared tracker matches
     *
     * @param string[] $names the names, at most 50
     * @param string $storage the storage kind the names were found in, such as `cookie` or `local_storage`
     * @param string $path the pathname of the page they were found on
     * @param string $initiator the host of the script that wrote them, when the browser knows it
     * @param string $state the consent in force when the browser found them: `before`, `refused` or `allowed`;
     *                      empty when the browser does not say
     * @param bool $first whether this is the first report of the browser's session
     * @return bool
     * @throws \Magento\Framework\Webapi\Exception
     */
    public function report(
        array $names,
        string $storage,
        string $path,
        string $initiator = '',
        string $state = '',
        bool $first = false
    ): bool;
}
