<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentRecordRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The records the test stores, by consent id; records every id asked for
 */
class RecordRepositoryFake implements ConsentRecordRepositoryInterface
{
    /**
     * @var list<string>
     */
    public array $asked = [];

    /**
     * @param array<string, ConsentRecordInterface> $records by consent id
     */
    public function __construct(public array $records = [])
    {
    }

    public function getByConsentId(string $consentId): ConsentRecordInterface
    {
        $this->asked[] = $consentId;

        return $this->records[$consentId] ?? throw new NoSuchEntityException(__('No record.'));
    }

    public function deleteByConsentId(string $consentId): void
    {
        throw new \LogicException('Describing a record never deletes one.');
    }
}
