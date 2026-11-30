<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentRecordSearchInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;
use Hryvinskyi\CookieConsent\Api\RecordQueryFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\RecordSearch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\RecordTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\SeededRecords;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The published search through the real container and the record table: each filter, the test-mode records left
 * out unless asked for, the cursor, the capped count, and an index behind every filter combination
 *
 * The records are seeded in a period of their own, long before any real record, and every assertion on a list
 * filters by that period, so rows already in the table never count. Every row is rolled back with the test's
 * transaction.
 */
#[DbIsolation(true)]
class RecordSearchTest extends TestCase
{
    private const FROM = 1500000000;
    private const TO = self::FROM + 1000;

    /**
     * @var SeededRecords
     */
    private SeededRecords $seeded;

    /**
     * @var array<string, string> consent ids by name
     */
    private array $ids = [];

    protected function setUp(): void
    {
        $this->seeded = new SeededRecords();
        $this->ids['early accept, store 1'] = $this->seeded->write(null, 1, DecisionMethod::AcceptAll, self::FROM + 10);
        $this->ids['reject, store 1'] = $this->seeded->write(null, 1, DecisionMethod::RejectAll, self::FROM + 20);
        $this->ids['accept, store 2'] = $this->seeded->write(null, 2, DecisionMethod::AcceptAll, self::FROM + 30);
        $this->ids['reject, store 2'] = $this->seeded->write(null, 2, DecisionMethod::RejectAll, self::FROM + 40);
        $this->ids['test, store 1'] = $this->seeded->write(null, 1, DecisionMethod::AcceptAll, self::FROM + 50, true);
        $this->ids['after the period'] = $this->seeded->write(null, 1, DecisionMethod::AcceptAll, self::TO);
    }

    /**
     * @return array<string, array{int|null, DecisionMethod|null, list<string>}>
     */
    public static function filters(): array
    {
        return [
            'the period alone' => [
                null,
                null,
                ['reject, store 2', 'accept, store 2', 'reject, store 1', 'early accept, store 1'],
            ],
            'one store view' => [1, null, ['reject, store 1', 'early accept, store 1']],
            'one method' => [null, DecisionMethod::AcceptAll, ['accept, store 2', 'early accept, store 1']],
            'one store view and one method' => [2, DecisionMethod::RejectAll, ['reject, store 2']],
            'a method nobody chose' => [null, DecisionMethod::Withdraw, []],
        ];
    }

    /**
     * @param int|null $storeId
     * @param DecisionMethod|null $method
     * @param list<string> $expected names, newest first
     */
    #[DataProvider('filters')]
    public function testEachFilterNarrowsTheListAndTheCount(
        ?int $storeId,
        ?DecisionMethod $method,
        array $expected
    ): void {
        $query = $this->queries()->create(50, false, self::FROM, self::TO, $storeId, $method);

        $page = $this->search()->search($query);

        self::assertSame($this->named($expected), $this->consentIds($page));
        self::assertSame(count($expected), $page->getTotal());
        self::assertFalse($page->isTotalCapped());
        self::assertNull($page->getNextBefore());
    }

    public function testATestModeRecordIsHiddenUnlessAskedFor(): void
    {
        $hidden = $this->search()->search($this->queries()->create(50, false, self::FROM, self::TO));
        $shown = $this->search()->search($this->queries()->create(50, true, self::FROM, self::TO));

        self::assertNotContains($this->ids['test, store 1'], $this->consentIds($hidden));
        self::assertSame(4, $hidden->getTotal());
        self::assertSame($this->ids['test, store 1'], $this->consentIds($shown)[0]);
        self::assertTrue($shown->getRecords()[0]->isTest());
        self::assertSame(5, $shown->getTotal());
    }

    public function testTheCursorWalksThePagesNewestFirst(): void
    {
        $first = $this->search()->search($this->queries()->create(2, false, self::FROM, self::TO));
        $cursor = $first->getNextBefore();
        self::assertNotNull($cursor);
        $second = $this->search()->search($this->queries()->create(2, false, self::FROM, self::TO, before: $cursor));

        self::assertSame($this->named(['reject, store 2', 'accept, store 2']), $this->consentIds($first));
        self::assertSame($this->named(['reject, store 1', 'early accept, store 1']), $this->consentIds($second));
        self::assertNull($second->getNextBefore());
        self::assertSame(4, $first->getTotal(), 'The total ignores the cursor.');
        self::assertSame(4, $second->getTotal());
    }

