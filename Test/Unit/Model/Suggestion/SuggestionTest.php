<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionReason;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Suggestion\Suggestion;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A suggestion is valid by construction: each refusal with its reason, in order, and a refused text is refused as
 * it was given rather than cleaned into something that passes
 */
class SuggestionTest extends TestCase
{
    /**
     * @var ObservationInterface
     */
    private ObservationInterface $observation;

    protected function setUp(): void
    {
        $this->observation = Observations::observation(7, '_vx_ABC123');
    }

    public function testAValidSuggestionKeepsEveryValueAsGiven(): void
    {
        $suggestion = $this->suggestion([
            'pattern' => '_vx_*',
            'provider' => ' Analytics Co ',
            'providerUrl' => 'https://analytics.example/privacy',
            'purpose' => "Counts visits.\nKeeps no name.",
            'retention' => '2 years',
            'confidence' => 0.85,
            'estimated' => true,
        ]);

        self::assertSame(7, $suggestion->getObservationId());
        self::assertSame('model', $suggestion->getAdvisor());
        self::assertSame('statistics', $suggestion->getCategoryCode());
        self::assertSame('_vx_*', $suggestion->getPattern());
        self::assertSame(' Analytics Co ', $suggestion->getProvider());
        self::assertSame('https://analytics.example/privacy', $suggestion->getProviderUrl());
        self::assertSame("Counts visits.\nKeeps no name.", $suggestion->getPurpose());
        self::assertSame('2 years', $suggestion->getRetention());
        self::assertSame(0.85, $suggestion->getConfidence());
        self::assertTrue($suggestion->isEstimated());
    }

    public function testTheTextsMayBeEmptyAndTheConfidenceMayBeEitherBound(): void
    {
        self::assertSame(0.0, $this->suggestion(['confidence' => 0.0])->getConfidence());
        $certain = $this->suggestion(['confidence' => 1.0, 'estimated' => false]);
        self::assertSame(1.0, $certain->getConfidence());
        self::assertFalse($certain->isEstimated());
        self::assertSame('', $certain->getProvider());
        self::assertSame('', $certain->getProviderUrl());
    }

