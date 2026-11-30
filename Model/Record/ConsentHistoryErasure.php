<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentHistoryErasureInterface;
use Hryvinskyi\CookieConsent\Api\Exception\HistoryTooLongException;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;

/**
 * Erases a consent id's history in one transaction: a locking walk to both ends, then deletes by primary key in
 * batches of 500
 *
 * The walk is bounded in all, not each way: a history longer than the bound is refused before anything is deleted,
 * and the transaction is rolled back. The count walks the same way without locks, so it answers what an erasure
 * would delete at that moment. The bound is a constructor argument so that a test can lower it.
 */
class ConsentHistoryErasure implements ConsentHistoryErasureInterface
{
    /** How many records one delete statement removes at most */
    public const BATCH = 500;

    /**
     * @param ConsentIdGrammar $consentIds
     * @param RecordChainWalker $walker
     * @param RecordChainRowsInterface $rows
     * @param int $bound the most records one erasure deletes
     */
    public function __construct(
        private readonly ConsentIdGrammar $consentIds,
        private readonly RecordChainWalker $walker,
        private readonly RecordChainRowsInterface $rows,
        private readonly int $bound = self::BOUND
    ) {
    }

    /**
     * @inheritDoc
     */
    public function count(string $consentId): int
    {
        $consentId = strtolower($consentId);
        if (!$this->consentIds->isValid($consentId)) {
            return 0;
        }

        $chain = $this->walker->walk($consentId, $this->bound, $this->bound);
        if ($chain->isCut()) {
            throw new HistoryTooLongException($this->bound);
        }

        return $chain->count();
    }

    /**
     * @inheritDoc
     */
    public function erase(string $consentId): int
    {
        $consentId = strtolower($consentId);
        if (!$this->consentIds->isValid($consentId)) {
            return 0;
        }

        $this->rows->openTransaction();
        try {
            $chain = $this->walker->walk($consentId, $this->bound, $this->bound, true);
            if ($chain->isCut()) {
                throw new HistoryTooLongException($this->bound);
            }
            $deleted = 0;
            foreach (array_chunk($chain->getRecordIds(), self::BATCH) as $batch) {
                $deleted += $this->rows->deleteIds($batch);
            }
            $this->rows->commitTransaction();
        } catch (\Throwable $e) {
            $this->rows->rollBackTransaction();
            throw $e;
        }

        return $deleted;
    }
}
