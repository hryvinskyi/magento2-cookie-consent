<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker;
use Hryvinskyi\CookieConsent\Model\Runtime\ActiveParts;
use Hryvinskyi\CookieConsent\Model\Runtime\DeclaredListInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\LibraryPart;
use Hryvinskyi\CookieConsent\Model\Runtime\Optional\LibraryUser;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\SweepPart;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime\Optional\Fixture\NoConsentCache;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The core's optional parts through the real container, the real part files and the real tracker table: their
 * order in the pool, what the assembled script and the settings document carry for a store with a tracker to
 * sweep and for one with only essential trackers, and what they cost every page
 *
 * Later parts join the same pool, and the `pattern` library has other users, so nothing here asserts the whole
 * pool, the whole document or the whole page: what the sweep and its library decide is proved on the real pool
 * where it shows there, and on a pool built for the test over the required parts, these six and nothing else.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class OptionalPartsTest extends TestCase
{
    /** The core's optional parts, in the order the pool joins them after the required ones */
    private const OPTIONAL = ['gates', 'api', 'ui-loader', 'receipt', 'pattern', 'sweep'];

    /** The parts the composition root requires, in the order the pool joins them */
    private const REQUIRED = [
        'config', 'consent', 'logger', 'clock', 'id', 'cookie-jar', 'page', 'signals', 'pending-receipts', 'kernel',
    ];

    /** The last of the parts the composition root requires */
    private const LAST_REQUIRED = 'kernel';

    /**
     * The required parts and these six assembled, rounded up to the next whole kilobyte
     *
     * Measured through the platform's script minifier at 46 249 bytes, 13 376 gzipped.
     */
    private const SCRIPT_BUDGET_BYTES = 46 * 1024;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->change()->announce();
        $this->change()->flush();
        $this->assembler()->_resetState();
    }

    protected function tearDown(): void
    {
        $this->change()->announce();
        $this->change()->flush();
        $this->assembler()->_resetState();
        $this->cacheType->restore();
    }

    public function testThePoolHoldsTheOptionalPartsAfterTheRequiredOnesInTheirOrder(): void
    {
        $pool = $this->get(PartPoolInterface::class);
        $codes = array_keys($pool->parts());
        $positions = array_map(
            static fn (string $code): int|false => array_search($code, $codes, true),
            self::OPTIONAL
        );

        self::assertNotContains(false, $positions, 'Every optional part is in the pool.');
        $sorted = $positions;
        sort($sorted);
        self::assertSame($sorted, $positions, 'The optional parts keep their order, the library before its user.');
        self::assertGreaterThan(array_search(self::LAST_REQUIRED, $codes, true), $positions[0]);
        foreach (self::OPTIONAL as $code) {
            self::assertSame(
                'Hryvinskyi_CookieConsent::js/runtime/' . $code . '.js',
                $pool->parts()[$code]->getFileId()
            );
        }
    }

    public function testWithATrackerToSweepTheScriptAndTheDocumentCarryEveryOptionalPart(): void
    {
        $this->get(TrackerRepositoryInterface::class)->save(
            $this->get(TrackerFactoryInterface::class)->manual('_cc_optional_*', StorageKind::Cookie, 'statistics')
        );
        $this->change()->flush();
        $storeId = $this->defaultStoreId();

        $script = $this->assembler()->forStore($storeId);
        $parts = $this->parts($storeId);

        foreach (self::OPTIONAL as $code) {
            self::assertStringContainsString("parts['" . $code . "']=", $script);
        }
        self::assertSame(
            $this->get(StorefrontPolicyInterface::class)->forStore($storeId)->getCodes(),
            $parts['gates'] ?? null
        );
        self::assertIsArray($parts['pattern'] ?? null);
        self::assertContains(['_cc_optional_*', 'cookie', 'statistics'], $parts['pattern']);
        foreach (['api', 'ui-loader', 'receipt', 'sweep'] as $code) {
            self::assertArrayNotHasKey($code, $parts, 'A part without a slice prints none.');
        }
    }

    public function testWithATrackerToSweepALibraryWhoseOnlyUserIsTheSweepIsPrintedWithIt(): void
    {
        $this->get(TrackerRepositoryInterface::class)->save(
            $this->get(TrackerFactoryInterface::class)->manual('_cc_optional_*', StorageKind::Cookie, 'statistics')
        );
        $this->change()->flush();

        $active = $this->activeParts($this->sweepAndItsLibrary())->forStore($this->defaultStoreId());

        self::assertSame(['pattern', 'sweep'], array_keys($active));
        self::assertContains(['_cc_optional_*', 'cookie', 'statistics'], $active['pattern']['slice']);
    }

    public function testWithOnlyEssentialTrackersNeitherTheSweepNorItsLibraryIsPrinted(): void
    {
        $storeId = $this->defaultStoreId();
        $essential = $this->get(StorefrontPolicyInterface::class)->forStore($storeId)->getEssentialCode();
        $resource = $this->get(ResourceConnection::class);
        $resource->getConnection()->delete(
            $resource->getTableName(Tracker::TABLE),
            ['category_code <> ?' => $essential]
        );
        $this->change()->announce();
        $this->change()->flush();
        $this->assembler()->_resetState();

        $script = $this->assembler()->forStore($storeId);
        $parts = $this->parts($storeId);
        $alone = $this->activeParts($this->sweepAndItsLibrary())->forStore($storeId);

        foreach (['gates', 'api', 'ui-loader', 'receipt'] as $code) {
            self::assertStringContainsString("parts['" . $code . "']=", $script);
        }
        self::assertArrayHasKey('gates', $parts);
        self::assertStringNotContainsString("parts['sweep']=", $script, 'Nothing to withdraw, no sweep.');
        self::assertSame([], $alone, 'A library whose only user is off is off.');
    }

    public function testWhatTheOptionalPartsCostEveryPage(): void
    {
        $storeId = $this->defaultStoreId();
        $this->get(TrackerRepositoryInterface::class)->save(
            $this->get(TrackerFactoryInterface::class)->manual('_cc_optional_size', StorageKind::Cookie, 'marketing')
        );
        $this->change()->flush();
        $pool = $this->get(PartPoolInterface::class)->parts();
        $parts = [];
        foreach (array_merge(self::REQUIRED, ['gates', 'api', 'ui-loader', 'receipt']) as $code) {
            self::assertArrayHasKey($code, $pool);
            $parts[$code] = $pool[$code];
        }
        $assembler = Bootstrap::getObjectManager()->create(RuntimeAssembler::class, [
            'activeParts' => $this->activeParts($parts + $this->sweepAndItsLibrary()),
            'cache' => new NoConsentCache(),
        ]);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);

        $ours = $assembler->forStore($storeId);
        $page = $this->assembler()->forStore($storeId);
        $list = json_encode($this->parts($storeId)['pattern'] ?? null, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $sizes = sprintf(
            'The required parts and these six are %d bytes, %d gzipped; the default store\'s whole script is %d ' .
            'bytes, %d gzipped; its declared list is %d bytes, %d gzipped.',
            strlen($ours),
            strlen((string) gzencode($ours, 9)),
            strlen($page),
            strlen((string) gzencode($page, 9)),
            strlen($list),
            strlen((string) gzencode($list, 9))
        );

        foreach (array_merge(self::REQUIRED, self::OPTIONAL) as $code) {
            self::assertStringContainsString("parts['" . $code . "']=", $ours, $sizes);
        }
        self::assertLessThanOrEqual(self::SCRIPT_BUDGET_BYTES, strlen($ours), $sizes);
    }

    /**
     * A `pattern` library built for the test over the real declared list with the real sweep as its only user, and
     * the sweep wrapped as the pool holds it; keyed by code, in pool order
     *
     * @return array<string, RuntimePartInterface>
     */
    private function sweepAndItsLibrary(): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $sweep = $this->get(SweepPart::class);
        $library = $objectManager->create(LibraryPart::class, [
            'code' => 'pattern',
            'fileId' => 'Hryvinskyi_CookieConsent::js/runtime/pattern.js',
            'slice' => $this->get(DeclaredListInterface::class),
            'users' => ['sweep' => $sweep],
        ]);
        self::assertInstanceOf(LibraryPart::class, $library);
        $user = $objectManager->create(LibraryUser::class, ['part' => $sweep, 'library' => $library]);
        self::assertInstanceOf(LibraryUser::class, $user);

        return ['pattern' => $library, 'sweep' => $user];
    }

    /**
     * The real active set over a pool of exactly these parts, in the order given
     *
     * @param array<string, RuntimePartInterface> $parts
     * @return ActiveParts
     */
    private function activeParts(array $parts): ActiveParts
    {
        $items = [];
        $order = 0;
        foreach ($parts as $code => $part) {
            $items[$code] = ['part' => $part, 'sortOrder' => $order += 10];
        }
        $objectManager = Bootstrap::getObjectManager();
        $pool = $objectManager->create(PartPool::class, ['parts' => $items]);
        self::assertInstanceOf(PartPool::class, $pool);
        $active = $objectManager->create(ActiveParts::class, ['pool' => $pool]);
        self::assertInstanceOf(ActiveParts::class, $active);

        return $active;
    }

    /**
     * The part slices of the store's settings document
     *
     * @param int $storeId
     * @return array<array-key, mixed>
     */
    private function parts(int $storeId): array
    {
        $document = json_decode(
            $this->get(SettingsDocumentInterface::class)->forStore($storeId),
            true,
            64,
            JSON_THROW_ON_ERROR
        );
        self::assertIsArray($document);
        self::assertIsArray($document['parts'] ?? null);

        return $document['parts'];
    }

    private function assembler(): RuntimeAssembler
    {
        $assembler = $this->get(RuntimeScriptInterface::class);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);

        return $assembler;
    }

    private function change(): PolicyChangeInterface
    {
        return $this->get(PolicyChangeInterface::class);
    }

    private function defaultStoreId(): int
    {
        return (int) $this->get(StoreManagerInterface::class)->getDefaultStoreView()?->getId();
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
