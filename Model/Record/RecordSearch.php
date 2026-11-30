<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentRecordSearchInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordPageFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordSearchRowsInterface;

/**
 * Searches the records a page at a time: the page's ids by keyset, its rows by primary key, and a capped count
 *
 * One id more than the page holds is asked for: when it comes, the page's last id is the next page's cursor. The
 * count asks for one row more than the cap, so a count that reaches it is known to be capped. The cap is a
 * constructor argument so that a test can lower it.
 */
class RecordSearch implements ConsentRecordSearchInterface
{
    /**
     * @param RecordSearchRowsInterface $searchRows
     * @param RecordChainRowsInterface $rows
     * @param RecordRowMapper $mapper
     * @param RecordPageFactoryInterface $pages
     * @param int $countCap how far a count goes before it stops and says it stopped
     */
    public function __construct(
        private readonly RecordSearchRowsInterface $searchRows,
        private readonly RecordChainRowsInterface $rows,
        private readonly RecordRowMapper $mapper,
        private readonly RecordPageFactoryInterface $pages,
        private readonly int $countCap = self::COUNT_CAP
    ) {
    }

    /**
     * @inheritDoc
     */
    public function search(RecordQueryInterface $query): RecordPageInterface
    {
        $limit = $query->getLimit();
        $ids = $this->searchRows->ids($query, $limit + 1);
        $hasMore = count($ids) > $limit;
        $ids = array_slice($ids, 0, $limit);

        $rows = $this->rows->rowsByIds($ids);
        $records = [];
        foreach ($ids as $id) {
            if (isset($rows[$id])) {
                $records[] = $this->mapper->toRecord($rows[$id]);
            }
        }

        $counted = $this->searchRows->count($query, $this->countCap + 1);

        return $this->pages->create(
            $records,
            $hasMore ? $ids[$limit - 1] : null,
            min($counted, $this->countCap),
            $counted > $this->countCap
        );
    }
}
