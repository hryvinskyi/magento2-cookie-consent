<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\History;

/**
 * Creates the chains a history walk finds
 */
interface RecordChainFactoryInterface
{
    /**
     * A chain of record ids
     *
     * @param list<int> $recordIds oldest first
     * @param bool $cut whether a bound stopped the walk before the history's end
     * @return RecordChain
     */
    public function create(array $recordIds, bool $cut): RecordChain;
}
