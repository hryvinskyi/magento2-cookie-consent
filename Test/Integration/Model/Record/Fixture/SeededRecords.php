<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordStoreInterface;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Writes records for a test through the container's record factory and record store, and remembers their ids
 *
 * Each record gets its own consent id unless the test gives one. The ids written are kept so that a test that
 * commits can remove exactly what it wrote.
 */
class SeededRecords
{
    /**
     * @var list<string> every consent id written, in order
     */
    public array $written = [];

    /**
     * Write a record and answer its consent id
     *
     * @param string|null $replacesId
     * @param int $storeId
     * @param DecisionMethod $method
     * @param int $recordedAt unix seconds
     * @param bool $test
     * @param string|null $consentId a new one when null
     * @param string $policyHash
     * @param list<string> $codes
     * @return string
     */
    public function write(
        ?string $replacesId = null,
        int $storeId = 1,
        DecisionMethod $method = DecisionMethod::AcceptAll,
        int $recordedAt = Records::DECIDED_AT + 2,
        bool $test = false,
        ?string $consentId = null,
        string $policyHash = Records::HASH,
        array $codes = ['necessary']
    ): string {
        $consentId ??= Records::newId();
        $record = $this->factory()->create(
            $consentId,
            $storeId,
            $policyHash,
            1,
            $method,
            $codes,
            Records::DECIDED_AT,
            $recordedAt,
            'Integration agent',
            $replacesId,
            null,
            $test,
            '/women.html',
            DecisionSource::Banner
        );
        $this->store()->insertOrFind($record);
        $this->written[] = $consentId;

        return $consentId;
    }

    /**
     * A chain of records, each replacing the one before, recorded a second apart
     *
     * @param int $length
     * @return list<string> their consent ids, oldest first
     */
    public function chain(int $length): array
    {
        $ids = [];
        $previous = null;
        for ($i = 0; $i < $length; ++$i) {
            $previous = $this->write($previous, recordedAt: Records::DECIDED_AT + 2 + $i);
            $ids[] = $previous;
        }

        return $ids;
    }

    private function factory(): ConsentRecordFactoryInterface
    {
        $factory = Bootstrap::getObjectManager()->get(ConsentRecordFactoryInterface::class);
        if (!$factory instanceof ConsentRecordFactoryInterface) {
            throw new \LogicException('The container does not resolve the consent record factory.');
        }

        return $factory;
    }

    private function store(): ConsentRecordStoreInterface
    {
        $store = Bootstrap::getObjectManager()->get(ConsentRecordStoreInterface::class);
        if (!$store instanceof ConsentRecordStoreInterface) {
            throw new \LogicException('The container does not resolve the consent record store.');
        }

        return $store;
    }
}
