<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\History;

/**
 * The records of a consent id's history as a walk found them, oldest first, and whether a bound cut the walk short
 *
 * Empty when the consent id names no record. Cut short means the walk stopped at a bound while a further record of
 * the history existed: the chain holds fewer records than the history.
 */
class RecordChain
{
    /**
     * @param list<int> $recordIds oldest first
     * @param bool $cut whether a bound stopped the walk before the history's end
     */
    public function __construct(
        private readonly array $recordIds,
        private readonly bool $cut
    ) {
    }

    /**
     * The record ids of the chain, oldest first
     *
     * @return list<int>
     */
    public function getRecordIds(): array
    {
        return $this->recordIds;
    }

    /**
     * How many records the chain holds
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->recordIds);
    }

    /**
     * Whether a bound stopped the walk while the history went on
     *
     * @return bool
     */
    public function isCut(): bool
    {
        return $this->cut;
    }
}
