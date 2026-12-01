<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Wizard\ContributedRuleSwitchInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTracker;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Data\TagManagement;
use Hryvinskyi\CookieConsent\Model\Observation\Observation;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Suggestion\Suggestion;
use Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitch;
use Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitches;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\BlockingEdits;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\BlockingSave;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\BlockingSlice;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\KnownTrackerAdditions;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\KnownTrackerKeys;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\RuleKinds;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\RuleSuggestions;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackerCategoryChanges;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackerEdits;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackersSave;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackersSlice;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\WaitingClassifications;
use Hryvinskyi\CookieConsent\Model\Wizard\RuleSourceCodes;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\RowsSection;
use Hryvinskyi\CookieConsent\Model\Wizard\SettingFlags;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DescribingRuleSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSourceDescriptionFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\CurrentLocaleTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\DraftFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\InboxFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\KnownTrackersFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ListQueryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ManagedRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\RuleStoreFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\SettingDescriptorsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\TrackerStoreFake;

/**
 * The shop of the Trackers and Blocking steps in the consent wizard's contract fixture
 * (`Test/_contract/consent-wizard.json`), every name neutral
 *
 * - Categories `necessary` (essential), `preferences`, `statistics`, `marketing`.
 * - Declared: the shop's own `form_key` (the store as provider, shown as "This shop"; required, so locked in
 *   Necessary), `_track_id` of Sample Analytics with a typed default text, the merchant's own `loyalty_tier`.
 * - Known, not declared: `_track_ses` of Sample Analytics and `_ads_click` of Sample Ads.
 * - Waiting in Observed, newest first: `chat_session` written by `widget.example.net` on every page, `ab_bucket` seen
 *   on `/checkout/cart` with the catalogue's suggestion `ab_*`; 57 in all.
 * - Stored rules: 3 "Sample videos" (two embed addresses, Sample Video), 4 "Chat widget" (a script, off, observed).
 * - Contributed rows: `sample` (Sample Ads, describes itself, editable, with fallbacks), `sample_paused` (switched off
 *   in Advanced settings) and `sample_managed` (its address covered by a module that loads the tags itself).
 *
 * The browser's tests read the same documents, so what the server's classes produce here is what the plug-in parses.
 */
trait TrackersBlockingScenario
{
    /**
     * @var TrackerStoreFake|null
     */
    private ?TrackerStoreFake $scenarioTrackers = null;

    /**
     * @var KnownTrackersFake|null
     */
    private ?KnownTrackersFake $scenarioKnown = null;

    /**
     * @var InboxFake|null
     */
    private ?InboxFake $scenarioInbox = null;

    /**
     * @var RuleStoreFake|null
     */
    private ?RuleStoreFake $scenarioRules = null;

    /**
     * @var LoggerFake|null
     */
    private ?LoggerFake $scenarioRowLogger = null;

    /**
     * The codes of the scenario's categories
     *
     * @return list<string>
     */
    private function categoryCodes(): array
    {
        return ['necessary', 'preferences', 'statistics', 'marketing'];
    }

    /**
     * The declared trackers
     *
     * @return TrackerStoreFake
     */
    private function trackerStore(): TrackerStoreFake
    {
        if ($this->scenarioTrackers === null) {
            $store = new TrackerStoreFake($this->categoryCodes());
            $store->hold(new TrackerFake(
                'form_key',
                StorageKind::Cookie,
                'necessary',
                TrackerInterface::PROVIDER_STORE,
                '',
                true,
                TrackerInterface::ORIGIN_CATALOG,
                null,
                true,
                'Protects forms against forged requests.',
                '1 day',
                1,
                TrackerInterface::SOURCE_KNOWN
            ));
            $track = new TrackerFake(
                '_track_id',
                StorageKind::Cookie,
                'statistics',
                'Sample Analytics',
                '',
                false,
                TrackerInterface::ORIGIN_CATALOG,
                null,
                true,
                'Tells visitors apart.',
                '1 year',
                7,
                TrackerInterface::SOURCE_KNOWN
            );
            $store->hold($track->setText(0, 'Tells visitors apart to count visits.', '2 years'));
            $loyalty = new TrackerFake(
                'loyalty_tier',
                StorageKind::Cookie,
                'preferences',
                '',
                '',
                false,
                TrackerInterface::ORIGIN_MANUAL,
                null,
                true,
                '',
                '',
                9,
                TrackerInterface::SOURCE_HAND
            );
            $store->hold(
                $loyalty->setText(0, 'Remembers the loyalty level, so the right prices are shown.', '30 days')
            );
            $this->scenarioTrackers = $store;
        }

        return $this->scenarioTrackers;
    }

