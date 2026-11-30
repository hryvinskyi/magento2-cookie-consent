<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\Advice;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingReport;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An advice carries a suggestion exactly when it suggests something; a report counts from 0 and names a known reason
 */
class AdviceAndReportTest extends TestCase
{
    public function testASuggestedAdviceCarriesItsSuggestion(): void
    {
        $suggestion = (new SuggestionFactoryFake())->create(
            Observations::observation(1, '_vx'),
            'model',
            'statistics',
            '_vx',
            0.9,
            true
        );

        $advice = new Advice(AdviceOutcome::Suggested, $suggestion);

        self::assertSame(AdviceOutcome::Suggested, $advice->getOutcome());
        self::assertSame($suggestion, $advice->getSuggestion());
    }

    public function testASuggestedAdviceWithoutASuggestionIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Advice(AdviceOutcome::Suggested);
    }

    /**
     * @return array<string, array{0: AdviceOutcome}>
     */
    public static function withoutSuggestion(): array
    {
        return ['nothing' => [AdviceOutcome::Nothing], 'unavailable' => [AdviceOutcome::Unavailable]];
    }

    #[DataProvider('withoutSuggestion')]
    public function testAnAdviceThatSuggestsNothingCarriesNoSuggestion(AdviceOutcome $outcome): void
    {
        self::assertNull((new Advice($outcome))->getSuggestion());

        $this->expectException(\InvalidArgumentException::class);
        new Advice(
            $outcome,
            (new SuggestionFactoryFake())
                ->create(Observations::observation(1, '_vx'), 'model', 'stats', '_vx', 1.0, false)
        );
    }

    public function testAReportKeepsItsCounts(): void
    {
        $report = new AdvisingReport(3, 2, AdvisingReportInterface::STOPPED_TIME, 1);

        self::assertSame(3, $report->getObservations());
        self::assertSame(2, $report->getSuggestions());
        self::assertSame('time', $report->getStoppedBy());
        self::assertSame(1, $report->getDeclared());
        self::assertSame(0, (new AdvisingReport(0, 0, 'done'))->getDeclared());
    }

    /**
     * @return array<string, array{0: int, 1: int, 2: string, 3: int}>
     */
    public static function badReports(): array
    {
        return [
            'unknown reason' => [0, 0, 'tired', 0],
            'negative observations' => [-1, 0, 'done', 0],
            'negative suggestions' => [0, -1, 'done', 0],
            'negative declared' => [0, 0, 'done', -1],
        ];
    }

    #[DataProvider('badReports')]
    public function testAReportOutsideItsRulesIsRefused(
        int $observations,
        int $suggestions,
        string $stoppedBy,
        int $declared
    ): void {
        $this->expectException(\InvalidArgumentException::class);

        new AdvisingReport($observations, $suggestions, $stoppedBy, $declared);
    }
}
