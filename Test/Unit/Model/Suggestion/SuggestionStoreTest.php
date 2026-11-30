<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Model\Suggestion\DueRule;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionStore;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionTableFake;
use PHPUnit\Framework\TestCase;

/**
 * The due rule decides which advisors are due, in the order given; a record writes the suggestion's columns
 */
class SuggestionStoreTest extends TestCase
{
    private const TODAY = '2026-11-14';

    /**
     * @var SuggestionTableFake
     */
    private SuggestionTableFake $table;

    /**
     * @var SuggestionStore
     */
    private SuggestionStore $store;

    protected function setUp(): void
    {
        $this->table = new SuggestionTableFake();
        $this->store = new SuggestionStore($this->table, new DueRule());
    }

    public function testAnAdvisorNeverAskedIsDue(): void
    {
        self::assertSame(
            ['catalog', 'model'],
            $this->store->dueAdvisors(1, ['catalog' => 0, 'model' => 3], self::TODAY)
        );
    }

    public function testAnAdvisorAskedTodayIsNotDueAndOneAskedYesterdayIs(): void
    {
        $this->table->put(1, 'catalog', 4, self::TODAY);
        $this->table->put(1, 'model', 1, '2026-11-13');

        self::assertSame(['model'], $this->store->dueAdvisors(1, ['catalog' => 0, 'model' => 3], self::TODAY));
    }

    public function testAnAdvisorThatUsedUpItsAttemptsIsNotDueAndOneWithoutALimitAlwaysHasSome(): void
    {
        $this->table->put(1, 'model', 3, '2026-11-01');
        $this->table->put(1, 'catalog', 900, '2026-11-01');

        self::assertSame(['catalog'], $this->store->dueAdvisors(1, ['model' => 3, 'catalog' => 0], self::TODAY));
    }

    public function testAnAdvisorThatStoredASuggestionIsNeverDueAgain(): void
    {
        $this->table->put(1, 'catalog', 1, '2026-01-01', $this->columns());

        self::assertSame([], $this->store->dueAdvisors(1, ['catalog' => 0], self::TODAY));
    }

    public function testTheRowsOfAnotherObservationDoNotCount(): void
    {
        $this->table->put(2, 'catalog', 1, self::TODAY);

        self::assertSame(['catalog'], $this->store->dueAdvisors(1, ['catalog' => 0], self::TODAY));
    }

    public function testARecordWritesEverySuggestionColumn(): void
    {
        $suggestion = (new SuggestionFactoryFake())->create(
            Observations::observation(1, '_vx'),
            'model',
            'statistics',
            '_vx',
            0.75,
            true,
            'Analytics Co',
            'https://analytics.example/',
            'Counts visits.',
            '2 years'
        );

        $this->store->record(1, 'model', self::TODAY, $suggestion);

        self::assertSame(
            [
                'category_code' => 'statistics',
                'pattern' => '_vx',
                'provider' => 'Analytics Co',
                'provider_url' => 'https://analytics.example/',
                'purpose' => 'Counts visits.',
                'retention' => '2 years',
                'confidence' => 0.75,
                'is_estimated' => true,
            ],
            $this->table->rows[1]['model']['suggestion']
        );
    }

    public function testARecordWithoutASuggestionCountsTheAttemptOnly(): void
    {
        $this->store->record(1, 'model', self::TODAY, null);

        self::assertSame([[1, 'model', self::TODAY, false]], $this->table->records);
        self::assertFalse($this->table->rows[1]['model']['has_suggestion']);
    }

    public function testTheTransactionIsTheConnections(): void
    {
        self::assertFalse($this->store->inTransaction());
        $this->table->transaction = true;
        self::assertTrue($this->store->inTransaction());
    }

    /**
     * @return array{category_code: string, pattern: string, provider: string, provider_url: string, purpose: string,
     *     retention: string, confidence: float, is_estimated: bool}
     */
    private function columns(): array
    {
        return [
            'category_code' => 'statistics',
            'pattern' => '_vx',
            'provider' => '',
            'provider_url' => '',
            'purpose' => '',
            'retention' => '',
            'confidence' => 1.0,
            'is_estimated' => false,
        ];
    }
}