    /**
     * The catalogue over the declared trackers
     *
     * @return KnownTrackersFake
     */
    private function knownTrackers(): KnownTrackersFake
    {
        return $this->scenarioKnown ??= new KnownTrackersFake($this->trackerStore(), [
            $this->knownEntry('_track_id', 'statistics', 'Sample Analytics', 'Tells visitors apart.', '1 year'),
            $this->knownEntry('_track_ses', 'statistics', 'Sample Analytics', 'Keeps the state of a visit.', '1 day'),
            $this->knownEntry(
                '_ads_click',
                'marketing',
                'Sample Ads',
                'Links ad clicks to later purchases.',
                '3 months'
            ),
        ]);
    }

    /**
     * The inbox over the declared trackers
     *
     * @return InboxFake
     */
    private function inbox(): InboxFake
    {
        if ($this->scenarioInbox === null) {
            $chat = new Observation(
                31,
                StorageKind::Cookie,
                'chat_session',
                ObservationStatus::Waiting,
                Evidence::Browser,
                3,
                '2026-11-10',
                '2026-11-14',
                '',
                'widget.example.net'
            );
            $bucket = new Observation(
                32,
                StorageKind::LocalStorage,
                'ab_bucket',
                ObservationStatus::Waiting,
                Evidence::Browser,
                1,
                '2026-11-12',
                '2026-11-12',
                '/checkout/cart'
            );
            $suggestion = new Suggestion(
                new TrackerPatternFactoryFake(),
                new CategoryCodeGrammar(),
                $bucket,
                TrackerInterface::ORIGIN_CATALOG,
                'statistics',
                'ab_*',
                1.0,
                false,
                'Sample Tests',
                '',
                'Keeps the visitor in the same test group between visits.',
                'Until cleared'
            );
            $this->scenarioInbox = new InboxFake($this->trackerStore(), [$chat, $bucket], [32 => $suggestion], 57);
        }

        return $this->scenarioInbox;
    }

    /**
     * The trackers item's slice over the scenario
     *
     * @return TrackersSlice
     */
    private function trackersSlice(): TrackersSlice
    {
        return new TrackersSlice(
            $this->trackerStore(),
            $this->knownTrackers(),
            new KnownTrackerKeys(),
            $this->inbox(),
            new ListQueryFactoryFake(),
            new CurrentLocaleTranslatorFake(),
            new StoreProviderFake([0 => 'This shop'])
        );
    }

    /**
     * The trackers item's save over the scenario
     *
     * @return TrackersSave
     */
    private function trackersSave(): TrackersSave
    {
        return new TrackersSave(
            new TrackerEdits(),
            new TrackerCategoryChanges($this->trackerStore()),
            new KnownTrackerAdditions($this->knownTrackers(), $this->trackerStore(), new KnownTrackerKeys()),
            new WaitingClassifications($this->inbox(), new DraftFactoryFake(), $this->inbox()),
            $this->trackersSlice()
        );
    }

    /**
     * The stored blocking rules
     *
     * @return RuleStoreFake
     */
    private function ruleStore(): RuleStoreFake
    {
        if ($this->scenarioRules === null) {
            $rules = new RuleStoreFake($this->categoryCodes());
            $videos = (new BlockingRuleFake(
                RuleTarget::EmbedSrc,
                'video.example.net/embed',
                'marketing',
                'Sample videos',
                true,
                3,
                RuleOrigin::Hand,
                1772528400
            ))->withPatterns(['video.example.net/embed', 'video-nocookie.example.net/embed']);
            $rules->hold($videos->setProvider('Sample Video'));
            $rules->hold(new BlockingRuleFake(
                RuleTarget::ScriptSrc,
                'widget.example.net/loader.js',
                'preferences',
                'Chat widget',
                false,
                4,
                RuleOrigin::Observed,
                1792060800
            ));
            $this->scenarioRules = $rules;
        }

        return $this->scenarioRules;
    }

