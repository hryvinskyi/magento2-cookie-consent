<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentRecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Model\Config\RecordRetentionInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\CanonicalJson;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotRowsInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\Records;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\SeededRecords;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The published detail through the real container: a record under the default store's stored snapshot, with the
 * banner's wording and, under a snapshot stored without the banner's section, saying it has none
 *
 * The snapshots and records are rolled back with the test's transaction.
 */
#[DbIsolation(true)]
class RecordDetailTest extends TestCase
{
    public function testARecordIsDescribedFromItsSnapshot(): void
    {
        [$storeId, $policy] = $this->snapshot();
        $id = (new SeededRecords())->write(
            null,
            $storeId,
            DecisionMethod::AcceptAll,
            Records::DECIDED_AT + 2,
            false,
            null,
            $policy->getHash(),
            $policy->getCodes()
        );

        $detail = $this->detail()->describe($id);

        self::assertTrue($detail->hasSnapshot());
        self::assertCount(count($policy->getCategories()), $detail->getCategories());
        foreach ($detail->getCategories() as $category) {
            self::assertTrue($category->isAllowed(), 'Accept all grants every category.');
        }
        self::assertSame(AskAgain::At, $detail->getAskAgain());
        self::assertSame(Records::DECIDED_AT + $policy->getLifetime(), $detail->getAskAgainAt());
        self::assertSame(
            Records::DECIDED_AT + 2 + $this->retentionDays() * 86400,
            $detail->getDeletedAt()
        );
        self::assertTrue($detail->getShown()->hasWording());
        self::assertNotSame('', $detail->getShown()->getTitle());
        self::assertCount(3, $detail->getShown()->getButtonLabels());
        self::assertTrue($detail->getShown()->hasDeclaration());
        self::assertCount(1, $detail->getHistory());
        self::assertSame('/women.html', $detail->getRecord()->getPage());
    }

    public function testASnapshotStoredWithoutTheBannersSectionSaysItHasNoWording(): void
    {
        [$storeId, $policy] = $this->snapshot();
        $hash = $this->withoutBanner($storeId, $policy->getHash());
        $id = (new SeededRecords())->write(
            null,
            $storeId,
            DecisionMethod::PrivacySignal,
            Records::DECIDED_AT + 2,
            false,
            null,
            $hash,
            [$policy->getEssentialCode()]
        );

        $detail = $this->detail()->describe($id);

        self::assertTrue($detail->hasSnapshot(), 'The policy section still reads back.');
        self::assertFalse($detail->getShown()->hasWording());
        self::assertTrue($detail->getShown()->isSignalNotice());
        self::assertSame(AskAgain::WhileSignal, $detail->getAskAgain());
        self::assertNull($detail->getAskAgainAt());
    }

    public function testAnIdWithoutARecordIsNotFound(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->detail()->describe(Records::newId());
    }

    /**
     * The default store's snapshot, stored now, and the policy it holds
     *
     * @return array{int, PolicyInterface}
     */
    private function snapshot(): array
    {
        $storeId = (int) self::service(StoreManagerInterface::class)->getStore('default')->getId();
        $snapshots = self::service(PolicySnapshotStoreInterface::class);
        $policy = $snapshots->policyFor($storeId, $snapshots->ensure($storeId));
        self::assertNotNull($policy);

        return [$storeId, $policy];
    }

    /**
     * Store a copy of the snapshot without its banner section, as a snapshot stored before it existed; its hash
     *
     * @param int $storeId
     * @param string $hash
     * @return string
     */
    private function withoutBanner(int $storeId, string $hash): string
    {
        $rows = self::service(SnapshotRowsInterface::class);
        $stored = $rows->find($storeId, $hash);
        self::assertNotNull($stored);
        $data = json_decode($stored['document'], true, 64, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertIsArray($data['sections'] ?? null);
        unset($data['sections']['banner']);
        $document = self::service(CanonicalJson::class)->encode($data);
        $copy = self::service(SnapshotHash::class)->of($document);
        $rows->add($storeId, $copy, $stored['revision'], $document);

        return $copy;
    }

    private function retentionDays(): int
    {
        return self::service(RecordRetentionInterface::class)->getRetentionDays();
    }

    private function detail(): ConsentRecordDetailInterface
    {
        return self::service(ConsentRecordDetailInterface::class);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
