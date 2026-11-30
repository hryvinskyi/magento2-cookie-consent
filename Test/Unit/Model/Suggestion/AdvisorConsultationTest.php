<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisorConsultation;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueRule;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionStore;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\AdviceFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\ScriptedAdvisor;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionTableFake;
use PHPUnit\Framework\TestCase;

/**
 * One call to an advisor: what is recorded for each outcome, and what the core does with an answer it cannot trust
 */
class AdvisorConsultationTest extends TestCase
{
    private const TODAY = '2026-11-14';

    /**
     * @var SuggestionTableFake
     */
    private SuggestionTableFake $table;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    /**
     * @var SuggestionFactoryFake
     */
    private SuggestionFactoryFake $suggestions;

    /**
     * @var AdviceFactoryFake
     */
    private AdviceFactoryFake $advice;

    /**
     * @var AdvisorConsultation
     */
    private AdvisorConsultation $consultation;

    /**
     * @var ObservationInterface
     */
    private ObservationInterface $observation;

    protected function setUp(): void
    {
        $this->table = new SuggestionTableFake();
        $this->logger = new LoggerFake();
        $this->suggestions = new SuggestionFactoryFake();
        $this->advice = new AdviceFactoryFake();
        $this->consultation = new AdvisorConsultation(
            new SuggestionStore($this->table, new DueRule()),
            $this->suggestions,
            $this->logger
        );
        $this->observation = Observations::observation(5, '_vx');
    }

    public function testASuggestionIsBuiltAgainByTheCoreAndStored(): void
    {
        $outcome = $this->consult(fn (ObservationInterface $observation): AdviceInterface => $this->advice->suggested(
            $this->suggestions->create($observation, 'model', 'statistics', '_vx', 0.8, true)
        ));

        self::assertSame(AdviceOutcome::Suggested, $outcome);
        self::assertSame(2, $this->suggestions->calls);
        self::assertSame([[5, 'model', self::TODAY, true]], $this->table->records);
    }

    public function testNothingSpendsAnAttemptAndUnavailableRecordsNothing(): void
    {
        self::assertSame(AdviceOutcome::Nothing, $this->consult(fn (): AdviceInterface => $this->advice->nothing()));
        self::assertSame(
            AdviceOutcome::Unavailable,
            $this->consult(fn (): AdviceInterface => $this->advice->unavailable())
        );

        self::assertSame([[5, 'model', self::TODAY, false]], $this->table->records);
    }

    public function testASuggestionInAnotherAdvisorsNameIsDiscarded(): void
    {
        $outcome = $this->consult(fn (ObservationInterface $observation): AdviceInterface => $this->advice->suggested(
            $this->suggestions->create($observation, 'catalog', 'statistics', '_vx', 1.0, false)
        ));

        self::assertSame(AdviceOutcome::Nothing, $outcome);
        self::assertSame([[5, 'model', self::TODAY, false]], $this->table->records);
        self::assertStringContainsString('another advisor', $this->logger->records[0]['message']);
    }

    public function testASuggestionAnAdvisorBuiltItselfIsHeldToTheSameRules(): void
    {
        $forged = $this->forged('<script>alert(1)</script>');

        $outcome = $this->consult(fn (): AdviceInterface => $this->advice->suggested($forged));

        self::assertSame(AdviceOutcome::Nothing, $outcome);
        self::assertSame([[5, 'model', self::TODAY, false]], $this->table->records);
        self::assertStringContainsString('purpose_invalid', $this->logger->records[0]['message']);
        self::assertStringNotContainsString('script', var_export($this->logger->records, true));
    }

    public function testAnAdviceThatClaimsASuggestionWithoutOneCountsAsNothing(): void
    {
        $lying = new class implements AdviceInterface {
            public function getOutcome(): AdviceOutcome
            {
                return AdviceOutcome::Suggested;
            }

            public function getSuggestion(): ?SuggestionInterface
            {
                return null;
            }
        };

        self::assertSame(AdviceOutcome::Nothing, $this->consult(static fn (): AdviceInterface => $lying));
        self::assertSame([[5, 'model', self::TODAY, false]], $this->table->records);
    }

    /**
     * @param \Closure(ObservationInterface): AdviceInterface $step
     */
    private function consult(\Closure $step): AdviceOutcome
    {
        return $this->consultation->consult(
            'model',
            new ScriptedAdvisor('model', 3, [$step]),
            $this->observation,
            self::TODAY
        );
    }

    private function forged(string $purpose): SuggestionInterface
    {
        return new class ($purpose) implements SuggestionInterface {
            public function __construct(private readonly string $purpose)
            {
            }

            public function getObservationId(): int
            {
                return 5;
            }

            public function getAdvisor(): string
            {
                return 'model';
            }

            public function getCategoryCode(): string
            {
                return 'statistics';
            }

            public function getPattern(): string
            {
                return '_vx';
            }

            public function getProvider(): string
            {
                return '';
            }

            public function getProviderUrl(): string
            {
                return '';
            }

            public function getPurpose(): string
            {
                return $this->purpose;
            }

            public function getRetention(): string
            {
                return '';
            }

            public function getConfidence(): float
            {
                return 0.99;
            }

            public function isEstimated(): bool
            {
                return true;
            }
        };
    }
}