    public function testACountPastItsCapStopsThereAndSaysSo(): void
    {
        $search = Bootstrap::getObjectManager()->create(RecordSearch::class, ['countCap' => 3]);
        self::assertInstanceOf(RecordSearch::class, $search);

        $page = $search->search($this->queries()->create(50, false, self::FROM, self::TO));

        self::assertSame(3, $page->getTotal());
        self::assertTrue($page->isTotalCapped());
        self::assertCount(4, $page->getRecords(), 'The cap bounds the count, never the page.');
    }

    public function testASeededRecordReadsBackWhereItWasMade(): void
    {
        $query = $this->queries()->create(1, false, self::FROM, self::TO, 2, DecisionMethod::RejectAll);

        $page = $this->search()->search($query);

        self::assertSame('/women.html', $page->getRecords()[0]->getPage());
        self::assertSame('banner', $page->getRecords()[0]->getSource()->value);
    }

    /**
     * @return array<string, array{bool, int|null, DecisionMethod|null}>
     */
    public static function combinations(): array
    {
        $combinations = [];
        foreach ([false, true] as $period) {
            foreach ([null, 1] as $storeId) {
                foreach ([null, DecisionMethod::AcceptAll] as $method) {
                    $name = sprintf(
                        '%s, %s, %s',
                        $period ? 'a period' : 'any time',
                        $storeId === null ? 'every store view' : 'one store view',
                        $method === null ? 'every method' : 'one method'
                    );
                    $combinations[$name] = [$period, $storeId, $method];
                }
            }
        }

        return $combinations;
    }

    #[DataProvider('combinations')]
    public function testEveryFilterCombinationReadsThroughAnIndex(
        bool $period,
        ?int $storeId,
        ?DecisionMethod $method
    ): void {
        $query = $this->queries()->create(
            12,
            false,
            $period ? self::FROM : null,
            $period ? self::TO : null,
            $storeId,
            $method
        );

        $statements = $this->statementsOf(fn () => $this->search()->search($query));

        self::assertCount(2, $statements, 'The page and the count, each filtered on the test flag.');
        foreach ($statements as $sql) {
            foreach ($this->rows()->connection()->fetchAll('EXPLAIN ' . $sql) as $plan) {
                self::assertIsArray($plan);
                if (($plan['table'] ?? null) === $this->rows()->table()) {
                    self::assertNotEmpty($plan['key'] ?? null, 'No index is used by: ' . $sql);
                }
            }
        }
    }

    /**
     * The search statements that filter on the test flag, as the connection ran them while the callable ran
     *
     * The rows of a page are read by primary key afterwards, without that filter, and are left out.
     *
     * @param callable(): mixed $run
     * @return list<string>
     */
    private function statementsOf(callable $run): array
    {
        $connection = $this->rows()->connection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);
        $profiler = $connection->getProfiler();
        $wasEnabled = $profiler->getEnabled();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $run();
            $profiles = $profiler->getQueryProfiles(null, true);
        } finally {
            $profiler->setEnabled($wasEnabled);
            $profiler->clear();
        }

        $statements = [];
        foreach (is_array($profiles) ? $profiles : [] as $profile) {
            self::assertInstanceOf(\Zend_Db_Profiler_Query::class, $profile);
            $sql = (string) $profile->getQuery();
            if (str_contains($sql, 'is_test = ')) {
                $statements[] = $sql;
            }
        }

        return $statements;
    }

    /**
     * @param list<string> $names
     * @return list<string>
     */
    private function named(array $names): array
    {
        return array_map(fn (string $name): string => $this->ids[$name], $names);
    }

    /**
     * @param RecordPageInterface $page
     * @return list<string>
     */
    private function consentIds(RecordPageInterface $page): array
    {
        return array_map(
            static fn (ConsentRecordInterface $record): string => $record->getConsentId(),
            $page->getRecords()
        );
    }

    private function search(): ConsentRecordSearchInterface
    {
        $search = Bootstrap::getObjectManager()->get(ConsentRecordSearchInterface::class);
        self::assertInstanceOf(ConsentRecordSearchInterface::class, $search);

        return $search;
    }

    private function queries(): RecordQueryFactoryInterface
    {
        $queries = Bootstrap::getObjectManager()->get(RecordQueryFactoryInterface::class);
        self::assertInstanceOf(RecordQueryFactoryInterface::class, $queries);

        return $queries;
    }

    private function rows(): RecordTableRows
    {
        $rows = Bootstrap::getObjectManager()->get(RecordTableRows::class);
        self::assertInstanceOf(RecordTableRows::class, $rows);

        return $rows;
    }
}
