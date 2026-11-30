<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentRecordHistoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\SeededRecords;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The published history through the real container and the record table: a chain of three found from any of its
 * records, oldest first, and a forged second claimant of its first record left on a branch of its own
 *
 * Every row is rolled back with the test's transaction.
 */
#[DbIsolation(true)]
class RecordHistoryTest extends TestCase
{
    public function testAChainOfThreeIsFoundFromEachOfItsRecords(): void
    {
        $ids = (new SeededRecords())->chain(3);

        foreach ($ids as $id) {
            self::assertSame($ids, $this->consentIds($this->history()->chainOf($id)));
        }
    }

    public function testAForgedSecondClaimantIsNotFollowedAndHasItsOwnBranch(): void
    {
        $seeded = new SeededRecords();
        $ids = $seeded->chain(3);
        $forged = $seeded->write($ids[0], recordedAt: 1794528100);

        self::assertSame($ids, $this->consentIds($this->history()->chainOf($ids[0])));
        self::assertSame([$ids[0], $forged], $this->consentIds($this->history()->chainOf($forged)));
    }

    public function testAnUpperCaseIdIsFoundAndAMalformedOneHasNoHistory(): void
    {
        $ids = (new SeededRecords())->chain(2);

        self::assertSame($ids, $this->consentIds($this->history()->chainOf(strtoupper($ids[1]))));
        self::assertSame([], $this->history()->chainOf("x' OR '1'='1"));
    }

    /**
     * @param list<ConsentRecordInterface> $records
     * @return list<string>
     */
    private function consentIds(array $records): array
    {
        return array_map(static fn (ConsentRecordInterface $record): string => $record->getConsentId(), $records);
    }

    private function history(): ConsentRecordHistoryInterface
    {
        $history = Bootstrap::getObjectManager()->get(ConsentRecordHistoryInterface::class);
        self::assertInstanceOf(ConsentRecordHistoryInterface::class, $history);

        return $history;
    }
}