    /**
     * The blocking item's slice over the scenario
     *
     * @return BlockingSlice
     */
    private function blockingSlice(): BlockingSlice
    {
        return new BlockingSlice(
            $this->ruleStore(),
            new RuleSuggestions(
                $this->trackerStore(),
                $this->knownTrackers(),
                new CategoryRepositoryFake([
                    new CategoryFake('necessary', true),
                    new CategoryFake('preferences'),
                    new CategoryFake('statistics'),
                    new CategoryFake('marketing'),
                ]),
                $this->switches()
            ),
            new RuleKinds()
        );
    }

    /**
     * The blocking item's save over the scenario
     *
     * @return BlockingSave
     */
    private function blockingSave(): BlockingSave
    {
        return new BlockingSave(
            new BlockingEdits(new RuleKinds()),
            $this->ruleStore(),
            $this->ruleStore(),
            $this->blockingSlice()
        );
    }

    /**
     * What the row pool and the rows section logged
     *
     * @return LoggerFake
     */
    private function rowLogger(): LoggerFake
    {
        return $this->scenarioRowLogger ??= new LoggerFake();
    }

    /**
     * The settings the scenario's rows name, at their paths
     *
     * @return SettingDescriptorsFake
     */
    private function rowDescriptors(): SettingDescriptorsFake
    {
        $keys = [
            'sample_mode', 'sample_category', 'sample_shared_mode', 'sample_shared_category', 'sample_enabled',
            'sample_tag_used', 'sample_paused_mode', 'sample_paused_category', 'sample_paused_enabled',
            'sample_managed_mode', 'sample_managed_category', 'sample_managed_enabled',
        ];
        $paths = [];
        foreach ($keys as $key) {
            $paths[$key] = 'sample/' . $key . '/value';
        }

        return new SettingDescriptorsFake(ContributedRuleSwitches::WIZARD_ID, $paths);
    }

    /**
     * The blocking rule source pool: the stored rules' source and the three contributed ones
     *
     * @return RuleSourceCodes
     */
    private function ruleSourceCodes(): RuleSourceCodes
    {
        $description = (new RuleSourceDescriptionFactoryFake())->create(
            'Sample tags',
            RuleSourceStatus::HeldBack,
            'marketing',
            'Held back until a visitor allows Marketing.',
            ['tags.example.net/tag.js']
        );

        return $this->sourceCodes([
            'own' => new BlockingRuleSourceFake('own'),
            'sample' => new DescribingRuleSourceFake('sample', [1 => $description, 2 => $description]),
            'sample_paused' => new BlockingRuleSourceFake('sample_paused'),
            'sample_managed' => new BlockingRuleSourceFake('sample_managed'),
        ]);
    }

    /**
     * The codes of a source pool
     *
     * @param array<string, BlockingRuleSourceInterface> $sources
     * @return RuleSourceCodes
     */
    private function sourceCodes(array $sources): RuleSourceCodes
    {
        $policy = (new PolicyFactoryFake())->create(ConsentModel::OptIn, 1, 86400, [
            (new PolicyCategoryFactoryFake())->create('necessary', true, 'Necessary', 'About'),
        ]);

        return new RuleSourceCodes(new RuleCollector(
            new StorefrontPolicyFake($policy),
            new PhraseTranslatorFake(),
            new RuleEntryFactoryFake(),
            new CategoryCodeGrammar(),
            new LoggerFake(),
            $sources
        ));
    }

