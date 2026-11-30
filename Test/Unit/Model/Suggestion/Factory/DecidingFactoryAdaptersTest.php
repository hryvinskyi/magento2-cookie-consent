<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Factory;

use Hryvinskyi\CookieConsent\Model\Suggestion\Factory\PolicyFactsFactoryAdapter;
use Hryvinskyi\CookieConsent\Model\Suggestion\Factory\SuggestionVerdictFactoryAdapter;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdict;
use Hryvinskyi\CookieConsent\Model\Suggestion\WaitReason;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\DecidingWorld;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\GeneratedSuggestionFactoryStandIn;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RecordingPolicyFactsFactory;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RecordingSuggestionVerdictFactory;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionTableFake;
use PHPUnit\Framework\TestCase;

/**
 * The verdict's and the facts' adapters hand the generated factory each value under the constructor parameter's
 * name, and leave out a key with nothing to carry
 */
class DecidingFactoryAdaptersTest extends TestCase
{
    protected function setUp(): void
    {
        GeneratedSuggestionFactoryStandIn::standIn();
    }

    public function testEachVerdictReachesTheGeneratedFactoryWithOnlyTheKeysItCarries(): void
    {
        $generated = new RecordingSuggestionVerdictFactory();
        $adapter = new SuggestionVerdictFactoryAdapter($generated);
        $suggestion = (new SuggestionFactoryFake())->create(
            Observations::observation(1, '_vx'),
            'model',
            'statistics',
            '_vx',
            0.9,
            true
        );

        $declare = $adapter->declareSuggestion($suggestion);
        $close = $adapter->close();
        $wait = $adapter->wait(WaitReason::Essential);

        self::assertSame(
            [
                ['kind' => SuggestionVerdict::DECLARE, 'suggestion' => $suggestion],
                ['kind' => SuggestionVerdict::CLOSE],
                ['kind' => SuggestionVerdict::WAIT, 'reason' => WaitReason::Essential],
            ],
            $generated->created
        );
        self::assertSame('declare', $declare->getCode());
        self::assertSame('close', $close->getCode());
        self::assertSame('essential', $wait->getCode());
    }

    public function testTheFactsAreCreatedForTheirDayAlone(): void
    {
        $generated = new RecordingPolicyFactsFactory(new DecidingWorld(new Observations(), new SuggestionTableFake()));

        $facts = (new PolicyFactsFactoryAdapter($generated))->create('2026-11-14');

        self::assertSame([['day' => '2026-11-14']], $generated->created);
        self::assertSame('2026-11-14', $facts->getDay());
    }
}
