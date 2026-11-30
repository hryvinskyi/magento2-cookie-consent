<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * One stored record as a person reads it: the record with the snapshot, revision, retention and history it names
 *
 * @api
 */
interface ConsentRecordDetailInterface
{
    /**
     * The record stored under the consent id, described
     *
     * Upper case is lowered first. A test-mode record is described like any other, and says that it is one.
     *
     * @param string $consentId
     * @return RecordDetailInterface
     * @throws NoSuchEntityException when the id is not a lower-case UUID v4 or names no record
     */
    public function describe(string $consentId): RecordDetailInterface;
}
