<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture;

use Hryvinskyi\CookieConsent\Api\AdviceFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;

/**
 * An advisor contributed for a test that answers from a script: for an observation the test named, the proposal
 * it set; for any other observation of the test, the default proposal when one is set; for every observation
 * the test did not make, nothing
 *
 * It answers through the core's own factories, so what it proposes is checked as any advisor's. A test may give an
 * observation something to do just before the answer, such as a person typing a tracker by hand.
 */
class ScriptedProposalAdvisor implements ObservationAdvisorInterface
{
    public const CODE = 'test_proposer';

    /**
     * @var list<int>
     */
    public array $asked = [];

    /**
     * Observation id → what to propose for it
     *
     * @var array<int, array{category: string, pattern: string|null, confidence: float, provider: string}>
     */
    private array $proposals = [];

    /**
     * What to propose for any other observation of the test; null for nothing
     *
     * @var array{category: string, pattern: string|null, confidence: float, provider: string}|null
     */
    private ?array $default = null;

    /**
     * Observation id → what happens just before the answer
     *
     * @var array<int, \Closure(): void>
     */
    private array $before = [];

    /**
     * @param AdviceFactoryInterface $advice
     * @param SuggestionFactoryInterface $suggestions
     */
    public function __construct(
        private readonly AdviceFactoryInterface $advice,
        private readonly SuggestionFactoryInterface $suggestions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getMaxAttempts(): int
    {
        return 3;
    }

    /**
     * @inheritDoc
     */
    public function advise(ObservationInterface $observation): AdviceInterface
    {
        $this->asked[] = $observation->getId();
        $before = $this->before[$observation->getId()] ?? null;
        if ($before !== null) {
            $before();
        }
        $proposal = $this->proposals[$observation->getId()] ?? $this->default;
        if ($proposal === null || !str_starts_with($observation->getName(), ObservationTableRows::PREFIX)) {
            return $this->advice->nothing();
        }

        return $this->advice->suggested($this->suggestions->create(
            $observation,
            self::CODE,
            $proposal['category'],
            $proposal['pattern'] ?? $observation->getName(),
            $proposal['confidence'],
            true,
            $proposal['provider'],
            '',
            'Set by the test.',
            '1 day'
        ));
    }

    /**
     * Propose this for the observation; the pattern is the observed name unless one is given
     *
     * @param int $observationId
     * @param string $category
     * @param float $confidence
     * @param string $provider
     * @param string|null $pattern
     * @return void
     */
    public function propose(
        int $observationId,
        string $category,
        float $confidence,
        string $provider,
        ?string $pattern = null
    ): void {
        $this->proposals[$observationId] = [
            'category' => $category,
            'pattern' => $pattern,
            'confidence' => $confidence,
            'provider' => $provider,
        ];
    }

    /**
     * Propose this for every observation of the test the script does not name, its name as the pattern
     *
     * @param string $category
     * @param float $confidence
     * @param string $provider
     * @return void
     */
    public function proposeForEveryOther(string $category, float $confidence, string $provider): void
    {
        $this->default = [
            'category' => $category,
            'pattern' => null,
            'confidence' => $confidence,
            'provider' => $provider,
        ];
    }

    /**
     * Do this just before answering about the observation
     *
     * @param int $observationId
     * @param \Closure(): void $step
     * @return void
     */
    public function before(int $observationId, \Closure $step): void
    {
        $this->before[$observationId] = $step;
    }
}
