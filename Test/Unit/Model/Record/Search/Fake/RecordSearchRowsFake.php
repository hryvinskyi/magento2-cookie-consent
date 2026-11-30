<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Search\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordSearchRowsInterface;

/**
 * The record ids the test says every query matches, and the limits each call was given
 */
class RecordSearchRowsFake implements RecordSearchRowsInterface
{
    /**
     * @var list<int>
     */
    public array $idLimits = [];

    /**
     * @var list<int>
     */
    public array $countLimits = [];

    /**
     * @param list<int> $matching the matching record ids, in any order
     * @param int|null $matchingCount how many match in all; the ids' number when null
     */
    public function __construct(public array $matching = [], public ?int $matchingCount = null)
    {
    }

    public function ids(RecordQueryInterface $query, int $limit): array
    {
        $this->idLimits[] = $limit;
        $before = $query->getBefore();
        $ids = array_values(array_filter(
            $this->matching,
            static fn (int $id): bool => $before === null || $id < $before
        ));
        rsort($ids);

        return array_slice($ids, 0, $limit);
    }

    public function count(RecordQueryInterface $query, int $limit): int
    {
        $this->countLimits[] = $limit;

        return min($this->matchingCount ?? count($this->matching), $limit);
    }
}
