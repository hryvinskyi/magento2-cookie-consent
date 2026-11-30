<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionStoreInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\SuggestionTableRows;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The store's one statement against the real table: insert-or-keep, the attempt count, the due rule as stored, the
 * repository's order, and the rows that go with their observation
 *
 * Every row a test stores belongs to an observation it inserted, and goes when that observation is removed.
 */
#[DbIsolation(true)]
class SuggestionStoreTest extends TestCase
{
    private const TODAY = '2026-11-14';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var SuggestionStoreInterface
     */
    private SuggestionStoreInterface $store;

    /**
     * @var SuggestionTableRows
     */
    private SuggestionTableRows $rows;

    /**
     * @var int
     */
    private int $observationId;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $store = $this->objectManager->get(SuggestionStoreInterface::class);
        $rows = $this->objectManager->get(SuggestionTableRows::class);
        $observations = $this->objectManager->get(ObservationTableRows::class);
        self::assertInstanceOf(SuggestionStoreInterface::class, $store);
        self::assertInstanceOf(SuggestionTableRows::class, $rows);
        self::assertInstanceOf(ObservationTableRows::class, $observations);
        $this->store = $store;
        $this->rows = $rows;
        $this->observationId = $observations->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'Store_X1');
    }

    public function testAStoredSuggestionIsNeverOverwrittenAndEveryCallCountsAnAttempt(): void
    {
        $this->store->record($this->observationId, 'model', '2026-11-12', $this->suggestion('statistics', 0.81));
        $this->store->record($this->observationId, 'model', self::TODAY, $this->suggestion('marketing', 0.99));
        $this->store->record($this->observationId, 'model', self::TODAY, null);

        $row = $this->rows->rows($this->observationId)['model'] ?? [];
        self::assertSame('3', SuggestionTableRows::text($row['attempts'] ?? null));
        self::assertSame(self::TODAY, $row['last_asked_on'] ?? null);
        self::assertSame('1', SuggestionTableRows::text($row['has_suggestion'] ?? null));
        self::assertSame('statistics', $row['category_code'] ?? null);
        self::assertSame('0.810', SuggestionTableRows::text($row['confidence'] ?? null));
    }

    public function testAnAttemptWithoutASuggestionStoresNoneAndASuggestionLaterIsKept(): void
    {
        $this->store->record($this->observationId, 'model', '2026-11-12', null);
        $row = $this->rows->rows($this->observationId)['model'] ?? [];
        self::assertSame('0', SuggestionTableRows::text($row['has_suggestion'] ?? null));
        self::assertNull($row['category_code'] ?? null);

        $this->store->record($this->observationId, 'model', self::TODAY, $this->suggestion('statistics', 0.5));

        self::assertSame('statistics', $this->rows->rows($this->observationId)['model']['category_code'] ?? null);
    }

    public function testTheDueRuleReadsTheStoredRows(): void
    {
        $limits = ['catalog' => 0, 'model' => 3, 'other' => 3];
        $this->store->record($this->observationId, 'catalog', self::TODAY, null);
        foreach (['2026-11-10', '2026-11-11', '2026-11-12'] as $day) {
            $this->store->record($this->observationId, 'model', $day, null);
        }

        self::assertSame(['other'], $this->store->dueAdvisors($this->observationId, $limits, self::TODAY));
        self::assertSame(
            ['catalog', 'other'],
            $this->store->dueAdvisors($this->observationId, $limits, '2026-11-15')
        );
    }

    public function testTheRepositoryReadsTheSuggestionsBackBestFirst(): void
    {
        $this->store->record($this->observationId, 'model', self::TODAY, $this->suggestion('marketing', 0.9));
        $this->store->record(
            $this->observationId,
            'catalog',
            self::TODAY,
            $this->suggestion('statistics', 1.0, 'catalog')
        );
        $this->store->record($this->observationId, 'nothing', self::TODAY, null);
        $repository = $this->objectManager->get(SuggestionRepositoryInterface::class);
        self::assertInstanceOf(SuggestionRepositoryInterface::class, $repository);

        $suggestions = $repository->forObservation($this->observationId);

        self::assertSame(['catalog', 'model'], [$suggestions[0]->getAdvisor(), $suggestions[1]->getAdvisor()]);
        self::assertCount(2, $suggestions);
        self::assertSame(0.9, $repository->get($this->observationId, 'model')->getConfidence());
        self::assertSame('_cc_obs_test_Store_*', $suggestions[0]->getPattern());
    }

    public function testTheRowsGoWithTheirObservation(): void
    {
        $this->store->record($this->observationId, 'model', self::TODAY, $this->suggestion('statistics', 0.5));

        $this->rows->removeObservations([$this->observationId]);

        self::assertSame([], $this->rows->rows($this->observationId));
    }

    public function testTheStoreSeesTheTestsOwnTransaction(): void
    {
        self::assertTrue($this->store->inTransaction());
    }

    private function suggestion(string $categoryCode, float $confidence, string $advisor = 'model'): SuggestionInterface
    {
        $observations = $this->objectManager->get(ObservationRepositoryInterface::class);
        $factory = $this->objectManager->get(SuggestionFactoryInterface::class);
        self::assertInstanceOf(ObservationRepositoryInterface::class, $observations);
        self::assertInstanceOf(SuggestionFactoryInterface::class, $factory);

        return $factory->create(
            $observations->getById($this->observationId),
            $advisor,
            $categoryCode,
            '_cc_obs_test_Store_*',
            $confidence,
            true,
            'Analytics Co',
            'https://analytics.example/privacy',
            "Counts visits.\nKeeps no name.",
            '2 years'
        );
    }
}
