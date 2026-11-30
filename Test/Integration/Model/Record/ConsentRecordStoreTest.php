<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordStoreInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\Records;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\RecordTableRows;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The record store through the real container and the record table: one row per consent id, whoever asks how often
 *
 * Every row a test writes is rolled back with its transaction.
 */
#[DbIsolation(true)]
class ConsentRecordStoreTest extends TestCase
{
    public function testANewRecordIsWrittenAndReportedCreated(): void
    {
        $id = Records::newId();
        $record = Records::record($id, userAgent: 'Agent with é', ip: '2001:db8:abcd::');

        $stored = $this->store()->insertOrFind($record);

        self::assertTrue($stored->isCreated());
        self::assertTrue($record->sameDecisionAs($stored->getRecord()));
        self::assertSame(1, $this->rows()->count($id));
        $read = $stored->getRecord();
        self::assertSame(Records::DECIDED_AT + 2, $read->getRecordedAt(), 'The server time round-trips in seconds.');
        self::assertSame('2001:db8:abcd::', $read->getIp());
        self::assertSame('Agent with é', $read->getUserAgent());
        self::assertSame(['necessary', 'preferences', 'statistics', 'marketing'], $read->getGrantedCodes());

        $row = $this->rows()->row($id);
        self::assertNotNull($row);
        self::assertSame('necessary-preferences-statistics-marketing', $row['granted_codes']);
        self::assertSame('accept_all', $row['method']);
        self::assertNull($row['replaces_id']);
        self::assertSame(gmdate('Y-m-d H:i:s', Records::DECIDED_AT + 2), $row['recorded_at'], 'Stored in UTC.');
    }

    public function testTheSameRecordAgainIsNotWrittenAgainAndTheStoredOneComesBack(): void
    {
        $id = Records::newId();
        $first = $this->store()->insertOrFind(Records::record($id));

        $again = $this->store()->insertOrFind(Records::record($id, recordedAt: Records::DECIDED_AT + 60));

        self::assertFalse($again->isCreated());
        self::assertSame(1, $this->rows()->count($id));
        self::assertTrue($first->getRecord()->sameDecisionAs($again->getRecord()));
        self::assertSame(
            Records::DECIDED_AT + 2,
            $again->getRecord()->getRecordedAt(),
            'The row stored first comes back, not the record sent.'
        );
    }

    public function testAnotherRecordUnderTheSameConsentIdGetsTheFirstOneBack(): void
    {
        $id = Records::newId();
        $first = Records::record($id);
        $this->store()->insertOrFind($first);
        $conflicting = Records::record($id, DecisionMethod::RejectAll, ['necessary'], ip: null);

        $stored = $this->store()->insertOrFind($conflicting);

        self::assertFalse($stored->isCreated());
        self::assertSame(1, $this->rows()->count($id));
        self::assertSame(DecisionMethod::AcceptAll, $stored->getRecord()->getMethod());
        self::assertSame('203.0.113.0', $stored->getRecord()->getIp());
        self::assertTrue($first->sameDecisionAs($stored->getRecord()));
        self::assertFalse($conflicting->sameDecisionAs($stored->getRecord()), 'The caller can tell a conflict.');
    }

    public function testARecordWithoutAddressOrUserAgentIsStoredWithout(): void
    {
        $id = Records::newId();

        $stored = $this->store()->insertOrFind(Records::record($id, userAgent: '', ip: null));

        self::assertNull($stored->getRecord()->getIp());
        self::assertSame('', $stored->getRecord()->getUserAgent());
        $row = $this->rows()->row($id);
        self::assertNotNull($row);
        self::assertNull($row['ip']);
        self::assertSame('', $row['user_agent']);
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
