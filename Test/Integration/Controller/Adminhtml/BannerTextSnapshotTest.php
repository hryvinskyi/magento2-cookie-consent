<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\BannerSection;
use Hryvinskyi\CookieConsent\Model\Snapshot\SectionPoolInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SnapshotTableRows;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Message\MessageInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The policy hash covers the banner's wording: a text saved through the platform's configuration page is in the
 * snapshot stored by the end of the request, under a new hash, and the old snapshot still answers for the old hash
 *
 * This runs both admin observers in their area: the settings save announces the scope's stores, the response
 * flushes. The module is switched on in the configuration table, not by a fixture value: the save reloads the
 * configuration from the table, which would drop a fixture value and with it the snapshot. Snapshots are rolled back
 * with the transaction; the saved values are deleted and the configuration reloaded, the module's cache type is put
 * back and the shared policy reader is reset whatever the test's outcome.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class BannerTextSnapshotTest extends AbstractBackendController
{
    private const SECTION = 'hryvinskyi_cookie_consent';
    private const TITLE = 'Cookies, explained';

    /**
     * @var string
     */
    protected $resource = 'Magento_Config::config';

    /**
     * @var string
     */
    protected $uri = 'backend/admin/system_config/edit/section/' . self::SECTION;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policyChange()->flush();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->sharedPolicy()->_resetState();
    }

    protected function tearDown(): void
    {
        $failure = null;
        $steps = [
            function (): void {
                $this->writer()->delete(StoreBannerTexts::XML_PATH_TITLE);
                $this->writer()->delete(ConsentSettings::XML_PATH_ENABLED);
                $this->reinitConfig();
            },
            fn () => $this->policyChange()->flush(),
            fn () => $this->sharedPolicy()->_resetState(),
            fn () => $this->cacheType->restore(),
        ];
        foreach ($steps as $step) {
            try {
                $step();
            } catch (\Throwable $e) {
                $failure ??= $e;
            }
        }
        parent::tearDown();
        if ($failure !== null) {
            throw $failure;
        }
    }

    public function testThePoolHoldsTheBannersSection(): void
    {
        $pool = $this->_objectManager->get(SectionPoolInterface::class);
        self::assertInstanceOf(SectionPoolInterface::class, $pool);

        self::assertInstanceOf(BannerSection::class, $pool->sections()[BannerSection::CODE] ?? null);
    }

    public function testASavedTitleIsInANewSnapshotAndTheOldOneStillAnswers(): void
    {
        $this->writer()->save(ConsentSettings::XML_PATH_ENABLED, '1');
        $this->reinitConfig();
        $storeId = $this->defaultStoreId();
        $old = $this->snapshots()->ensure($storeId);
        $oldSnapshot = $this->snapshots()->find($storeId, $old);
        self::assertNotNull($oldSnapshot);
        self::assertSame('We use cookies', $this->bannerSection($oldSnapshot->getDocument())['texts']['title'] ?? null);

        $this->save(['title' => self::TITLE]);

        $this->assertSessionMessages(
            $this->containsEqual((string) __('You saved the configuration.')),
            MessageInterface::TYPE_SUCCESS
        );
        $hashes = $this->rows()->hashes($storeId);
        $new = $hashes[count($hashes) - 1];
        self::assertNotSame($old, $new);
        self::assertSame($new, $this->freshPolicy()->forStore($storeId)->getHash());
        $snapshot = $this->snapshots()->find($storeId, $new);
        self::assertNotNull($snapshot);
        $section = $this->bannerSection($snapshot->getDocument());
        self::assertSame(self::TITLE, $section['texts']['title'] ?? null);
        self::assertSame('Accept all', $section['texts']['accept'] ?? null);
        self::assertNotNull($this->snapshots()->policyFor($storeId, $old), 'The old snapshot still answers.');
        self::assertNotNull($this->snapshots()->policyFor($storeId, $new));
    }

    /**
     * Post the texts group of the section, in the default scope
     *
     * @param array<string, string> $fields each field to its value
     */
    private function save(array $fields): void
    {
        $values = [];
        foreach ($fields as $field => $value) {
            $values[$field] = ['value' => $value];
        }

        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setParams(['section' => self::SECTION]);
        $request->setPostValue(['groups' => ['texts' => ['fields' => $values]]]);
        $this->dispatch('backend/admin/system_config/save');
    }

    /**
     * The banner's section of a stored snapshot document
     *
     * @param string $document
     * @return array{texts?: array<array-key, mixed>}
     */
    private function bannerSection(string $document): array
    {
        $decoded = json_decode($document, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $sections = $decoded['sections'] ?? null;
        self::assertIsArray($sections);
        $banner = $sections[BannerSection::CODE] ?? null;
        self::assertIsArray($banner);
        $texts = $banner['texts'] ?? null;
        self::assertIsArray($texts);

        return ['texts' => $texts];
    }

    private function writer(): WriterInterface
    {
        $writer = $this->_objectManager->get(WriterInterface::class);
        self::assertInstanceOf(WriterInterface::class, $writer);

        return $writer;
    }

    private function reinitConfig(): void
    {
        $config = $this->_objectManager->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
    }

    private function snapshots(): PolicySnapshotStoreInterface
    {
        $store = $this->_objectManager->get(PolicySnapshotStoreInterface::class);
        self::assertInstanceOf(PolicySnapshotStoreInterface::class, $store);

        return $store;
    }

    private function rows(): SnapshotTableRows
    {
        $rows = $this->_objectManager->get(SnapshotTableRows::class);
        self::assertInstanceOf(SnapshotTableRows::class, $rows);

        return $rows;
    }

    private function freshPolicy(): StorefrontPolicyInterface
    {
        $reader = $this->_objectManager->create(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicyInterface::class, $reader);

        return $reader;
    }

    private function sharedPolicy(): StorefrontPolicy
    {
        $reader = $this->_objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $reader);

        return $reader;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->_objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
