<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFacts;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdict;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\DecidingWorld;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionTableFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The suggestion policy: each condition on its own, built so that only it applies; the order, with neighbouring
 * conditions both true; which suggestion is chosen; and the edges of the threshold, the wildcard and the provider
 *
 * The starting point declares: an advisor's exact proposal for a statistics cookie at 0.9, a known provider, seen
 * on three days, automatic declaration on with its defaults. Each case changes what it names.
 */
class SuggestionPolicyTest extends TestCase
{
    private const DAY = '2026-11-14';
    private const NAME = '_vx';

    /**
     * @var DecidingWorld
     */
    private DecidingWorld $world;

    /**
     * @var array{name: string, days: int, barred: bool, status: ObservationStatus}
     */
    private array $observation = [
        'name' => self::NAME,
        'days' => 3,
        'barred' => false,
        'status' => ObservationStatus::Waiting,
    ];

    protected function setUp(): void
    {
        $this->world = new DecidingWorld(new Observations(), new SuggestionTableFake());
    }

    public function testTheStartingPointDeclaresTheSuggestion(): void
    {
        $verdict = $this->decide([$this->suggestion()]);

        self::assertSame(SuggestionVerdict::DECLARE, $verdict->getKind());
        self::assertSame('declare', $verdict->getCode());
        self::assertSame('model', $verdict->getSuggestion()?->getAdvisor());
    }

    public function testANameADeclaredTrackerAlreadyMatchesIsClosed(): void
    {
        $this->world->declared->patterns = ['_v*'];

        $verdict = $this->decide([$this->suggestion()]);

        self::assertSame(SuggestionVerdict::CLOSE, $verdict->getKind());
        self::assertSame('close', $verdict->getCode());
        self::assertNull($verdict->getSuggestion());
    }

    public function testNoSuggestionWaits(): void
    {
        self::assertSame('no_suggestion', $this->decide([])->getCode());
    }

    public function testAutomaticDeclarationSwitchedOffWaits(): void
    {
        $this->world->settings->autoDeclare = false;

        self::assertSame('auto_off', $this->decide([$this->suggestion()])->getCode());
    }

