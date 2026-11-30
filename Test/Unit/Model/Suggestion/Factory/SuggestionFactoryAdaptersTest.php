<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Factory;

use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionException;
use Hryvinskyi\CookieConsent\Model\Suggestion\Factory\AdviceFactoryAdapter;
use Hryvinskyi\CookieConsent\Model\Suggestion\Factory\AdvisingReportFactoryAdapter;
use Hryvinskyi\CookieConsent\Model\Suggestion\Factory\SuggestionFactoryAdapter;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\GeneratedSuggestionFactoryStandIn;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RecordingAdviceInterfaceFactory;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RecordingAdvisingReportInterfaceFactory;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RecordingSuggestionInterfaceFactory;
use PHPUnit\Framework\TestCase;

/**
 * Each adapter hands the generated factory every value under the constructor parameter's name, and leaves out the
 * key of a suggestion an advice does not carry
 */
class SuggestionFactoryAdaptersTest extends TestCase
{
    protected function setUp(): void
    {
        GeneratedSuggestionFactoryStandIn::standIn();
    }

    public function testASuggestionReachesTheGeneratedFactoryUnderItsParameterNames(): void
    {
        $generated = new RecordingSuggestionInterfaceFactory();
        $observation = Observations::observation(3, '_vx');

        $suggestion = (new SuggestionFactoryAdapter($generated))->create(
            $observation,
            'model',
            'statistics',
            '_vx',
            0.7,
            true,
            'Co',
            'https://co.example/',
            'Counts.',
            '1 day'
        );

        self::assertSame(
            [[
                'observation' => $observation,
                'advisor' => 'model',
                'categoryCode' => 'statistics',
                'pattern' => '_vx',
                'confidence' => 0.7,
                'estimated' => true,
                'provider' => 'Co',
                'providerUrl' => 'https://co.example/',
                'purpose' => 'Counts.',
                'retention' => '1 day',
            ]],
            $generated->created
        );
        self::assertSame(3, $suggestion->getObservationId());
    }

    public function testARefusedSuggestionIsNotCreated(): void
    {
        $this->expectException(InvalidSuggestionException::class);

        (new SuggestionFactoryAdapter(new RecordingSuggestionInterfaceFactory()))->create(
            Observations::observation(3, '_vx'),
            'model',
            'statistics',
            '_vy',
            0.7,
            true
        );
    }

    public function testAnAdviceWithoutASuggestionLeavesItsKeyOut(): void
    {
        $generated = new RecordingAdviceInterfaceFactory();
        $adapter = new AdviceFactoryAdapter($generated);
        $suggestion = (new SuggestionFactoryAdapter(new RecordingSuggestionInterfaceFactory()))->create(
            Observations::observation(3, '_vx'),
            'model',
            'statistics',
            '_vx',
            0.7,
            true
        );

        self::assertSame(AdviceOutcome::Nothing, $adapter->nothing()->getOutcome());
        self::assertSame(AdviceOutcome::Unavailable, $adapter->unavailable()->getOutcome());
        self::assertSame($suggestion, $adapter->suggested($suggestion)->getSuggestion());
        self::assertSame(
            [
                ['outcome' => AdviceOutcome::Nothing],
                ['outcome' => AdviceOutcome::Unavailable],
                ['outcome' => AdviceOutcome::Suggested, 'suggestion' => $suggestion],
            ],
            $generated->created
        );
    }

    public function testAReportReachesTheGeneratedFactoryUnderItsParameterNames(): void
    {
        $generated = new RecordingAdvisingReportInterfaceFactory();

        $report = (new AdvisingReportFactoryAdapter($generated))->create(4, 1, 'limit', 2);

        self::assertSame(
            [['observations' => 4, 'suggestions' => 1, 'stoppedBy' => 'limit', 'declared' => 2]],
            $generated->created
        );
        self::assertSame('limit', $report->getStoppedBy());
        self::assertSame(2, $report->getDeclared());
    }
}
