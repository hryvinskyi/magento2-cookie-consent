<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentRecordHistoryInterface;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;

/**
 * The history of a consent id, walked up to fifty records each way and read in one query
 *
 * A malformed id is an empty history before any query. A record deleted between the walk and the read is left out.
 */
class RecordHistory implements ConsentRecordHistoryInterface
{
    /**
     * @param ConsentIdGrammar $consentIds
     * @param RecordChainWalker $walker
     * @param RecordChainRowsInterface $rows
     * @param RecordRowMapper $mapper
     */
    public function __construct(
        private readonly ConsentIdGrammar $consentIds,
        private readonly RecordChainWalker $walker,
        private readonly RecordChainRowsInterface $rows,
        private readonly RecordRowMapper $mapper
    ) {
    }

    /**
     * @inheritDoc
     */
    public function chainOf(string $consentId): array
    {
        $consentId = strtolower($consentId);
        if (!$this->consentIds->isValid($consentId)) {
            return [];
        }

        $recordIds = $this->walker->walk($consentId, self::EACH_WAY, 2 * self::EACH_WAY + 1)->getRecordIds();
        $rows = $this->rows->rowsByIds($recordIds);
        $records = [];
        foreach ($recordIds as $recordId) {
            if (isset($rows[$recordId])) {
                $records[] = $this->mapper->toRecord($rows[$recordId]);
            }
        }

        return $records;
    }
}
