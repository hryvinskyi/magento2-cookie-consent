<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentHistoryErasureInterface;
use Hryvinskyi\CookieConsent\Api\Exception\HistoryTooLongException;
use Hryvinskyi\CookieConsent\Model\Record\ConsentHistoryErasure;
use Hryvinskyi\CookieConsent\Model\ResourceModel\StatTables;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\RecordTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\SeededRecords;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The published erasure through the real container and the record table: a chain of three opened at its middle
 * record goes whole, a forged claimant and an unrelated record stay, a second erasure deletes nothing, the
 * statistics do not change, and a bound lowered for the test refuses a longer chain and leaves every row
 *
 * The erasure commits its own transaction, so the test runs outside the framework's and removes every row it
 * wrote afterwards.
 */
#[DbIsolation(false)]
class ConsentHistoryErasureTest extends TestCase
{
    /**
     * @var SeededRecords
     */
    private SeededRecords $seeded;

    protected function setUp(): void
    {
        $this->seeded = new SeededRecords();
    }

    protected function tearDown(): void
    {
        $this->rows()->delete($this->seeded->written);
    }

    public function testAChainOfThreeOpenedAtItsMiddleGoesWholeAndOnlyIt(): void
    {
        $ids = $this->seeded->chain(3);
        $forged = $this->seeded->write($ids[0], recordedAt: 1794528100);
        $unrelated = $this->seeded->write();
        $statistics = $this->statistics();

        self::assertSame(3, $this->erasure()->count($ids[1]));
        self::assertSame(3, $this->erasure()->erase($ids[1]));

        foreach ($ids as $id) {
            self::assertSame(0, $this->rows()->count($id));
        }
        self::assertSame(1, $this->rows()->count($forged), 'A later claimant of the first record stays.');
        self::assertSame(1, $this->rows()->count($unrelated));
        self::assertSame($statistics, $this->statistics(), 'The statistics are history and stay as they were.');
    }

    public function testASecondErasureDeletesNothing(): void
    {
        $ids = $this->seeded->chain(3);
        $this->erasure()->erase($ids[2]);

        self::assertSame(0, $this->erasure()->erase($ids[2]));
        self::assertSame(0, $this->erasure()->count($ids[0]));
    }

    public function testAChainPastALoweredBoundIsRefusedAndEveryRowStays(): void
    {
        $ids = $this->seeded->chain(3);
        $erasure = Bootstrap::getObjectManager()->create(ConsentHistoryErasure::class, ['bound' => 2]);
        self::assertInstanceOf(ConsentHistoryErasure::class, $erasure);

        try {
            $erasure->erase($ids[1]);
            self::fail('The history was erased.');
        } catch (HistoryTooLongException $e) {
            self::assertSame(2, $e->getBound());
        }

        foreach ($ids as $id) {
            self::assertSame(1, $this->rows()->count($id));
        }
        self::assertSame(0, $this->rows()->connection()->getTransactionLevel(), 'The transaction was closed.');
    }

    /**
     * Every statistics row, as the database holds it
     *
     * @return list<mixed>
     */
    private function statistics(): array
    {
        $connection = $this->rows()->connection();
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $rows = [];
        foreach ([StatTables::DECISION_TABLE, StatTables::GRANT_TABLE] as $table) {
            $rows[] = $connection->fetchAll($connection->select()->from($resource->getTableName($table)));
        }

        return $rows;
    }

    private function erasure(): ConsentHistoryErasureInterface
    {
        $erasure = Bootstrap::getObjectManager()->get(ConsentHistoryErasureInterface::class);
        self::assertInstanceOf(ConsentHistoryErasureInterface::class, $erasure);

        return $erasure;
    }

    private function rows(): RecordTableRows
    {
        $rows = Bootstrap::getObjectManager()->get(RecordTableRows::class);
        self::assertInstanceOf(RecordTableRows::class, $rows);

        return $rows;
    }
}