    public function testTextsAtTheirLimitsInCharactersFit(): void
    {
        $suggestion = $this->suggestion([
            'provider' => str_repeat('é', 100),
            'purpose' => str_repeat('я', 1000),
            'retention' => str_repeat('ü', 100),
            'providerUrl' => 'https://a.example/' . str_repeat('p', 1024 - 18),
        ]);

        self::assertSame(100, mb_strlen($suggestion->getProvider()));
        self::assertSame(1024, strlen($suggestion->getProviderUrl()));
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: InvalidSuggestionReason}>
     */
    public static function refusals(): array
    {
        return [
            'advisor outside the grammar' => [['advisor' => 'Model'], InvalidSuggestionReason::AdvisorInvalid],
            'empty advisor' => [['advisor' => ''], InvalidSuggestionReason::AdvisorInvalid],
            'category outside the grammar' => [
                ['categoryCode' => 'stat istics'],
                InvalidSuggestionReason::CategoryCodeInvalid,
            ],
            'pattern outside the grammar' => [['pattern' => '_vx;x'], InvalidSuggestionReason::PatternInvalid],
            'pattern that does not match the name' => [
                ['pattern' => '_vy'],
                InvalidSuggestionReason::PatternMismatch,
            ],
            'pattern that differs only in case' => [
                ['pattern' => '_VX_ABC123'],
                InvalidSuggestionReason::PatternMismatch,
            ],
            'confidence above 1' => [['confidence' => 1.01], InvalidSuggestionReason::ConfidenceInvalid],
            'confidence below 0' => [['confidence' => -0.01], InvalidSuggestionReason::ConfidenceInvalid],
            'confidence not a number' => [['confidence' => NAN], InvalidSuggestionReason::ConfidenceInvalid],
            'confidence infinite' => [['confidence' => INF], InvalidSuggestionReason::ConfidenceInvalid],
            'provider too long' => [
                ['provider' => str_repeat('a', 101)],
                InvalidSuggestionReason::ProviderInvalid,
            ],
            'provider with markup' => [['provider' => '<b>Co</b>'], InvalidSuggestionReason::ProviderInvalid],
            'provider with a closing bracket' => [['provider' => 'Co >'], InvalidSuggestionReason::ProviderInvalid],
            'provider with a line feed' => [["provider" => "Co\nLtd"], InvalidSuggestionReason::ProviderInvalid],
            'provider with a C1 control' => [["provider" => "Co\u{0085}"], InvalidSuggestionReason::ProviderInvalid],
            'provider not UTF-8' => [["provider" => "Co\xC3"], InvalidSuggestionReason::ProviderInvalid],
            'link over http' => [
                ['providerUrl' => 'http://analytics.example/'],
                InvalidSuggestionReason::ProviderUrlInvalid,
            ],
            'link to a script' => [
                ['providerUrl' => 'javascript:alert(1)'],
                InvalidSuggestionReason::ProviderUrlInvalid,
            ],
            'link without a host' => [['providerUrl' => 'https://'], InvalidSuggestionReason::ProviderUrlInvalid],
            'link too long' => [
                ['providerUrl' => 'https://a.example/' . str_repeat('p', 1024 - 17)],
                InvalidSuggestionReason::ProviderUrlInvalid,
            ],
            'purpose too long' => [
                ['purpose' => str_repeat('a', 1001)],
                InvalidSuggestionReason::PurposeInvalid,
            ],
            'purpose with a script' => [
                ['purpose' => 'Counts <script>alert(1)</script>'],
                InvalidSuggestionReason::PurposeInvalid,
            ],
            'purpose with a carriage return' => [
                ['purpose' => "Counts\r\nvisits"],
                InvalidSuggestionReason::PurposeInvalid,
            ],
            'purpose with a tab' => [["purpose" => "Counts\tvisits"], InvalidSuggestionReason::PurposeInvalid],
            'retention too long' => [
                ['retention' => str_repeat('a', 101)],
                InvalidSuggestionReason::RetentionInvalid,
            ],
            'retention with a line feed' => [
                ["retention" => "2\nyears"],
                InvalidSuggestionReason::RetentionInvalid,
            ],
            'retention with markup' => [['retention' => '<i>2 years</i>'], InvalidSuggestionReason::RetentionInvalid],
        ];
    }

    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('refusals')]
    public function testEachRefusalCarriesItsReason(array $values, InvalidSuggestionReason $reason): void
    {
        try {
            $this->suggestion($values);
            self::fail('The suggestion was created.');
        } catch (InvalidSuggestionException $e) {
            self::assertSame($reason, $e->getReason());
        }
    }

    public function testAPatternOutsideTheGrammarCarriesThePatternsOwnReason(): void
    {
        try {
            $this->suggestion(['pattern' => '_vx**']);
            self::fail('The suggestion was created.');
        } catch (InvalidSuggestionException $e) {
            self::assertSame(InvalidSuggestionReason::PatternInvalid, $e->getReason());
            self::assertInstanceOf(InvalidPatternReason::class, $e->getPatternReason());
        }
    }

    public function testTheFirstFailureInOrderIsTheReason(): void
    {
        try {
            $this->suggestion(['categoryCode' => 'Bad', 'confidence' => 2.0, 'provider' => '<b>']);
            self::fail('The suggestion was created.');
        } catch (InvalidSuggestionException $e) {
            self::assertSame(InvalidSuggestionReason::CategoryCodeInvalid, $e->getReason());
        }
    }

    public function testTheMessageNamesTheReasonAndNoneOfTheRefusedValues(): void
    {
        try {
            $this->suggestion(['purpose' => '<img src=x onerror=alert(1)>']);
            self::fail('The suggestion was created.');
        } catch (InvalidSuggestionException $e) {
            self::assertStringContainsString('purpose_invalid', $e->getMessage());
            self::assertStringNotContainsString('onerror', $e->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    private function suggestion(array $values): Suggestion
    {
        $values += [
            'advisor' => 'model',
            'categoryCode' => 'statistics',
            'pattern' => '_vx_ABC123',
            'confidence' => 0.5,
            'estimated' => true,
            'provider' => '',
            'providerUrl' => '',
            'purpose' => '',
            'retention' => '',
        ];

        return new Suggestion(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            $this->observation,
            self::text($values['advisor']),
            self::text($values['categoryCode']),
            self::text($values['pattern']),
            is_float($values['confidence']) ? $values['confidence'] : 0.5,
            $values['estimated'] === true,
            self::text($values['provider']),
            self::text($values['providerUrl']),
            self::text($values['purpose']),
            self::text($values['retention'])
        );
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
