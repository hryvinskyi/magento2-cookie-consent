<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Policy;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyReason;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Model\Cache\PolicyCacheTag;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyBuilder;
use Hryvinskyi\CookieConsent\Api\Exception\SnapshotUnavailableException;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyDocument;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyFields;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Snapshot\CanonicalJson;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\PolicySection;
use Hryvinskyi\CookieConsent\Model\Snapshot\SectionPool;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotDocument;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\SnapshotContentFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StoreCategoriesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The policy is built from its three sources once, with the hash of the store's snapshot document, then served from
 * the cache and from memory; a policy that cannot be built is never cached
 */
class StorefrontPolicyTest extends TestCase
{
    private const STORE = 1;
    private const OTHER_STORE = 2;

    /** A cold read reads the sources once: the snapshot document its hash is of takes the policy just built */
    private const READS_PER_BUILD = 1;

    /**
     * @var ConsentSettingsFake
     */
    private ConsentSettingsFake $settings;

    /**
     * @var PolicyRevisionFake
     */
    private PolicyRevisionFake $revision;

    /**
     * @var StoreCategoriesFake
     */
    private StoreCategoriesFake $categories;

    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    protected function setUp(): void
    {
        $this->settings = new ConsentSettingsFake(true, ConsentModel::OptOut, 86400);
        $this->revision = new PolicyRevisionFake(4);
        $this->categories = new StoreCategoriesFake([
            $this->category('necessary', true),
            $this->category('statistics', false),
        ]);
        $this->cache = new ConsentCacheFake();
    }

    public function testThePolicyIsBuiltFromItsThreeSources(): void
    {
        $policy = $this->reader()->forStore(self::STORE);

        self::assertSame(ConsentModel::OptOut, $policy->getModel());
        self::assertSame(4, $policy->getRevision());
        self::assertSame(86400, $policy->getLifetime());
        self::assertSame(['necessary', 'statistics'], $policy->getCodes());
        self::assertSame('Name of statistics', $policy->getCategories()[1]->getName());
    }

    public function testThePolicyCarriesTheHashOfTheStoresSnapshotDocument(): void
    {
        $policy = $this->reader()->forStore(self::STORE);
        $snapshot = $this->snapshots()->forStore(self::STORE);

        self::assertSame($snapshot->getHash(), $policy->getHash());
        self::assertSame(hash('sha256', $snapshot->getDocument()), $policy->getHash());
        self::assertStringContainsString('"name":"Name of statistics"', $snapshot->getDocument());
    }

    public function testTheCategoriesTheSettingGrantsBeforeADecisionReachThePolicyAndItsHashAndSurviveTheCache(): void
    {
        $without = $this->reader()->forStore(self::STORE)->getHash();
        $this->settings->grantedBeforeDecision = ['statistics'];
        $this->cache->entries = [];

        $built = $this->reader()->forStore(self::STORE);
        $cached = $this->reader()->forStore(self::STORE);

        self::assertSame(['statistics'], $built->getGrantedBeforeDecision());
        self::assertSame(['statistics'], $cached->getGrantedBeforeDecision());
        self::assertNotSame($without, $built->getHash());
    }

    public function testAnotherWordingHasAnotherHash(): void
    {
        $before = $this->reader()->forStore(self::STORE)->getHash();
        $this->categories->categories = [
            $this->category('necessary', true),
            (new PolicyCategoryFactoryFake())->create('statistics', false, 'Analytics', 'Description of statistics'),
        ];
        $this->cache->entries = [];

        self::assertNotSame($before, $this->reader()->forStore(self::STORE)->getHash());
    }

    public function testItIsBuiltOnceAndThenServedFromTheCacheTaggedWithTheStore(): void
    {
        $first = $this->reader()->forStore(self::STORE);
        $second = $this->reader()->forStore(self::STORE);

        self::assertSame(
            self::READS_PER_BUILD,
            $this->categories->reads,
            'A fresh reader on a warm cache builds nothing.'
        );
        self::assertSame($first->getHash(), $second->getHash());
        self::assertSame(1, $this->cache->saves);
        self::assertSame(
            ['hryvinskyi_cookie_consent_' . self::STORE],
            $this->cache->entries[StorefrontPolicy::CACHE_ID_PREFIX . self::STORE]['tags']
        );
        self::assertSame($first->getCodes(), $second->getCodes());
        self::assertSame($first->getRevision(), $second->getRevision());
    }

