<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Model\Record\History\RecordChain;
use Hryvinskyi\CookieConsent\Model\Record\History\RecordChainFactoryInterface;

/**
 * Walks the history of a consent id from its record to both sides, within the bounds its caller gives
 *
 * Back: the record the current one names as the consent it replaced. Forward: the earliest record that names the
 * current one — two records may claim the same predecessor, since the browser's word is never checked, and the later
 * claimant is not followed. A consent id seen once already ends that side of the walk, so a cycle of forged ids
 * stops at the first repeat. The walk goes back first, then forward; each side stops at the history's end, at the
 * bound of records each way, or at the bound of records in all, the record asked for included. A walk stopped by a
 * bound while the history went on says it was cut. The one walk the history and the erasure share, so both always
 * see the same chain.
 *
 * @phpstan-import-type RecordLink from RecordChainRowsInterface
 */
class RecordChainWalker
{
    /**
     * @param RecordChainRowsInterface $rows
     * @param RecordChainFactoryInterface $chains
     */
    public function __construct(
        private readonly RecordChainRowsInterface $rows,
        private readonly RecordChainFactoryInterface $chains
    ) {
    }

    /**
     * The chain of the consent id's record; empty when it names no record
     *
     * @param string $consentId a lower-case UUID v4
     * @param int $eachWay the most records followed back, and the most followed forward
     * @param int $inAll the most records in the chain, the record asked for included
     * @param bool $lock whether every read locks what it finds, or the gap where it would be
     * @return RecordChain
     */
    public function walk(string $consentId, int $eachWay, int $inAll, bool $lock = false): RecordChain
    {
        $start = $this->rows->link($consentId, $lock);
        if ($start === null) {
            return $this->chains->create([], false);
        }

        $seen = [$start['consent_id'] => true];
        $earlier = [];
        $cut = false;
        $current = $start;
        while (($previous = $this->previous($current, $seen, $lock)) !== null) {
            if (count($earlier) >= $eachWay || 1 + count($earlier) >= $inAll) {
                $cut = true;
                break;
            }
            $seen[$previous['consent_id']] = true;
            $earlier[] = $previous['record_id'];
            $current = $previous;
        }

        $later = [];
        $current = $start;
        while (($next = $this->next($current, $seen, $lock)) !== null) {
            if (count($later) >= $eachWay || 1 + count($earlier) + count($later) >= $inAll) {
                $cut = true;
                break;
            }
            $seen[$next['consent_id']] = true;
            $later[] = $next['record_id'];
            $current = $next;
        }

        return $this->chains->create([...array_reverse($earlier), $start['record_id'], ...$later], $cut);
    }

    /**
     * The record the current one replaced, unless there is none or its consent id was seen already
     *
     * @param RecordLink $current
     * @param array<string,true> $seen the consent ids seen so far
     * @param bool $lock
     * @return RecordLink|null
     */
    private function previous(array $current, array $seen, bool $lock): ?array
    {
        $replacesId = $current['replaces_id'];
        if ($replacesId === null || isset($seen[$replacesId])) {
            return null;
        }

        return $this->rows->link($replacesId, $lock);
    }

    /**
     * The earliest record that replaced the current one, unless there is none or its consent id was seen already
     *
     * @param RecordLink $current
     * @param array<string,true> $seen
     * @param bool $lock
     * @return RecordLink|null
     */
    private function next(array $current, array $seen, bool $lock): ?array
    {
        $claimant = $this->rows->claimant($current['consent_id'], $lock);

        return $claimant === null || isset($seen[$claimant['consent_id']]) ? null : $claimant;
    }
}