    public function testABarredObservationWaits(): void
    {
        $this->observation['barred'] = true;

        self::assertSame('barred', $this->decide([$this->suggestion()])->getCode());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function notActive(): array
    {
        return ['inactive' => ['retired'], 'unknown' => ['vanished']];
    }

    #[DataProvider('notActive')]
    public function testACategoryCodeThatIsNotAnActiveCategoryWaits(string $code): void
    {
        self::assertSame('category_unknown', $this->decide([$this->suggestion(categoryCode: $code)])->getCode());
    }

    public function testTheEssentialCategoryWaitsWhateverTheConfidenceAndWhoeverTheAdvisor(): void
    {
        self::assertSame('essential', $this->decide([$this->suggestion(categoryCode: 'necessary')])->getCode());
        self::assertSame(
            'essential',
            $this->decide([$this->suggestion('catalog', 'necessary', confidence: 1.0)])->getCode()
        );
    }

    public function testEssentialIsReadFromTheCategoriesNotFromTheSuggestion(): void
    {
        $this->world->categories[] = new CategoryFake('own_core', true, true);

        self::assertSame('essential', $this->decide([$this->suggestion(categoryCode: 'own_core')])->getCode());
    }

    public function testAConfidenceBelowTheThresholdWaits(): void
    {
        self::assertSame('below_threshold', $this->decide([$this->suggestion(confidence: 0.6)])->getCode());
    }

    public function testAThresholdOfExactlyTheConfidenceDeclaresAndOneThousandthBelowWaits(): void
    {
        $this->world->settings->threshold = 0.85;

        self::assertSame('declare', $this->decide([$this->suggestion(confidence: 0.85)])->getCode());
        self::assertSame('below_threshold', $this->decide([$this->suggestion(confidence: 0.849)])->getCode());
    }

    public function testAnotherAdvisorsWildcardWaits(): void
    {
        self::assertSame('wildcard', $this->decide([$this->suggestion(pattern: '_v*')])->getCode());
    }

    public function testTheCataloguesWildcardDeclares(): void
    {
        self::assertSame('declare', $this->decide([$this->suggestion('catalog', pattern: '_v*')])->getCode());
    }

    public function testAProviderNoCatalogueAndNoReviewedTrackerCarriesWaits(): void
    {
        self::assertSame('provider_unknown', $this->decide([$this->suggestion(provider: 'Invented Inc')])->getCode());
    }

    public function testAnEmptyProviderWaitsEvenWhenSomethingKnownIsEmpty(): void
    {
        $this->world->providers->providers = ['', '  ', 'Known Ltd'];

        self::assertSame('provider_unknown', $this->decide([$this->suggestion(provider: '')])->getCode());
        self::assertSame('provider_unknown', $this->decide([$this->suggestion(provider: '   ')])->getCode());
    }

    public function testProvidersAreComparedTrimmedAndCaseInsensitively(): void
    {
        $this->world->providers->providers = ['  known ltd '];

        self::assertSame('declare', $this->decide([$this->suggestion(provider: 'KNOWN LTD')])->getCode());
    }

    public function testANameSeenOnFewerDaysThanTheMinimumWaits(): void
    {
        $this->observation['days'] = 1;

        self::assertSame('too_few_days', $this->decide([$this->suggestion()])->getCode());
    }

    public function testARunThatDeclaredItsCapWaits(): void
    {
        $this->world->settings->runCap = 2;
        $facts = $this->world->create(self::DAY);
        $facts->recordDeclaration();
        $facts->recordDeclaration();

        self::assertSame('run_cap', $this->decide([$this->suggestion()], $facts)->getCode());
    }

    public function testARunCapOfZeroDeclaresNothing(): void
    {
        $this->world->settings->runCap = 0;

        self::assertSame('run_cap', $this->decide([$this->suggestion()])->getCode());
    }

    public function testADayThatSawItsCapWaitsAndCountsDeclarationsUndoneSince(): void
    {
        $this->world->settings->dayCap = 2;
        $this->world->table->put(7, 'model', 1, self::DAY);
        $this->world->table->put(8, 'model', 1, self::DAY);
        $this->world->table->autoDeclaredOn = [7 => ['model' => self::DAY], 8 => ['model' => self::DAY]];

        self::assertSame('day_cap', $this->decide([$this->suggestion()])->getCode());
    }

    public function testAnotherDaysDeclarationsDoNotCount(): void
    {
        $this->world->settings->dayCap = 1;
        $this->world->table->autoDeclaredOn = [7 => ['model' => '2026-11-13']];

        self::assertSame('declare', $this->decide([$this->suggestion()])->getCode());
    }

    /**
     * Neighbouring conditions both true: the earlier one is the reason
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function neighbours(): array
    {
        return [
            'tracked, no suggestion' => ['tracked+none', 'close'],
            'no suggestion, off' => ['none+off', 'no_suggestion'],
            'off, barred' => ['off+barred', 'auto_off'],
            'barred, inactive category' => ['barred+inactive', 'barred'],
            'inactive essential category' => ['inactive essential', 'category_unknown'],
            'essential, below the threshold' => ['essential+low', 'essential'],
            'below the threshold, wildcard' => ['low+wildcard', 'below_threshold'],
            'wildcard, unknown provider' => ['wildcard+provider', 'wildcard'],
            'unknown provider, too few days' => ['provider+days', 'provider_unknown'],
            'too few days, run cap' => ['days+run cap', 'too_few_days'],
            'run cap, day cap' => ['run cap+day cap', 'run_cap'],
        ];
    }

    #[DataProvider('neighbours')]
    public function testTheFirstReasonInTheOrderWins(string $case, string $expected): void
    {
        $arguments = $this->arrange($case);
        $suggestions = str_contains($case, 'none') ? [] : [$this->suggestion(
            'model',
            $arguments['categoryCode'] ?? 'statistics',
            $arguments['pattern'] ?? self::NAME,
            $arguments['confidence'] ?? 0.9,
            $arguments['provider'] ?? 'Known Ltd'
        )];

        self::assertSame($expected, $this->decide($suggestions)->getCode());
    }

    public function testTheDayCapIsNotReadForASuggestionThatFailsAnEarlierCheck(): void
    {
        $this->observation['days'] = 1;

        $this->decide([$this->suggestion()]);

        self::assertSame([], $this->world->table->autoDeclaredCalls);
    }

    public function testTheCataloguesSuggestionIsChosenOverAMoreConfidentOne(): void
    {
        $verdict = $this->decide([
            $this->suggestion('model', confidence: 1.0),
            $this->suggestion('catalog', 'preferences', confidence: 1.0),
        ]);

        self::assertSame('catalog', $verdict->getSuggestion()?->getAdvisor());
    }

    public function testOtherwiseTheHighestConfidenceIsChosenAndTiesGoToTheAdvisorCodeFirstInTheAlphabet(): void
    {
        $chosen = $this->decide([
            $this->suggestion('zeta', confidence: 0.95),
            $this->suggestion('alpha', confidence: 0.9),
            $this->suggestion('beta', confidence: 0.95),
        ])->getSuggestion();

        self::assertSame('beta', $chosen?->getAdvisor());
    }

    public function testTheChosenSuggestionIsTheOneChecked(): void
    {
        $verdict = $this->decide([
            $this->suggestion('model', confidence: 0.99, provider: 'Invented Inc'),
            $this->suggestion('other', confidence: 0.9),
        ]);

        self::assertSame('provider_unknown', $verdict->getCode());
    }

    /**
     * Set up what the case names, and return the suggestion's arguments it needs
     *
     * @return array{categoryCode?: string, pattern?: string, confidence?: float, provider?: string}
     */
    private function arrange(string $case): array
    {
        $arguments = [];
        foreach (explode('+', $case) as $part) {
            $arguments += $this->condition($part);
        }

        return $arguments;
    }

    /**
     * @return array{categoryCode?: string, pattern?: string, confidence?: float, provider?: string}
     */
    private function condition(string $part): array
    {
        $conditions = [
            'tracked' => function (): array {
                $this->world->declared->patterns = [self::NAME];

                return [];
            },
            'none' => static fn (): array => [],
            'off' => function (): array {
                $this->world->settings->autoDeclare = false;

                return [];
            },
            'barred' => function (): array {
                $this->observation['barred'] = true;

                return [];
            },
            'inactive' => static fn (): array => ['categoryCode' => 'retired'],
            'inactive essential' => function (): array {
                $this->world->categories[0] = new CategoryFake('necessary', true, false);

                return ['categoryCode' => 'necessary'];
            },
            'essential' => static fn (): array => ['categoryCode' => 'necessary'],
            'low' => static fn (): array => ['confidence' => 0.5],
            'wildcard' => static fn (): array => ['pattern' => '_v*'],
            'provider' => static fn (): array => ['provider' => 'Invented Inc'],
            'days' => function (): array {
                $this->observation['days'] = 1;

                return [];
            },
            'run cap' => function (): array {
                $this->world->settings->runCap = 0;

                return [];
            },
            'day cap' => function (): array {
                $this->world->settings->dayCap = 0;

                return [];
            },
        ];

        return $conditions[$part]();
    }

    /**
     * The verdict for the test's observation
     *
     * @param list<SuggestionInterface> $suggestions
     */
    private function decide(array $suggestions, ?PolicyFacts $facts = null): SuggestionVerdict
    {
        return $this->world->policy()->decide(
            $this->observationValue(),
            $suggestions,
            $facts ?? $this->world->create(self::DAY)
        );
    }

    private function observationValue(): ObservationInterface
    {
        return Observations::observation(
            1,
            $this->observation['name'],
            StorageKind::Cookie,
            $this->observation['status'],
            daysSeen: $this->observation['days'],
            barred: $this->observation['barred']
        );
    }

    private function suggestion(
        string $advisor = 'model',
        string $categoryCode = 'statistics',
        string $pattern = self::NAME,
        float $confidence = 0.9,
        string $provider = 'Known Ltd'
    ): SuggestionInterface {
        return $this->world->suggestions->create(
            $this->observationValue(),
            $advisor,
            $categoryCode,
            $pattern,
            $confidence,
            $advisor !== 'catalog',
            $provider
        );
    }
}