    public function testEachStoreHasItsOwnEntry(): void
    {
        $reader = $this->reader();
        $reader->forStore(self::STORE);
        $reader->forStore(self::OTHER_STORE);

        self::assertSame(2 * self::READS_PER_BUILD, $this->categories->reads);
        self::assertSame(
            [StorefrontPolicy::CACHE_ID_PREFIX . self::STORE, StorefrontPolicy::CACHE_ID_PREFIX . self::OTHER_STORE],
            array_keys($this->cache->entries)
        );
    }

    public function testTheRequestAsksTheCacheOncePerStore(): void
    {
        $reader = $this->reader();

        $first = $reader->forStore(self::STORE);
        $second = $reader->forStore(self::STORE);

        self::assertSame($first, $second);
        self::assertSame(1, $this->cache->loads);
    }

    public function testAForgottenOrResetReaderAsksTheCacheAgain(): void
    {
        $reader = $this->reader();
        $reader->forStore(self::STORE);

        $reader->forget();
        $reader->forStore(self::STORE);
        $reader->_resetState();
        $reader->forStore(self::STORE);

        self::assertSame(3, $this->cache->loads);
        self::assertSame(self::READS_PER_BUILD, $this->categories->reads);
    }

    public function testACachedDocumentThatDoesNotReadBackIsIgnoredAndReplaced(): void
    {
        $this->cache->save(StorefrontPolicy::CACHE_ID_PREFIX . self::STORE, '{"v":0}', []);

        $policy = $this->reader()->forStore(self::STORE);

        self::assertSame(4, $policy->getRevision());
        self::assertSame(self::READS_PER_BUILD, $this->categories->reads);
        self::assertNotSame('{"v":0}', $this->cache->entries[StorefrontPolicy::CACHE_ID_PREFIX . self::STORE]['data']);
    }

    public function testAnEntryOfThePreviousShapeWithoutAHashIsIgnoredAndRebuilt(): void
    {
        $previous = json_encode([
            'v' => 1,
            'model' => 'opt_out',
            'revision' => 4,
            'lifetime' => 86400,
            'categories' => [
                ['code' => 'necessary', 'essential' => true, 'name' => 'Name of necessary', 'description' => ''],
            ],
        ], JSON_THROW_ON_ERROR);
        $this->cache->save(StorefrontPolicy::CACHE_ID_PREFIX . self::STORE, $previous, []);

        $policy = $this->reader()->forStore(self::STORE);

        self::assertSame(self::READS_PER_BUILD, $this->categories->reads);
        self::assertSame(['necessary', 'statistics'], $policy->getCodes());
        self::assertSame($this->snapshots()->forStore(self::STORE)->getHash(), $policy->getHash());
    }

    public function testTheCachedPolicyIsReadWithoutBuildingAndWithoutTheMemory(): void
    {
        $reader = $this->reader();
        self::assertNull($reader->cachedFor(self::STORE), 'A cold cache holds nothing, and nothing is built.');
        self::assertSame(0, $this->categories->reads);

        $built = $reader->forStore(self::STORE);
        $cached = $reader->cachedFor(self::STORE);
        self::assertNotNull($cached);
        self::assertSame($built->getHash(), $cached->getHash());
        self::assertSame($built->getCodes(), $cached->getCodes());

        $this->cache->cleanTags(['hryvinskyi_cookie_consent_' . self::STORE]);
        self::assertNull($reader->cachedFor(self::STORE), 'What the reader remembers is not the cache.');
        self::assertSame($built, $reader->forStore(self::STORE));
        self::assertSame(self::READS_PER_BUILD, $this->categories->reads);
    }

    public function testAPolicyWhoseSnapshotCannotBeBuiltIsUnavailableAndNeverCached(): void
    {
        $this->categories->categories = [
            (new PolicyCategoryFactoryFake())->create('necessary', true, "Broken \xFF", ''),
        ];

        $exception = $this->unavailable($this->reader(), self::STORE);

        self::assertSame(PolicyUnavailableReason::Snapshot, $exception->getReason());
        self::assertInstanceOf(SnapshotUnavailableException::class, $exception->getPrevious());
        self::assertSame([], $this->cache->entries);
    }

