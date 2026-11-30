<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SnapshotUnavailableException;
use Hryvinskyi\CookieConsent\Api\SnapshotSectionInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyFields;
use Hryvinskyi\CookieConsent\Model\Snapshot\CanonicalJson;
use Hryvinskyi\CookieConsent\Model\Snapshot\PolicySnapshotStore;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\PolicySection;
use Hryvinskyi\CookieConsent\Model\Snapshot\SectionPool;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotDocument;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyBuilderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicySnapshotFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\SnapshotContentFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\SnapshotRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\SnapshotSectionFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * Snapshots are stored once per store and hash, and read back as the policy they hold
 */
class PolicySnapshotStoreTest extends TestCase
{
    private const STORE = 1;
    private const OTHER_STORE = 2;
    private const NOW = 1767225600;

    /**
     * @var PolicyBuilderFake
     */
    private PolicyBuilderFake $builder;

    /**
     * @var SnapshotRowsFake
     */
    private SnapshotRowsFake $rows;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->builder = new PolicyBuilderFake($this->policy('Statistics'));
        $this->rows = new SnapshotRowsFake(self::NOW);
        $this->logger = new LoggerFake();
    }

    public function testEnsuringTwiceStoresOneRowOfTheCanonicalBytesUnderTheirHash(): void
    {
        $store = $this->store();

        $hash = $store->ensure(self::STORE);
        self::assertSame($hash, $store->ensure(self::STORE));

        self::assertSame(1, $this->rows->inserts);
        $content = $this->documents()->forStore(self::STORE);
        self::assertSame($content->getHash(), $hash);
        self::assertSame(
            ['revision' => 7, 'document' => $content->getDocument(), 'created_at' => self::NOW],
            $this->rows->rows[$this->rows->key(self::STORE, $hash)]
        );
        self::assertSame(hash('sha256', $content->getDocument()), $hash);
    }

    public function testThePolicySectionReadsBackAsAnEqualPolicyCarryingTheHash(): void
    {
        $store = $this->store();
        $policy = $this->builder->policy;

        $hash = $store->ensure(self::STORE);
        $read = $store->policyFor(self::STORE, $hash);

        self::assertNotNull($read);
        self::assertSame($this->shape($policy), $this->shape($read));
        self::assertSame($hash, $read->getHash());
    }

    public function testAnotherWordingIsAnotherRowAndTheFirstStaysAsItWas(): void
    {
        $store = $this->store();
        $old = $store->ensure(self::STORE);
        $oldRow = $this->rows->rows[$this->rows->key(self::STORE, $old)];

        $this->builder->policy = $this->policy('Analytics');
        $new = $store->ensure(self::STORE);

        self::assertNotSame($old, $new);
        self::assertSame(2, $this->rows->inserts);
        self::assertSame($oldRow, $this->rows->rows[$this->rows->key(self::STORE, $old)]);
        self::assertSame('Statistics', $this->statisticsName($store->policyFor(self::STORE, $old)));
        self::assertSame('Analytics', $this->statisticsName($store->policyFor(self::STORE, $new)));
    }

    public function testEachStoreKeepsItsOwnRowOfTheSameContent(): void
    {
        $store = $this->store();

        $hash = $store->ensure(self::STORE);
        self::assertSame($hash, $store->ensure(self::OTHER_STORE));

        self::assertSame(2, $this->rows->inserts);
        self::assertNull($store->policyFor(3, $hash));
    }

    public function testTheStoredSnapshotIsFound(): void
    {
        $store = $this->store();
        $hash = $store->ensure(self::STORE);

        $snapshot = $store->find(self::STORE, $hash);

        self::assertNotNull($snapshot);
        self::assertSame(self::STORE, $snapshot->getStoreId());
        self::assertSame($hash, $snapshot->getHash());
        self::assertSame(7, $snapshot->getRevision());
        self::assertSame($this->documents()->forStore(self::STORE)->getDocument(), $snapshot->getDocument());
        self::assertSame(self::NOW, $snapshot->getCreatedAt());
    }

    public function testAnUnknownHashIsNothing(): void
    {
        $store = $this->store();
        $store->ensure(self::STORE);

        self::assertNull($store->policyFor(self::STORE, str_repeat('ab', 32)));
        self::assertNull($store->find(self::STORE, str_repeat('ab', 32)));
        self::assertSame([], $this->logger->records);
    }

    #[DataProvider('malformedHashes')]
    public function testAMalformedHashIsNothingWithoutAQuery(string $hash): void
    {
        $store = $this->store();

        self::assertNull($store->policyFor(self::STORE, $hash));
        self::assertNull($store->find(self::STORE, $hash));
        self::assertSame(0, $this->rows->queries);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function malformedHashes(): array
    {
        $valid = str_repeat('0a', 32);

        return [
            'empty' => [''],
            'upper case' => [strtoupper($valid)],
            'one character short' => [substr($valid, 1)],
            'one character too many' => [$valid . '0'],
            'a trailing line feed' => [$valid . "\n"],
            'not hexadecimal' => [str_repeat('g', 64)],
        ];
    }

    #[DataProvider('corruptions')]
    public function testAStoredDocumentThatDoesNotReadBackIsNothingAndCritical(string $document, bool $rehash): void
    {
        $store = $this->store();
        $hash = $store->ensure(self::STORE);
        $key = $this->rows->key(self::STORE, $hash);
        if ($rehash) {
            $hash = hash('sha256', $document);
            $key = $this->rows->key(self::STORE, $hash);
        }
        $this->rows->rows[$key] = ['revision' => 7, 'document' => $document, 'created_at' => self::NOW];

        self::assertNull($store->policyFor(self::STORE, $hash));
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
        self::assertSame(['store_id' => self::STORE, 'hash' => $hash], $this->logger->records[0]['context']);
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function corruptions(): array
    {
        return [
            'bytes that no longer hash to the hash' => ['{"sections":{},"v":1}', false],
            'not JSON' => ['{"sections":', true],
            'another version' => ['{"sections":{"policy":{}},"v":2}', true],
            'a key too many' => ['{"extra":1,"sections":{"policy":{}},"v":1}', true],
            'no policy section' => ['{"sections":{"declaration":[]},"v":1}', true],
            'a policy section that is no policy' => [
                '{"sections":{"policy":{"categories":[],"lifetime":1,"model":"opt_in","revision":1}},"v":1}',
                true,
            ],
        ];
    }

    public function testADocumentWithoutAPolicyIsNeverStored(): void
    {
        $store = $this->store(false, [new SnapshotSectionFake('declaration', ['trackers' => [1]])]);

        try {
            $store->ensure(self::STORE);
            self::fail('A document without a policy was stored.');
        } catch (SnapshotUnavailableException $exception) {
            self::assertSame(self::STORE, $exception->getStoreId());
        }

        self::assertSame([], $this->rows->rows);
    }

    public function testAnotherSectionIsPartOfTheHashAndStillReadsBack(): void
    {
        $plain = $this->store()->ensure(self::STORE);
        $store = $this->store(true, [new SnapshotSectionFake('declaration', ['trackers' => ['_ga']])]);

        $hash = $store->ensure(self::STORE);

        self::assertNotSame($plain, $hash);
        self::assertSame('Statistics', $this->statisticsName($store->policyFor(self::STORE, $hash)));
    }

    /**
     * @param bool $withPolicy whether the policy's own section is in the pool
     * @param list<SnapshotSectionInterface> $extra further sections
     */
    private function store(bool $withPolicy = true, array $extra = []): PolicySnapshotStore
    {
        return new PolicySnapshotStore(
            $this->documents($withPolicy, $extra),
            $this->rows,
            new PolicySnapshotFactoryFake(),
            $this->fields(),
            new SnapshotHash(),
            $this->logger
        );
    }

    /**
     * @param bool $withPolicy
     * @param list<SnapshotSectionInterface> $extra
     */
    private function documents(bool $withPolicy = true, array $extra = []): SnapshotDocument
    {
        $sections = $withPolicy ? [new PolicySection($this->builder, $this->fields()), ...$extra] : $extra;

        return new SnapshotDocument(
            new SectionPool(new CategoryCodeGrammar(), $sections),
            new CanonicalJson(),
            new SnapshotHash(),
            new SnapshotContentFactoryFake(),
            $this->fields()
        );
    }

    private function fields(): PolicyFields
    {
        return new PolicyFields(new PolicyFactoryFake(), new PolicyCategoryFactoryFake());
    }

    private function policy(string $statisticsName): PolicyInterface
    {
        $categories = new PolicyCategoryFactoryFake();

        return (new PolicyFactoryFake())->create(ConsentModel::OptIn, 7, 31536000, [
            $categories->create('necessary', true, 'Nötig', 'Always / on'),
            $categories->create('statistics', false, $statisticsName, 'Counted visits'),
        ]);
    }

    private function statisticsName(?PolicyInterface $policy): string
    {
        self::assertNotNull($policy);

        return $policy->getCategories()[1]->getName();
    }

    /**
     * @return array{0: string, 1: int, 2: int, 3: list<array{0: string, 1: bool, 2: string, 3: string}>}
     */
    private function shape(PolicyInterface $policy): array
    {
        return [
            $policy->getModel()->value,
            $policy->getRevision(),
            $policy->getLifetime(),
            array_map(
                static fn (PolicyCategoryInterface $category): array => [
                    $category->getCode(),
                    $category->isEssential(),
                    $category->getName(),
                    $category->getDescription(),
                ],
                $policy->getCategories()
            ),
        ];
    }
}
