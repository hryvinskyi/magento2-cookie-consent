<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentRecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Describes the one record the test holds; any other id has no record
 */
class RecordDetailsFake implements ConsentRecordDetailInterface
{
    public function __construct(private readonly RecordDetailInterface $detail)
    {
    }

    public function describe(string $consentId): RecordDetailInterface
    {
        if (strtolower($consentId) !== $this->detail->getRecord()->getConsentId()) {
            throw new NoSuchEntityException(__('No consent record has this id.'));
        }

        return $this->detail;
    }
}
