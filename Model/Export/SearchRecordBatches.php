<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Model\Record\RecordChainRowsInterface;
use Hryvinskyi\CookieConsent\Model\Record\RecordRowMapper;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordSearchRowsInterface;

/**
 * Reads export batches with the record search's own filters and keyset, without its page size and its count
 *
 * The published search hands out pages of at most fifty and counts every match with each one; an export reads a
 * thousand at a time and has counted once already. The ids come from the same filtered keyset the search walks, the
 * rows by primary key, each mapped to a record as the search maps it.
 */
class SearchRecordBatches implements RecordBatchesInterface
{
    /**
     * @param RecordSearchRowsInterface $searchRows
     * @param RecordChainRowsInterface $rows
     * @param RecordRowMapper $mapper
     */
    public function __construct(
        private readonly RecordSearchRowsInterface $searchRows,
        private readonly RecordChainRowsInterface $rows,
        private readonly RecordRowMapper $mapper
    ) {
    }

    /**
     * @inheritDoc
     */
    public function batch(RecordQueryInterface $query, int $size): array
    {
        if ($size < 1) {
            throw new \InvalidArgumentException('An export batch holds 1 record or more.');
        }
        $ids = $this->searchRows->ids($query, $size);
        $rows = $this->rows->rowsByIds($ids);
        $records = [];
        foreach ($ids as $id) {
            if (isset($rows[$id])) {
                $records[] = $this->mapper->toRecord($rows[$id]);
            }
        }

        return ['records' => $records, 'last' => $ids === [] ? null : $ids[array_key_last($ids)]];
    }
}
