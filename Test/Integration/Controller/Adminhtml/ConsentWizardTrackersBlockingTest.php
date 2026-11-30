<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackersInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackers;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSources;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Rule\StoredRuleSource;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\BlockingSave;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\BlockingSlice;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\KnownTrackerAdditions;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\RuleSuggestions;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackersSave;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackersSlice;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SampleKnownTrackers;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\DecidingTableRows;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The consent wizard's trackers and blocking items saved through their endpoints, the real container and the
 * database
 *
 * The trackers save moves a declared tracker, declares two catalogue entries in one call and declares a waiting name
 * through the inbox; the same body again answers "already" for each row and creates nothing more; a tracker the
 * platform cannot work without is refused alone; nothing raises the policy revision. The blocking save creates a new
 * rule once however often it is sent, and switching a stored rule off takes its address out of the store's rules.
 * The parent class adds the access tests of the trackers endpoint; the blocking endpoint's are below.
 *
 * Declaring a waiting name commits its own transaction, which the isolating transaction cannot hold, so these tests
 * run without it and remove what they made in every case: the observations, trackers, change-log entries and rules
 * named with the test prefix or host; the rows hanging off them go with them. The test catalogue is the only
 * catalogue of the container while a test runs. The announced policy change is flushed afterwards, which cleans the
 * cached pages and rule sets the writes touched, as any admin save does.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(false)]
class ConsentWizardTrackersBlockingTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const TRACKERS = 'backend/cookieconsent/wizard_trackers/save';
    private const BLOCKING = 'backend/cookieconsent/wizard_blocking/save';
    private const PREFIX = ObservationTableRows::PREFIX . 'wiz_';
    private const HOST = 'ccwizard-test.example';

    /**
     * Services that hold the catalogue pool, built again around the test's catalogue
     */
    private const CATALOGUE_HOLDERS = [
        KnownTrackers::class,
        KnownTrackerAdditions::class,
        TrackersSlice::class,
        TrackersSave::class,
        RuleSuggestions::class,
        BlockingSlice::class,
        BlockingSave::class,
    ];

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @var string
     */
    protected $uri = self::TRACKERS;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Send requests the way the browser does, the parent's access tests included; the test catalogue is the pool
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanUp();
        $objectManager = $this->testObjectManager();
        $objectManager->addSharedInstance(
            $objectManager->create(KnownTrackerSources::class, [
                'sources' => [
                    'sample' => $objectManager->create(SampleKnownTrackers::class, ['prefix' => self::PREFIX]),
                ],
            ]),
            KnownTrackerSources::class
        );
        foreach (self::CATALOGUE_HOLDERS as $holder) {
            $objectManager->removeSharedInstance($holder);
        }
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['declared' => []]);
    }

    /**
     * Remove what the test made and put the catalogue pool back
     *
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $this->cleanUp();
        $objectManager = $this->testObjectManager();
        $objectManager->removeSharedInstance(KnownTrackerSources::class);
        foreach (self::CATALOGUE_HOLDERS as $holder) {
            $objectManager->removeSharedInstance($holder);
        }
        $this->policyChange()->flush();
        parent::tearDown();
    }

    public function testTheTrackersSaveStoresEachRowOnceAndRaisesNothing(): void
    {
        $moved = $this->tracker('moved', 'statistics');
        $locked = $this->lockedTracker('locked');
        $waiting = $this->observations()->insert(StorageKind::Cookie, self::PREFIX . 'seen');
        $keys = $this->knownKeys();
        self::assertCount(2, $keys, 'the test catalogue offers its two entries');
        $revision = $this->revision()->current();
        $body = [
            'declared' => [
                ['id' => $moved, 'category' => 'marketing'],
                ['id' => $locked, 'category' => 'statistics'],
            ],
            'known' => $keys,
            'classify' => [[
                'id' => $waiting,
                'category' => 'statistics',
                'purpose' => 'Keeps the visitor in the same test group between visits.',
                'provider' => 'Sample Tests',
                'keptFor' => 'Until cleared',
            ]],
        ];

        $first = $this->post(self::TRACKERS, $body);

        self::assertSame(
            [
                'declared' => [
                    ['id' => $moved, 'outcome' => 'saved', 'reason' => null],
                    ['id' => $locked, 'outcome' => 'refused', 'reason' => 'required_locked'],
                ],
                'known' => [
                    ['key' => $keys[0], 'outcome' => 'saved', 'reason' => null],
                    ['key' => $keys[1], 'outcome' => 'saved', 'reason' => null],
                ],
                'classify' => [['id' => $waiting, 'outcome' => 'saved', 'reason' => null]],
            ],
            $first['outcomes'] ?? null
        );
        self::assertSame('marketing', $this->trackers()->getById($moved)->getCategoryCode());
        self::assertSame('necessary', $this->trackers()->getById($locked)->getCategoryCode());
        self::assertNotNull($this->trackers()->find(StorageKind::Cookie, self::PREFIX . 'track_ses'));
        self::assertNotNull($this->trackers()->find(StorageKind::Cookie, self::PREFIX . 'ads_click'));
        $declared = $this->trackers()->find(StorageKind::Cookie, self::PREFIX . 'seen');
        self::assertNotNull($declared, 'the waiting name is declared exactly');
        self::assertSame('statistics', $declared->getCategoryCode());
        self::assertSame('declared', $this->decidingRows()->observation($waiting)[Observation::STATUS] ?? null);
        self::assertSame($revision, $this->revision()->current(), 'no tracker change raises the revision');
        $trackers = $this->testTrackerIds();

        $again = $this->post(self::TRACKERS, $body);

        self::assertSame(
            [
                'declared' => [
                    ['id' => $moved, 'outcome' => 'already', 'reason' => null],
                    ['id' => $locked, 'outcome' => 'refused', 'reason' => 'required_locked'],
                ],
                'known' => [
                    ['key' => $keys[0], 'outcome' => 'already', 'reason' => null],
                    ['key' => $keys[1], 'outcome' => 'already', 'reason' => null],
                ],
                'classify' => [['id' => $waiting, 'outcome' => 'already', 'reason' => null]],
            ],
            $again['outcomes'] ?? null
        );
        self::assertSame($trackers, $this->testTrackerIds(), 'nothing more is created');
        self::assertSame($revision, $this->revision()->current());
    }

    public function testTheTrackersSliceListsTheWaitingNameAndTheCatalogueEntries(): void
    {
        $waiting = $this->observations()->insert(
            StorageKind::Cookie,
            self::PREFIX . 'listed',
            [Observation::PATH => '/cart']
        );

        $answer = $this->post(self::TRACKERS, []);

        self::assertContains($waiting, array_column((array) ($answer['waiting'] ?? []), 'id'));
        self::assertSame($this->knownKeys(), array_column((array) ($answer['known'] ?? []), 'key'));
        self::assertIsInt($answer['waitingTotal'] ?? null);
    }

    public function testTheBlockingSaveCreatesANewRuleOnceAndSwitchesAStoredRuleOff(): void
    {
        $stored = $this->rule('stored.' . self::HOST . '/tag.js');
        $address = 'new.' . self::HOST . '/tag.js';
        $newRule = [
            'key' => 'script:' . $address,
            'title' => 'Sample tags',
            'kind' => 'script',
            'addresses' => [$address],
            'category' => 'marketing',
            'active' => true,
            'placeholder' => false,
            'provider' => 'Sample Tags',
        ];
        self::assertContains('stored.' . self::HOST . '/tag.js', $this->heldAddresses());

        $first = $this->post(self::BLOCKING, ['rules' => [$newRule]]);
        $second = $this->post(self::BLOCKING, ['rules' => [$newRule]]);

        $created = $this->at($first, 'outcomes', 'rules', 0, 'id');
        self::assertIsInt($created);
        self::assertSame(
            [['id' => $created, 'key' => 'script:' . $address, 'outcome' => 'saved', 'reason' => null]],
            $this->at($first, 'outcomes', 'rules')
        );
        self::assertSame(
            [['id' => $created, 'key' => 'script:' . $address, 'outcome' => 'already', 'reason' => null]],
            $this->at($second, 'outcomes', 'rules')
        );
        self::assertCount(2, $this->testRules(), 'the new rule is created once');
        self::assertSame(RuleOrigin::Setup, $this->rules()->getById($created)->getOrigin());

        $off = $this->post(self::BLOCKING, ['rules' => [[
            'id' => $stored,
            'title' => 'Sample stored tags',
            'kind' => 'script',
            'addresses' => ['stored.' . self::HOST . '/tag.js'],
            'category' => 'marketing',
            'active' => false,
            'placeholder' => false,
        ]]]);

        self::assertSame('saved', $this->at($off, 'outcomes', 'rules', 0, 'outcome'));
        self::assertNotContains('stored.' . self::HOST . '/tag.js', $this->heldAddresses());
        self::assertContains($address, $this->heldAddresses());
    }

    public function testTheBlockingSaveRefusesAUserWithoutTheAccessRule(): void
    {
        $this->newExchange();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['rules' => []]);
        $this->denyRules([$this->resource]);

        $this->follow(self::BLOCKING);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode());
    }

    /**
     * The catalogue entries' keys, as the trackers slice gives them
     *
     * @return list<string>
     */
    private function knownKeys(): array
    {
        $keys = [];
        foreach ($this->service(KnownTrackersInterface::class)->undeclared() as $entry) {
            $keys[] = $entry->getStorageKind()->value . ':' . $entry->getPattern();
        }

        return $keys;
    }

    /**
     * A tracker a person typed, named with the test prefix
     *
     * @param string $suffix
     * @param string $category
     * @return int its id
     */
    private function tracker(string $suffix, string $category): int
    {
        $tracker = $this->service(TrackerFactoryInterface::class)
            ->manual(self::PREFIX . $suffix, StorageKind::Cookie, $category, 'Sample', '', 'A test tracker.', '1 day');

        return (int) $this->trackers()->save($tracker)->getId();
    }

    /**
     * A tracker the platform cannot work without, in the essential category, named with the test prefix
     *
     * @param string $suffix
     * @return int its id
     */
    private function lockedTracker(string $suffix): int
    {
        $tracker = $this->service(TrackerFactoryInterface::class)->known(
            self::PREFIX . $suffix,
            StorageKind::Cookie,
            'necessary',
            'This shop',
            '',
            'Protects forms against forged requests.',
            '1 day',
            true,
            true
        );

        return (int) $this->trackers()->save($tracker)->getId();
    }

    /**
     * A stored script rule for the address, on
     *
     * @param string $address
     * @return int its id
     */
    private function rule(string $address): int
    {
        $rule = $this->service(BlockingRuleFactoryInterface::class)
            ->create(RuleTarget::ScriptSrc, $address, 'marketing', 'Sample stored tags');

        return (int) $this->rules()->save($rule)->getId();
    }

    /**
     * The addresses the stored rules hold back on the default store view, read past every cache
     *
     * @return list<string>
     */
    private function heldAddresses(): array
    {
        $collector = $this->testObjectManager()->create(RuleCollector::class, [
            'sources' => ['stored' => $this->testObjectManager()->get(StoredRuleSource::class)],
        ]);
        self::assertInstanceOf(RuleCollector::class, $collector);

        return array_map(
            static fn (BlockingRuleDataInterface $rule): string => $rule->getPattern()->getValue(),
            $collector->collect($this->storeViewId())
        );
    }

    /**
     * The ids of the trackers named with the test prefix
     *
     * @return list<int>
     */
    private function testTrackerIds(): array
    {
        $ids = [];
        foreach (['moved', 'locked', 'track_ses', 'ads_click', 'seen'] as $suffix) {
            $ids[] = $this->trackers()->find(StorageKind::Cookie, self::PREFIX . $suffix)?->getId();
        }

        return array_values(array_filter($ids, 'is_int'));
    }

    /**
     * Every stored rule with an address of the test's host
     *
     * @return list<BlockingRuleInterface>
     */
    private function testRules(): array
    {
        return array_values(array_filter(
            $this->rules()->getList(),
            static fn (BlockingRuleInterface $rule): bool => array_filter(
                $rule->getPatterns(),
                static fn (string $pattern): bool => str_contains($pattern, self::HOST)
            ) !== []
        ));
    }

    /**
     * Remove what the tests made, every step whatever the others do
     *
     * @return void
     */
    private function cleanUp(): void
    {
        $steps = [
            fn () => $this->observations()->removeTestRows(),
            fn () => $this->decidingRows()->removeTrackersStartingWith(self::PREFIX),
            function (): void {
                foreach ($this->testRules() as $rule) {
                    $this->rules()->deleteById((int) $rule->getId());
                }
            },
        ];
        foreach ($steps as $step) {
            try {
                $step();
            } catch (\Throwable) {
                continue;
            }
        }
    }

    private function trackers(): TrackerRepositoryInterface
    {
        return $this->service(TrackerRepositoryInterface::class);
    }

    private function rules(): BlockingRuleRepositoryInterface
    {
        return $this->service(BlockingRuleRepositoryInterface::class);
    }

    private function revision(): PolicyRevisionInterface
    {
        return $this->service(PolicyRevisionInterface::class);
    }

    private function policyChange(): PolicyChangeInterface
    {
        return $this->service(PolicyChangeInterface::class);
    }

    private function observations(): ObservationTableRows
    {
        return $this->service(ObservationTableRows::class);
    }

    private function decidingRows(): DecidingTableRows
    {
        return $this->service(DecidingTableRows::class);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function service(string $class): object
    {
        $object = $this->testObjectManager()->get($class);
        self::assertInstanceOf($class, $object);

        return $object;
    }
}
