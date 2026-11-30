<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\Declaring\CatalogueTrackerDraft;
use Hryvinskyi\CookieConsent\Model\Suggestion\Declaring\ProposedTrackerDraft;
use Hryvinskyi\CookieConsent\Model\Suggestion\Declaring\TrackerDrafts;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueRule;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\AutoOffCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\BarredCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\CategoryUnknownCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\DayCapCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\DaysCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\EssentialCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\PolicyChecks;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\ProviderCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\RunCapCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\ThresholdCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\WildcardCheck;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFacts;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFactsFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionDecision;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionDeclarer;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionPolicy;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionRepository;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionStore;
use Hryvinskyi\CookieConsent\Model\Suggestion\Verdict\CloseVerdictAction;
use Hryvinskyi\CookieConsent\Model\Suggestion\Verdict\DeclareVerdictAction;
use Hryvinskyi\CookieConsent\Model\Suggestion\Verdict\WaitVerdictAction;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerMatcherFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\DecisionStampFactoryFake;

/**
 * Everything the deciding half talks to, as fakes over one inbox and one suggestion table, and the real classes
 * built on them
 *
 * The categories are the shipped four — `necessary` the essential one — and an inactive `retired`.
 */
class DecidingWorld implements PolicyFactsFactoryInterface
{
    /**
     * @var SuggestionSettingsFake
     */
    public SuggestionSettingsFake $settings;

    /**
     * @var KnownProvidersFake
     */
    public KnownProvidersFake $providers;

    /**
     * @var DeclaredTrackersStub
     */
    public DeclaredTrackersStub $declared;

    /**
     * @var TrackerStoreFake
     */
    public TrackerStoreFake $trackers;

    /**
     * @var InboxRowsFake
     */
    public InboxRowsFake $rows;

    /**
     * @var RecordingTrackerFactory
     */
    public RecordingTrackerFactory $trackerFactory;

    /**
     * @var KnownNamesFake
     */
    public KnownNamesFake $knownNames;

    /**
     * @var LoggerFake
     */
    public LoggerFake $logger;

    /**
     * @var SuggestionStore
     */
    public SuggestionStore $store;

    /**
     * @var SuggestionFactoryFake
     */
    public SuggestionFactoryFake $suggestions;

    /**
     * @var list<CategoryInterface>
     */
    public array $categories;

    public function __construct(public Observations $observations, public SuggestionTableFake $table)
    {
        $this->settings = new SuggestionSettingsFake(autoDeclare: true, minDays: 2);
        $this->providers = new KnownProvidersFake(['Known Ltd']);
        $this->declared = new DeclaredTrackersStub();
        $this->trackers = new TrackerStoreFake();
        $this->rows = new InboxRowsFake($observations, $this->trackers);
        $this->trackerFactory = new RecordingTrackerFactory();
        $this->knownNames = new KnownNamesFake();
        $this->logger = new LoggerFake();
        $this->store = new SuggestionStore($table, new DueRule());
        $this->suggestions = new SuggestionFactoryFake();
        $this->categories = [
            CategoryFake::shipped('necessary', true),
            CategoryFake::shipped('preferences'),
            CategoryFake::shipped('statistics'),
            CategoryFake::shipped('marketing'),
            new CategoryFake('retired', false, false),
        ];
    }

    public function create(string $day): PolicyFacts
    {
        return new PolicyFacts(
            $day,
            $this->settings,
            new CategoryRepositoryFake($this->categories),
            $this->providers,
            $this->store,
            $this->declared,
            new TrackerMatcherFactoryFake()
        );
    }

    public function policy(): SuggestionPolicy
    {
        return new SuggestionPolicy(
            new PolicyChecks(
                new AutoOffCheck(),
                new BarredCheck(),
                new CategoryUnknownCheck(),
                new EssentialCheck(),
                new ThresholdCheck(),
                new WildcardCheck(),
                new ProviderCheck(),
                new DaysCheck(),
                new RunCapCheck(),
                new DayCapCheck()
            ),
            new SuggestionVerdictFactoryFake()
        );
    }

    public function declarer(): SuggestionDeclarer
    {
        return new SuggestionDeclarer(
            new TrackerDrafts(
                new CatalogueTrackerDraft($this->trackerFactory),
                new ProposedTrackerDraft($this->trackerFactory)
            ),
            $this->trackers,
            $this->rows,
            $this->store,
            $this->knownNames,
            $this->logger,
            DecisionStampFactoryFake::stamps()
        );
    }

    public function repository(): SuggestionRepository
    {
        return new SuggestionRepository($this->table, $this->observations, $this->suggestions);
    }

    public function decision(): SuggestionDecision
    {
        return new SuggestionDecision(
            $this->repository(),
            $this->policy(),
            [
                'declare' => new DeclareVerdictAction($this->declarer()),
                'close' => new CloseVerdictAction($this->rows, $this->knownNames),
                'wait' => new WaitVerdictAction(),
            ]
        );
    }

    /**
     * Store a suggestion for the observation as the advising run would have, with the given details
     */
    public function propose(
        int $observationId,
        string $advisor,
        string $categoryCode,
        string $pattern,
        float $confidence = 0.9,
        string $provider = 'Known Ltd',
        string $purpose = 'Counts visits.',
        string $retention = '1 year'
    ): void {
        $this->table->put($observationId, $advisor, 1, '2026-11-13', [
            'category_code' => $categoryCode,
            'pattern' => $pattern,
            'provider' => $provider,
            'provider_url' => '',
            'purpose' => $purpose,
            'retention' => $retention,
            'confidence' => $confidence,
            'is_estimated' => $advisor !== 'catalog',
        ]);
    }
}
