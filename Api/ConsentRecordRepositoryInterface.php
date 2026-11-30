<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The stored consent records, read and deleted one at a time by consent id
 *
 * Records are written only by the recorder, at most once per consent id. Reading many is a listing's job.
 *
 * @api
 */
interface ConsentRecordRepositoryInterface
{
    /**
     * The record stored under a consent id
     *
     * An id that is not a lower-case UUID v4 is not found, without asking the database.
     *
     * @param string $consentId
     * @return ConsentRecordInterface
     * @throws NoSuchEntityException
     */
    public function getByConsentId(string $consentId): ConsentRecordInterface;

    /**
     * Delete the record stored under a consent id
     *
     * An id that is not a lower-case UUID v4, or that names no stored record, is not found.
     *
     * @param string $consentId
     * @return void
     * @throws NoSuchEntityException
     */
    public function deleteByConsentId(string $consentId): void;
}
