<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRepository;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker\Fixture\PatternBlindTrackerResource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker\Fixture\TrackerTableRows;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Trackers are stored, read and deleted through the real container and database, and the rules refuse what they
 * must with their reason, writing nothing
 */
#[DbIsolation(true)]
class TrackerRepositoryTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testAManualTrackerIsSavedWithADefaultAndAStoreTextAndReadBack(): void
    {
        $storeId = $this->defaultStoreId();
        $saved = $this->repository()->save(
            $this->factory()->manual(
                '_cc_test_own',
                StorageKind::Cookie,
                'statistics',
                ' Shop ',
                ' https://shop.example/privacy ',
                ' Counts visits ',
                '1 year'
            )->setText($storeId, 'Zählt Besuche', '')
        );
        $id = $saved->getId();
        self::assertNotNull($id);

        $read = $this->repository()->getById($id);
        self::assertSame('_cc_test_own', $read->getPattern());
        self::assertSame(StorageKind::Cookie, $read->getStorageKind());
        self::assertSame('statistics', $read->getCategoryCode());
        self::assertSame('Shop', $read->getProvider(), 'The provider is trimmed.');
        self::assertSame('https://shop.example/privacy', $read->getProviderUrl());
        self::assertFalse($read->isRequired());
        self::assertSame(TrackerInterface::ORIGIN_MANUAL, $read->getOrigin());
        self::assertNull($read->getConfidence());
        self::assertTrue($read->isReviewed());
        self::assertSame('', $read->getPurposePhrase());
        self::assertSame('', $read->getRetentionPhrase());
        self::assertSame([0, $storeId], array_keys($read->getTexts()));
        $default = $read->getText(0);
        self::assertNotNull($default);
        self::assertSame('Counts visits', $default->getPurpose(), 'A text is trimmed.');
        self::assertSame('1 year', $default->getRetention());
        $store = $read->getText($storeId);
        self::assertNotNull($store);
        self::assertSame('Zählt Besuche', $store->getPurpose());
        self::assertSame('', $store->getRetention());

        $found = $this->repository()->find(StorageKind::Cookie, '_cc_test_own');
        self::assertNotNull($found);
        self::assertSame($id, $found->getId());
        self::assertCount(2, $found->getTexts());
        self::assertNull($this->repository()->find(StorageKind::LocalStorage, '_cc_test_own'));
    }

    public function testATrackerWithoutAnyTextIsStored(): void
    {
        $saved = $this->repository()->save($this->factory()->manual('_cc_test_bare', StorageKind::Pixel, 'marketing'));

        self::assertSame([], $saved->getTexts());
        self::assertSame(0, $this->rows()->texts($saved->getId()));
    }

    public function testThePatternIsUniquePerStorageKind(): void
    {
        $this->repository()->save($this->factory()->manual('_cc_test_dup', StorageKind::Cookie, 'statistics'));

        $other = $this->repository()->save(
            $this->factory()->manual('_cc_test_dup', StorageKind::LocalStorage, 'statistics')
        );
        self::assertSame(StorageKind::LocalStorage, $other->getStorageKind());

        $before = $this->rows()->trackers();
        $this->assertSaveRefused(
            TrackerRuleReason::PatternTaken,
            $this->factory()->manual('_cc_test_dup', StorageKind::Cookie, 'marketing')
        );
        self::assertSame($before, $this->rows()->trackers());
    }

    public function testPatternsThatDifferOnlyInCaseAreTwoPatterns(): void
    {
        $repository = $this->repository();
        $lower = $repository->save($this->factory()->manual('_cc_test_case', StorageKind::Cookie, 'statistics'));
        $upper = $repository->save($this->factory()->manual('_CC_TEST_CASE', StorageKind::Cookie, 'marketing'));

        self::assertNotSame($lower->getId(), $upper->getId());
        self::assertSame('statistics', $repository->find(StorageKind::Cookie, '_cc_test_case')?->getCategoryCode());
        self::assertSame('marketing', $repository->find(StorageKind::Cookie, '_CC_TEST_CASE')?->getCategoryCode());
    }

    public function testADuplicateTheCheckMissedIsReportedAsThePatternTaken(): void
    {
        $this->repository()->save($this->factory()->manual('_cc_test_race', StorageKind::Cookie, 'statistics'));
        $repository = $this->objectManager->create(
            TrackerRepository::class,
            ['resource' => $this->objectManager->create(PatternBlindTrackerResource::class)]
        );
        self::assertInstanceOf(TrackerRepository::class, $repository);
        $before = $this->rows()->trackers();

        try {
            $repository->save($this->factory()->manual('_cc_test_race', StorageKind::Cookie, 'marketing'));
            self::fail('The duplicate pattern was stored.');
        } catch (TrackerRuleException $exception) {
            self::assertSame(TrackerRuleReason::PatternTaken, $exception->getReason());
        }
        self::assertSame($before, $this->rows()->trackers());
    }

    public function testAnUnknownCategoryIsRefusedAndNothingIsWritten(): void
    {
        $this->assertRefusedWithoutWriting(
            TrackerRuleReason::CategoryUnknown,
            $this->factory()->manual('_cc_test_x', StorageKind::Cookie, 'unknown', '', '', 'Purpose', '')
        );
    }

    public function testAProviderAddressThatIsNotHttpsIsRefusedAndNothingIsWritten(): void
    {
        $this->assertRefusedWithoutWriting(
            TrackerRuleReason::ProviderUrlInvalid,
            $this->factory()->manual('_cc_test_x', StorageKind::Cookie, 'statistics', 'Counter', 'http://c.example/')
        );
    }

    public function testARequiredTrackerMovedOutOfTheEssentialCategoryIsRefusedAndNothingIsWritten(): void
    {
        $required = $this->repository()->save($this->required());
        $id = $required->getId();
        self::assertNotNull($id);

        $this->assertRefusedWithoutWriting(TrackerRuleReason::RequiredLocked, $required->setCategoryCode('marketing'));
        self::assertSame('necessary', $this->repository()->getById($id)->getCategoryCode());
    }

    public function testARequiredTrackerIsNeverDeleted(): void
    {
        $id = $this->repository()->save($this->required())->getId();
        self::assertNotNull($id);
        $before = $this->rows()->trackers();

        try {
            $this->repository()->deleteById($id);
            self::fail('A required tracker was deleted.');
        } catch (TrackerRuleException $exception) {
            self::assertSame(TrackerRuleReason::RequiredLocked, $exception->getReason());
        }
        self::assertSame($before, $this->rows()->trackers());
        self::assertTrue($this->repository()->getById($id)->isRequired());
    }

    public function testARequiredTrackerMayChangeItsProviderAndItsTexts(): void
    {
        $required = $this->repository()->save($this->required());
        $id = $required->getId();
        self::assertNotNull($id);

        $this->repository()->save(
            $required->setProvider('Platform', 'https://platform.example/privacy')->setText(0, 'Protects forms', '')
        );

        $read = $this->repository()->getById($id);
        self::assertSame('Platform', $read->getProvider());
        self::assertSame('Protects forms', $read->getText(0)?->getPurpose());
    }

    public function testAProposedUnreviewedTrackerKeepsItsAdvisorAndConfidenceAndMarkReviewedPersists(): void
    {
        $saved = $this->repository()->save(
            $this->factory()->proposed(
                '_cc_test_proposed',
                StorageKind::LocalStorage,
                'marketing',
                'Ads',
                'https://ads.example/privacy',
                'Measures campaigns',
                '30 days',
                'test_advisor',
                0.875,
                false
            )
        );
        $id = $saved->getId();
        self::assertNotNull($id);

        $read = $this->repository()->getById($id);
        self::assertSame('test_advisor', $read->getOrigin());
        self::assertSame(0.875, $read->getConfidence());
        self::assertFalse($read->isReviewed());

        $this->repository()->save($read->markReviewed());

        $reviewed = $this->repository()->getById($id);
        self::assertTrue($reviewed->isReviewed());
        self::assertSame('test_advisor', $reviewed->getOrigin());
        self::assertSame(0.875, $reviewed->getConfidence());
    }

    public function testACatalogueTrackerKeepsItsPhrasesAndNoText(): void
    {
        $saved = $this->repository()->save(
            $this->factory()->known(
                '_cc_test_known*',
                StorageKind::Cookie,
                'statistics',
                'Counter',
                '',
                'Counts visits',
                '2 years',
                false,
                false
            )
        );

        self::assertSame(TrackerInterface::ORIGIN_CATALOG, $saved->getOrigin());
        self::assertSame('Counts visits', $saved->getPurposePhrase());
        self::assertSame('2 years', $saved->getRetentionPhrase());
        self::assertFalse($saved->isReviewed());
        self::assertSame([], $saved->getTexts());
    }

    public function testAStoreTextIsReplacedAndRemoved(): void
    {
        $storeId = $this->defaultStoreId();
        $repository = $this->repository();
        $saved = $repository->save(
            $this->factory()->manual('_cc_test_texts', StorageKind::Cookie, 'statistics')->setText($storeId, 'A', 'B')
        );
        $id = $saved->getId();
        self::assertNotNull($id);

        $repository->save($saved->setText($storeId, 'Replaced', ''));
        self::assertSame('Replaced', $repository->getById($id)->getText($storeId)?->getPurpose());
        self::assertSame(1, $this->rows()->texts($id));

        $repository->save($repository->getById($id)->removeText($storeId));
        self::assertNull($repository->getById($id)->getText($storeId));
        self::assertSame(0, $this->rows()->texts($id));
    }

    public function testDeletingATrackerRemovesItsTexts(): void
    {
        $saved = $this->repository()->save(
            $this->factory()->manual('_cc_test_gone', StorageKind::Cookie, 'statistics', '', '', 'Purpose', '')
                ->setText($this->defaultStoreId(), 'Store purpose', '')
        );
        $id = $saved->getId();
        self::assertNotNull($id);
        self::assertSame(2, $this->rows()->texts($id));

        $this->repository()->deleteById($id);

        self::assertSame(0, $this->rows()->texts($id));
        self::assertNull($this->repository()->find(StorageKind::Cookie, '_cc_test_gone'));
        $this->expectException(NoSuchEntityException::class);
        $this->repository()->getById($id);
    }

    public function testAnUnknownIdIsNoSuchEntity(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->repository()->deleteById(2147483647);
    }

    public function testNoWriteRaisesThePolicyRevision(): void
    {
        $revisions = $this->objectManager->get(RevisionHistoryRows::class);
        self::assertInstanceOf(RevisionHistoryRows::class, $revisions);
        $before = $revisions->all();

        $saved = $this->repository()->save($this->factory()->manual('_cc_test_rev', StorageKind::Cookie, 'statistics'));
        $id = $saved->getId();
        self::assertNotNull($id);
        $this->repository()->save($saved->setCategoryCode('marketing'));
        $this->repository()->deleteById($id);

        self::assertSame($before, $revisions->all());
    }

    /**
     * A catalogue tracker the platform cannot work without, in the essential category
     */
    private function required(): TrackerInterface
    {
        return $this->factory()->known(
            '_cc_test_required',
            StorageKind::Cookie,
            'necessary',
            '',
            '',
            'Keeps the session',
            'Session',
            true
        );
    }

    private function assertRefusedWithoutWriting(TrackerRuleReason $reason, TrackerInterface $tracker): void
    {
        $trackers = $this->rows()->trackers();
        $texts = $this->rows()->texts();

        $this->assertSaveRefused($reason, $tracker);

        self::assertSame($trackers, $this->rows()->trackers());
        self::assertSame($texts, $this->rows()->texts());
    }

    private function assertSaveRefused(TrackerRuleReason $reason, TrackerInterface $tracker): void
    {
        try {
            $this->repository()->save($tracker);
            self::fail('The tracker was saved.');
        } catch (TrackerRuleException $exception) {
            self::assertSame($reason, $exception->getReason());
        }
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }

    private function rows(): TrackerTableRows
    {
        $rows = $this->objectManager->get(TrackerTableRows::class);
        self::assertInstanceOf(TrackerTableRows::class, $rows);

        return $rows;
    }

    private function repository(): TrackerRepositoryInterface
    {
        $repository = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);

        return $repository;
    }

    private function factory(): TrackerFactoryInterface
    {
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);

        return $factory;
    }
}
