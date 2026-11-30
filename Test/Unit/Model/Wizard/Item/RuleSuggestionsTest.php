<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTracker;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\RuleSuggestions;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\KnownTrackersFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\TrackerStoreFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\TrackersBlockingScenario;
use PHPUnit\Framework\TestCase;

/**
 * A rule is suggested once per provider of a declared or known tracker outside the essential category, unless a
 * stored rule or a contributed row covers that provider, or the provider sets a tracker the shop cannot work without;
 * the suggestion carries no address
 */
class RuleSuggestionsTest extends TestCase
{
    use TrackersBlockingScenario;

    public function testAProviderOfANonEssentialTrackerIsSuggestedOnceWithoutAnAddress(): void
    {
        $suggestions = $this->suggestions(
            [$this->tracker('_track_id', 'statistics', 'Sample Analytics')],
            [$this->entry('_track_ses', 'marketing', 'SAMPLE ANALYTICS')]
        );

        self::assertSame(
            [[
                'key' => 'provider:sample analytics',
                'title' => 'Sample Analytics',
                'kind' => 'script',
                'category' => 'statistics',
                'provider' => 'Sample Analytics',
                'reason' => 'known_tracker',
            ]],
            $suggestions->suggest([])
        );
    }

    public function testAProviderAStoredRuleCoversIsNotSuggested(): void
    {
        $suggestions = $this->suggestions([
            $this->tracker('_track_id', 'statistics', 'Sample Analytics'),
            $this->tracker('_vid', 'marketing', 'Sample Video'),
        ]);
        $named = new BlockingRuleFake(RuleTarget::ScriptSrc, 'tags.example.com/a.js', 'statistics', 'SAMPLE ANALYTICS');
        $served = (new BlockingRuleFake(RuleTarget::EmbedSrc, 'video.example.net/embed', 'marketing', 'Videos'))
            ->setProvider('Sample Video');

        self::assertSame([], $suggestions->suggest([$named, $served]));
    }

    public function testAProviderAContributedRowCoversIsNotSuggested(): void
    {
        $suggestions = $this->suggestions([
            $this->tracker('_ads', 'marketing', 'Sample Ads'),
            $this->tracker('_tag', 'marketing', 'Sample tags'),
            $this->tracker('_px', 'marketing', 'Sample Pixel'),
        ]);

        self::assertSame([], $suggestions->suggest([]), 'a row covers by its provider and by its title');
    }

    public function testAnEssentialTrackerIsNotSuggested(): void
    {
        $suggestions = $this->suggestions(
            [$this->tracker('_sec', 'necessary', 'Sample Security')],
            [$this->entry('_sec_id', 'statistics', 'Sample Security')]
        );

        self::assertSame(
            ['statistics'],
            array_column($suggestions->suggest([]), 'category'),
            'only its trackers outside the essential category count'
        );
        self::assertSame([], $this->suggestions([$this->tracker('_sec', 'necessary', 'Sample Security')])->suggest([]));
    }

    public function testTheShopItselfAndTrackersWithoutAProviderAreNotSuggested(): void
    {
        $required = $this->tracker('form_key', 'necessary', 'This shop')->requiredAs(true);

        $suggestions = $this->suggestions([
            $required,
            $this->tracker('store', 'preferences', 'This shop'),
            $this->tracker('loyalty_tier', 'preferences', ''),
        ]);

        self::assertSame([], $suggestions->suggest([]));
    }

    /**
     * Suggestions over the trackers and entries given, the scenario's categories and contributed rows
     *
     * @param list<TrackerFake> $trackers
     * @param list<KnownTracker> $entries
     * @return RuleSuggestions
     */
    private function suggestions(array $trackers, array $entries = []): RuleSuggestions
    {
        $store = new TrackerStoreFake($this->categoryCodes());
        foreach ($trackers as $tracker) {
            $store->hold($tracker);
        }

        return new RuleSuggestions(
            $store,
            new KnownTrackersFake($store, $entries),
            new CategoryRepositoryFake([
                new CategoryFake('necessary', true),
                new CategoryFake('preferences'),
                new CategoryFake('statistics'),
                new CategoryFake('marketing'),
            ]),
            $this->switches()
        );
    }

    private function tracker(string $pattern, string $category, string $provider): TrackerFake
    {
        return new TrackerFake(
            $pattern,
            StorageKind::Cookie,
            $category,
            $provider,
            '',
            false,
            TrackerInterface::ORIGIN_MANUAL
        );
    }

    private function entry(string $pattern, string $category, string $provider): KnownTracker
    {
        return new KnownTracker(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            $pattern,
            StorageKind::Cookie,
            $category,
            $provider,
            '',
            'Does something.',
            '1 day',
            false
        );
    }
}
