<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSources;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Suggestion\CatalogueAdvisor;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DeclaredTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerMatcherFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\AdviceFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The catalogue advisor proposes the matching entry of the catalogue pool, by the matcher's precedence and for the
 * observation's storage kind, as the entry stands
 */
class CatalogueAdvisorTest extends TestCase
{
    /**
     * @var KnownTrackerFactoryFake
     */
    private KnownTrackerFactoryFake $entries;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->entries = new KnownTrackerFactoryFake();
        $this->logger = new LoggerFake();
    }

    public function testItIsTheCatalogueWithoutAnAttemptLimit(): void
    {
        $advisor = $this->advisor([]);

        self::assertSame('catalog', $advisor->getCode());
        self::assertSame(0, $advisor->getMaxAttempts());
    }

    public function testAnExactEntryBeatsAWildcardOne(): void
    {
        $advisor = $this->advisor([
            'one' => new KnownTrackerSourceFake('one', [
                $this->entries->create('_vx*', StorageKind::Cookie, 'marketing', 'Wide', '', 'Wide.', '1 day', false),
                $this->entries
                    ->create('_vx', StorageKind::Cookie, 'statistics', 'Exact', '', 'Exact.', '2 years', false),
            ]),
        ]);

        $advice = $advisor->advise(Observations::observation(4, '_vx'));

        self::assertSame(AdviceOutcome::Suggested, $advice->getOutcome());
        self::assertSame('_vx', $advice->getSuggestion()?->getPattern());
        self::assertSame('statistics', $advice->getSuggestion()->getCategoryCode());
    }

    public function testAWildcardEntryIsProposedWithItsOwnPatternAndEveryFieldAsDeclared(): void
    {
        $advisor = $this->advisor([
            'one' => new KnownTrackerSourceFake('one', [
                $this->entries->create(
                    '_vx_*',
                    StorageKind::Cookie,
                    'statistics',
                    'Analytics Co',
                    'https://analytics.example/privacy',
                    'Distinguishes visitors.',
                    '2 years',
                    false
                ),
            ]),
        ]);

        $suggestion = $advisor->advise(Observations::observation(4, '_vx_ABC'))->getSuggestion();

        self::assertNotNull($suggestion);
        self::assertSame(4, $suggestion->getObservationId());
        self::assertSame('catalog', $suggestion->getAdvisor());
        self::assertSame('_vx_*', $suggestion->getPattern());
        self::assertSame('Analytics Co', $suggestion->getProvider());
        self::assertSame('https://analytics.example/privacy', $suggestion->getProviderUrl());
        self::assertSame('Distinguishes visitors.', $suggestion->getPurpose());
        self::assertSame('2 years', $suggestion->getRetention());
        self::assertSame(1.0, $suggestion->getConfidence());
        self::assertFalse($suggestion->isEstimated());
    }

    public function testTheStorageKindMatters(): void
    {
        $advisor = $this->advisor([
            'one' => new KnownTrackerSourceFake('one', [
                $this->entries->entry('mage-cache-storage', StorageKind::LocalStorage),
            ]),
        ]);

        self::assertSame(
            AdviceOutcome::Nothing,
            $advisor->advise(Observations::observation(1, 'mage-cache-storage'))->getOutcome()
        );
        self::assertSame(
            AdviceOutcome::Suggested,
            $advisor->advise(Observations::observation(2, 'mage-cache-storage', StorageKind::LocalStorage))
                ->getOutcome()
        );
    }

    public function testANameNoEntryMatchesIsNothing(): void
    {
        $advisor = $this->advisor(['one' => new KnownTrackerSourceFake('one', [$this->entries->entry('_vx')])]);

        $advice = $advisor->advise(Observations::observation(1, '_vy'));

        self::assertSame(AdviceOutcome::Nothing, $advice->getOutcome());
        self::assertNull($advice->getSuggestion());
    }

    public function testACatalogueThatThrowsIsSkippedAndLoggedAndTheOthersStillAnswer(): void
    {
        $advisor = $this->advisor([
            'broken' => new KnownTrackerSourceFake('broken', [$this->entries->entry('_vx')], new \RuntimeException()),
            'working' => new KnownTrackerSourceFake('working', [$this->entries->entry('_vy')]),
        ]);

        self::assertSame(AdviceOutcome::Nothing, $advisor->advise(Observations::observation(1, '_vx'))->getOutcome());
        self::assertSame(
            AdviceOutcome::Suggested,
            $advisor->advise(Observations::observation(2, '_vy'))->getOutcome()
        );
        self::assertCount(1, $this->logger->records);
        self::assertSame('broken', $this->logger->records[0]['context']['source']);
    }

    public function testAnEntryTheSuggestionRefusesIsNothing(): void
    {
        $advisor = $this->advisor([
            'one' => new KnownTrackerSourceFake('one', [
                $this->entries
                    ->create('_vx', StorageKind::Cookie, 'statistics', 'Co <b>', '', 'Counts.', '1 day', false),
            ]),
        ]);

        self::assertSame(AdviceOutcome::Nothing, $advisor->advise(Observations::observation(1, '_vx'))->getOutcome());
    }

    /**
     * @param array<string, KnownTrackerSourceInterface> $sources
     */
    private function advisor(array $sources): CatalogueAdvisor
    {
        return new CatalogueAdvisor(
            new KnownTrackerSources(new CategoryCodeGrammar(), $this->logger, $sources),
            new TrackerPatternFactoryFake(),
            new DeclaredTrackerFactoryFake(),
            new TrackerMatcherFactoryFake(),
            new SuggestionFactoryFake(),
            new AdviceFactoryFake()
        );
    }
}
