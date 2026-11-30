<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionRepository;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionTableFake;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

/**
 * The stored suggestions come back built again, best first; a row the factory refuses is absent
 */
class SuggestionRepositoryTest extends TestCase
{
    /**
     * @var SuggestionTableFake
     */
    private SuggestionTableFake $table;

    /**
     * @var Observations
     */
    private Observations $observations;

    /**
     * @var SuggestionRepository
     */
    private SuggestionRepository $repository;

    protected function setUp(): void
    {
        $this->table = new SuggestionTableFake();
        $this->observations = new Observations();
        $this->observations->add(1, '_vx_X1');
        $this->repository = new SuggestionRepository($this->table, $this->observations, new SuggestionFactoryFake());
    }

    public function testTheCataloguesComesFirstThenTheHigherConfidenceThenTheAdvisorsCode(): void
    {
        $this->table->put(1, 'zeta', 1, '2026-11-14', $this->columns('_vx_X1', 0.6));
        $this->table->put(1, 'alpha', 1, '2026-11-14', $this->columns('_vx_X1', 0.6));
        $this->table->put(1, 'model', 1, '2026-11-14', $this->columns('_vx_X1', 0.95));
        $this->table->put(1, 'catalog', 1, '2026-11-14', $this->columns('_vx_*', 0.5));
        $this->table->put(1, 'never', 2, '2026-11-14');

        self::assertSame(
            ['catalog', 'model', 'alpha', 'zeta'],
            array_map(
                static fn (SuggestionInterface $suggestion): string => $suggestion->getAdvisor(),
                $this->repository->forObservation(1)
            )
        );
    }

    public function testARowTheFactoryRefusesIsAbsent(): void
    {
        $this->table->put(1, 'model', 1, '2026-11-14', $this->columns('_vy', 0.9));
        $this->table->put(1, 'other', 1, '2026-11-14', ['purpose' => '<b>x</b>'] + $this->columns('_vx_X1', 0.9));
        $this->table->put(1, 'catalog', 1, '2026-11-14', $this->columns('_vx_X1', 1.0));

        $suggestions = $this->repository->forObservation(1);

        self::assertCount(1, $suggestions);
        self::assertSame('catalog', $suggestions[0]->getAdvisor());
    }

    public function testAnObservationThatDoesNotExistHasNone(): void
    {
        $this->table->put(9, 'catalog', 1, '2026-11-14', $this->columns('_vx_X1', 1.0));

        self::assertSame([], $this->repository->forObservation(9));
    }

    public function testOneAdvisorsSuggestionIsFoundByItsCode(): void
    {
        $this->table->put(1, 'model', 1, '2026-11-14', $this->columns('_vx_X1', 0.9));

        $suggestion = $this->repository->get(1, 'model');

        self::assertSame(1, $suggestion->getObservationId());
        self::assertSame('_vx_X1', $suggestion->getPattern());
        self::assertSame(0.9, $suggestion->getConfidence());
    }

    public function testAMissingSuggestionIsNoSuchEntity(): void
    {
        $this->table->put(1, 'model', 1, '2026-11-14');

        $this->expectException(NoSuchEntityException::class);

        $this->repository->get(1, 'model');
    }

    /**
     * @return array{category_code: string, pattern: string, provider: string, provider_url: string, purpose: string,
     *     retention: string, confidence: float, is_estimated: bool}
     */
    private function columns(string $pattern, float $confidence): array
    {
        return [
            'category_code' => 'statistics',
            'pattern' => $pattern,
            'provider' => 'Co',
            'provider_url' => '',
            'purpose' => 'Counts.',
            'retention' => '1 day',
            'confidence' => $confidence,
            'is_estimated' => true,
        ];
    }
}