    /**
     * The three contributed rows, as modules would declare them
     *
     * @return array<string, ContributedRuleSwitchInterface>
     */
    private function declaredRows(): array
    {
        $translator = new CurrentLocaleTranslatorFake();

        return [
            'sample' => new ContributedRuleSwitch(
                $translator,
                'sample',
                'Sample tags',
                'Sample Ads',
                ContributedRuleSwitchInterface::KIND_SCRIPT,
                ['tag' => 'tags.example.net/tag.js'],
                'sample_mode',
                'held',
                'told',
                'sample_category',
                'sample_shared_mode',
                'sample_shared_category',
                ['master' => 'sample_enabled', 'tag' => 'sample_tag_used'],
                'Loads on every page and is told the choice.'
            ),
            'sample_paused' => new ContributedRuleSwitch(
                $translator,
                'sample_paused',
                'Sample pixel',
                'Sample Pixel',
                ContributedRuleSwitchInterface::KIND_SCRIPT,
                ['pixel.example.net/p.js'],
                'sample_paused_mode',
                'held',
                'told',
                'sample_paused_category',
                '',
                '',
                ['sample_paused_enabled'],
                'Loads on every page and is told the choice.'
            ),
            'sample_managed' => new ContributedRuleSwitch(
                $translator,
                'sample_managed',
                'Sample site tags',
                'Sample Tags',
                ContributedRuleSwitchInterface::KIND_SCRIPT,
                ['tags.example.org'],
                'sample_managed_mode',
                'held',
                'told',
                'sample_managed_category',
                '',
                '',
                ['sample_managed_enabled'],
                ''
            ),
        ];
    }

    /**
     * The row pool over the scenario
     *
     * @param array<array-key, mixed>|null $rows the declared rows; the scenario's three when null
     * @return ContributedRuleSwitches
     */
    private function switches(?array $rows = null): ContributedRuleSwitches
    {
        return new ContributedRuleSwitches(
            $this->rowDescriptors(),
            $this->ruleSourceCodes(),
            $this->rowLogger(),
            $rows ?? $this->declaredRows()
        );
    }

    /**
     * The stored values of the rows' yes/no settings: every one on but `sample_paused_enabled`
     *
     * @param array<string, string> $values setting key to value, over the scenario's
     * @return ScopeConfigFake
     */
    private function rowSettings(array $values = []): ScopeConfigFake
    {
        $stored = [];
        foreach (array_replace(
            [
                'sample_enabled' => '1',
                'sample_tag_used' => '1',
                'sample_paused_enabled' => '0',
                'sample_managed_enabled' => '1',
            ],
            $values
        ) as $key => $value) {
            $stored['sample/' . $key . '/value'] = $value;
        }

        return new ScopeConfigFake($stored);
    }

    /**
     * The module that loads `tags.example.org` itself, on store view 2
     *
     * @return ManagedRowsFake
     */
    private function managedRows(): ManagedRowsFake
    {
        return new ManagedRowsFake([
            2 => [
                'addresses' => ['tags.example.org'],
                'management' => new TagManagement(
                    ['tags.example.org'],
                    'Sample Tag Manager',
                    'Its tags load through that module, which tells them the visitor\'s choice.'
                ),
            ],
        ]);
    }

    /**
     * The rows section over the scenario
     *
     * @param ContributedRuleSwitches|null $switches
     * @param ScopeConfigFake|null $settings
     * @param ManagedRowsFake|null $managedRows
     * @return RowsSection
     */
    private function rowsSection(
        ?ContributedRuleSwitches $switches = null,
        ?ScopeConfigFake $settings = null,
        ?ManagedRowsFake $managedRows = null
    ): RowsSection {
        return new RowsSection(
            $switches ?? $this->switches(),
            $this->ruleSourceCodes(),
            $managedRows ?? $this->managedRows(),
            new StorefrontStoresFake([1, 2]),
            new SettingFlags($this->rowDescriptors(), $settings ?? $this->rowSettings()),
            $this->rowLogger()
        );
    }

    /**
     * A catalogue entry
     *
     * @param string $pattern
     * @param string $category
     * @param string $provider
     * @param string $purpose
     * @param string $retention
     * @return KnownTracker
     */
    private function knownEntry(
        string $pattern,
        string $category,
        string $provider,
        string $purpose,
        string $retention
    ): KnownTracker {
        return new KnownTracker(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            $pattern,
            StorageKind::Cookie,
            $category,
            $provider,
            '',
            $purpose,
            $retention,
            false
        );
    }
}
