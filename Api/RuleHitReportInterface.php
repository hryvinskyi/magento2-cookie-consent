<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Takes a visitor's browser's report of which of the merchant's stored blocking rules held something back on its
 * pages
 *
 * A browser in the sample reports each rule at most once per session: a hit is one rule in one sampled session. Each
 * hit is the text `"<rule id> <address>"` — the rule's id in decimal, one space, then the address the held-back
 * element would load, at most 512 bytes; empty for an inline script, which loads no address. A query string or a
 * fragment is cut off the address before anything is kept, because either can carry personal data. The path is the
 * page's pathname; one that is not a bare path of at most 255 bytes is kept as no page. `first` marks the session's
 * first hit report, the basis a hit's share falls back to when visits are not counted.
 *
 * The caller is anonymous, so what it says is a claim, and every count it raises is an estimate weighed by the
 * browser sample when the report arrives. An id that names no stored rule is dropped without a word: rules are
 * deleted while cached pages still carry their ids. Nothing the caller sent is logged or echoed.
 *
 * The answer is `true` whenever the report was taken or deliberately ignored — also where consent is not managed on
 * the store, no session reports, or the request is a test request: the browser need not know. A refusal is a web API
 * error, and nothing after it happens:
 * - 400 — the hits are not a list of at most 20 texts of that form; the message names no value;
 * - 429 — this caller, or the store as a whole, sent too many hit reports in the last minute.
 *
 * @api
 */
interface RuleHitReportInterface
{
    /** The most hits one report may carry */
    public const MAX_HITS = 20;

    /** The longest address a hit may carry, in bytes, before its query string and fragment are cut off */
    public const MAX_ADDRESS_BYTES = 512;

    /**
     * Report which stored rules held something back in the browser's session
     *
     * @param string[] $hits at most 20, each `"<rule id> <address>"`
     * @param string $path the pathname of the page the elements were held back on
     * @param bool $first whether this is the first hit report of the browser's session
     * @return bool
     * @throws \Magento\Framework\Webapi\Exception
     */
    public function report(array $hits, string $path, bool $first = false): bool;
}