    #[DataProvider('failures')]
    public function testAPolicyThatCannotBeBuiltIsUnavailableAndNeverCached(
        string $failure,
        PolicyUnavailableReason $reason,
        ?string $cause
    ): void {
        $storeId = $this->breakSource($failure);
        $reader = $this->reader();

        $exception = $this->unavailable($reader, $storeId);
        self::assertSame($reason, $exception->getReason());
        self::assertSame($storeId, $exception->getStoreId());
        self::assertSame($cause, $exception->getPrevious() === null ? null : $exception->getPrevious()::class);
        self::assertSame([], $this->cache->entries);

        $this->unavailable($reader, $storeId);
        self::assertSame(0, $this->cache->saves, 'The next question tries again and still caches nothing.');
    }

    /**
     * @return array<string, array{0: string, 1: PolicyUnavailableReason, 2: string|null}>
     */
    public static function failures(): array
    {
        return [
            'a store that does not exist' => ['unknown store', PolicyUnavailableReason::UnknownStore, null],
            'the admin store' => ['admin store', PolicyUnavailableReason::UnknownStore, null],
            'the store environment' => [
                'environment',
                PolicyUnavailableReason::StoreEnvironment,
                StoreEnvironmentException::class,
            ],
            'a stored code outside the grammar' => [
                'categories refused',
                PolicyUnavailableReason::InvalidPolicy,
                InvalidPolicyException::class,
            ],
            'no essential category left' => [
                'no essential',
                PolicyUnavailableReason::InvalidPolicy,
                InvalidPolicyException::class,
            ],
            'a revision the policy refuses' => [
                'revision',
                PolicyUnavailableReason::InvalidPolicy,
                InvalidPolicyException::class,
            ],
        ];
    }

    /**
     * Break the source the case names, and return the store to ask for
     */
    private function breakSource(string $failure): int
    {
        return match ($failure) {
            'unknown store' => 99,
            'admin store' => 0,
            'environment' => $this->breakCategories(new StoreEnvironmentException('Not enterable.')),
            'categories refused' => $this->breakCategories(
                new InvalidPolicyException(InvalidPolicyReason::InvalidCode)
            ),
            'no essential' => $this->withCategories([$this->category('statistics', false)]),
            'revision' => $this->withRevision(1000000000),
            default => throw new \LogicException('Unknown failure ' . $failure),
        };
    }

    private function breakCategories(\Throwable $failure): int
    {
        $this->categories->failure = $failure;

        return self::STORE;
    }

    /**
     * @param list<PolicyCategoryInterface> $categories
     */
    private function withCategories(array $categories): int
    {
        $this->categories->categories = $categories;

        return self::STORE;
    }

    private function withRevision(int $revision): int
    {
        $this->revision->revision = $revision;

        return self::STORE;
    }

    private function unavailable(StorefrontPolicy $reader, int $storeId): PolicyUnavailableException
    {
        try {
            $reader->forStore($storeId);
        } catch (PolicyUnavailableException $exception) {
            return $exception;
        }

        self::fail('The policy was built.');
    }

    private function category(string $code, bool $essential): PolicyCategoryInterface
    {
        return (new PolicyCategoryFactoryFake())->create(
            $code,
            $essential,
            'Name of ' . $code,
            'Description of ' . $code
        );
    }

    private function reader(): StorefrontPolicy
    {
        return new StorefrontPolicy(
            $this->builder(),
            $this->snapshots(),
            new PolicyFactoryFake(),
            $this->cache,
            new PolicyDocument($this->fields(), new SnapshotHash()),
            new PolicyCacheTag()
        );
    }

    private function snapshots(): SnapshotDocument
    {
        return new SnapshotDocument(
            new SectionPool(new CategoryCodeGrammar(), [new PolicySection($this->builder(), $this->fields())]),
            new CanonicalJson(),
            new SnapshotHash(),
            new SnapshotContentFactoryFake(),
            $this->fields()
        );
    }

    private function builder(): PolicyBuilder
    {
        return new PolicyBuilder(
            new StorefrontStoresFake([self::STORE, self::OTHER_STORE]),
            $this->settings,
            $this->revision,
            $this->categories,
            new PolicyFactoryFake(),
            $this->settings
        );
    }

    private function fields(): PolicyFields
    {
        return new PolicyFields(new PolicyFactoryFake(), new PolicyCategoryFactoryFake());
    }
}
