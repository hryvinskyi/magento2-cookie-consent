<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordRepository;
use Hryvinskyi\CookieConsent\Model\Record\RecordRowMapper;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\RecordRowsFake;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The repository reads and deletes by consent id; a malformed id never reaches storage; a row maps back to the
 * record it was made from
 */
class ConsentRecordRepositoryTest extends TestCase
{
    private const ID = '3f2b8c1e-9d4a-4e6b-a1c2-7d8e9f0a1b2c';
    private const HASH = 'a3f1c2d4e5b6978812ab34cd56ef7890a1b2c3d4e5f60718293a4b5c6d7e8f90';

    /**
     * @var RecordRowsFake
     */
    private RecordRowsFake $rows;

    /**
     * @var RecordRowMapper
     */
    private RecordRowMapper $mapper;

    /**
     * @var ConsentRecordRepository
     */
    private ConsentRecordRepository $repository;

    protected function setUp(): void
    {
        $this->rows = new RecordRowsFake();
        $this->mapper = new RecordRowMapper(new ConsentRecordFactoryFake());
        $this->repository = new ConsentRecordRepository($this->rows, $this->mapper, new ConsentIdGrammar());
    }

    public function testARecordMapsToItsRowAndBack(): void
    {
        $record = (new ConsentRecordFactoryFake())->create(
            self::ID,
            2,
            self::HASH,
            5,
            DecisionMethod::Custom,
            ['necessary', 'statistics', 'marketing'],
            1794528000,
            1794528007,
            'Agent',
            '0a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d',
            '2001:db8:abcd::'
        );

        $row = $this->mapper->toRow($record);
        $back = $this->mapper->toRecord($row);

        self::assertSame('necessary-statistics-marketing', $row['granted_codes']);
        self::assertSame('custom', $row['method']);
        self::assertSame($row, $this->mapper->toRow($back));
        self::assertTrue($record->sameDecisionAs($back));
    }

    public function testAStoredRecordIsRead(): void
    {
        $this->store();

        $record = $this->repository->getByConsentId(self::ID);

        self::assertSame(self::ID, $record->getConsentId());
        self::assertSame(['necessary'], $record->getGrantedCodes());
        self::assertSame(DecisionMethod::RejectAll, $record->getMethod());
        self::assertNull($record->getIp());
    }

    public function testAnUnknownIdIsNotFound(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->repository->getByConsentId(self::ID);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedIds(): array
    {
        return [
            'upper case' => [strtoupper(self::ID)],
            'not version 4' => ['3f2b8c1e-9d4a-1e6b-a1c2-7d8e9f0a1b2c'],
            'with a line break' => [self::ID . "\n"],
            'a query' => ["' OR 1=1 --"],
            'empty' => [''],
        ];
    }

    #[DataProvider('malformedIds')]
    public function testAMalformedIdIsNotFoundWithoutAQuery(string $consentId): void
    {
        $this->store();
        $this->rows->queries = 0;

        try {
            $this->repository->getByConsentId($consentId);
            self::fail('A malformed id was found.');
        } catch (NoSuchEntityException $exception) {
            self::assertStringNotContainsString($consentId === '' ? '#' : $consentId, $exception->getMessage());
        }
        try {
            $this->repository->deleteByConsentId($consentId);
            self::fail('A malformed id was deleted.');
        } catch (NoSuchEntityException) {
            self::assertSame(0, $this->rows->queries);
        }
        self::assertCount(1, $this->rows->rows);
    }

    public function testDeleteRemovesTheRowAndASecondDeleteFindsNothing(): void
    {
        $this->store();

        $this->repository->deleteByConsentId(self::ID);

        self::assertSame([], $this->rows->rows);
        $this->expectException(NoSuchEntityException::class);
        $this->repository->deleteByConsentId(self::ID);
    }

    /**
     * A reject-all record without an address, put straight into the rows
     *
     * @return void
     */
    private function store(): void
    {
        $this->rows->insertUnlessPresent($this->mapper->toRow((new ConsentRecordFactoryFake())->create(
            self::ID,
            1,
            self::HASH,
            1,
            DecisionMethod::RejectAll,
            ['necessary'],
            1794528000,
            1794528001
        )));
    }
}
