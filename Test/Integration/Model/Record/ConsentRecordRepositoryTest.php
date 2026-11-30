<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentRecordRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordStoreInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\Records;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\RecordTableRows;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The published repository through the real container: it reads a stored record, finds no unknown or malformed
 * id, and deletes a row
 *
 * Every row a test writes is rolled back with its transaction.
 */
#[DbIsolation(true)]
class ConsentRecordRepositoryTest extends TestCase
{
    public function testAStoredRecordIsReadBack(): void
    {
        $id = Records::newId();
        $sent = Records::record($id, DecisionMethod::Custom, ['necessary', 'statistics']);
        $this->store()->insertOrFind($sent);

        $read = $this->repository()->getByConsentId($id);

        self::assertSame($id, $read->getConsentId());
        self::assertTrue($sent->sameDecisionAs($read));
        self::assertSame(Records::HASH, $read->getPolicyHash());
        self::assertSame('203.0.113.0', $read->getIp());
    }

    public function testAnUnknownIdIsNotFound(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->repository()->getByConsentId(Records::newId());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedIds(): array
    {
        return [
            'upper case' => ['3F2B8C1E-9D4A-4E6B-A1C2-7D8E9F0A1B2C'],
            'not version 4' => ['3f2b8c1e-9d4a-1e6b-a1c2-7d8e9f0a1b2c'],
            'a quote' => ["3f2b8c1e-9d4a-4e6b-a1c2-7d8e9f0a1b2c' OR '1'='1"],
            'empty' => [''],
        ];
    }

    #[DataProvider('malformedIds')]
    public function testAMalformedIdIsNotFound(string $consentId): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->repository()->getByConsentId($consentId);
    }

    public function testDeleteRemovesTheRowAndLeavesTheOthers(): void
    {
        $id = Records::newId();
        $other = Records::newId();
        $this->store()->insertOrFind(Records::record($id));
        $this->store()->insertOrFind(Records::record($other));

        $this->repository()->deleteByConsentId($id);

        self::assertSame(0, $this->rows()->count($id));
        self::assertSame(1, $this->rows()->count($other));
        try {
            $this->repository()->getByConsentId($id);
            self::fail('A deleted record was found.');
        } catch (NoSuchEntityException) {
            $this->expectException(NoSuchEntityException::class);
            $this->repository()->deleteByConsentId($id);
        }
    }

    private function repository(): ConsentRecordRepositoryInterface
    {
        $repository = Bootstrap::getObjectManager()->get(ConsentRecordRepositoryInterface::class);
        self::assertInstanceOf(ConsentRecordRepositoryInterface::class, $repository);

        return $repository;
    }

    private function store(): ConsentRecordStoreInterface
    {
        $store = Bootstrap::getObjectManager()->get(ConsentRecordStoreInterface::class);
        self::assertInstanceOf(ConsentRecordStoreInterface::class, $store);

        return $store;
    }

    private function rows(): RecordTableRows
    {
        $rows = Bootstrap::getObjectManager()->get(RecordTableRows::class);
        self::assertInstanceOf(RecordTableRows::class, $rows);

        return $rows;
    }
}
