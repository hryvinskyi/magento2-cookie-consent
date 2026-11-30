<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\RuleHitReportInterface;

/**
 * Reads the hits of a report: a list of at most 20 texts `"<rule id> <address>"`, or nothing at all
 *
 * The rule id is a positive decimal without a leading zero that fits an unsigned 32-bit column. Exactly one space
 * follows it. The address is everything after that space: at most 512 bytes of valid UTF-8 without a space or a
 * control character, and empty for an inline script, which loads no address. A query string or a fragment is not
 * refused but cut off, so neither reaches storage: either can carry personal data. Anything else makes the whole
 * report malformed — one bad entry, and the browser that sent it is not the storefront's script.
 *
 * @phpstan-type HitEntry array{rule: int, address: string}
 */
class HitEntries
{
    private const MAX_RULE_ID = 4294967295;

    /** A decimal id without a leading zero, one space, then the rest */
    private const ENTRY = '/\A([1-9][0-9]{0,9}) (.*)\z/s';

    /** No space, and no control character */
    private const ADDRESS = '/\A[^\s\p{Cc}]*\z/u';

    /**
     * The entries of the hits; null when the hits are not exactly such a list
     *
     * @param array<mixed> $hits
     * @return list<HitEntry>|null
     */
    public function parse(array $hits): ?array
    {
        if (count($hits) > RuleHitReportInterface::MAX_HITS || !array_is_list($hits)) {
            return null;
        }

        $entries = [];
        foreach ($hits as $hit) {
            $entry = is_string($hit) ? $this->entry($hit) : null;
            if ($entry === null) {
                return null;
            }
            $entries[] = $entry;
        }

        return $entries;
    }

    /**
     * One entry; null when it is not of the form
     *
     * @param string $hit
     * @return HitEntry|null
     */
    private function entry(string $hit): ?array
    {
        if (preg_match(self::ENTRY, $hit, $match) !== 1) {
            return null;
        }
        $ruleId = (int) $match[1];
        $address = $match[2];
        if ($ruleId > self::MAX_RULE_ID
            || strlen($address) > RuleHitReportInterface::MAX_ADDRESS_BYTES
            || preg_match(self::ADDRESS, $address) !== 1
        ) {
            return null;
        }

        return ['rule' => $ruleId, 'address' => substr($address, 0, strcspn($address, '?#'))];
    }
}
