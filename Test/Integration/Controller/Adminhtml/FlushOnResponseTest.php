<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheStorage;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\PolicyChange\CleanCaches;
use Hryvinskyi\CookieConsent\Model\PolicyChange\EnsureSnapshots;
use Hryvinskyi\CookieConsent\Model\PolicyChange\PolicyChange;
use Hryvinskyi\CookieConsent\Observer\Adminhtml\FlushPolicyChange;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RecordingStep;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\ObjectManager;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The admin response observer costs nothing when nothing was announced: no step runs, the module's cache type is
 * never opened and the snapshot step is never built; once something is announced, the same observer runs the steps
 *
 * The test puts a policy change of its own into the container, built like the real one plus a recording step, with
 * the cache type and the snapshot step behind proxies of its own, and takes both out again afterwards. The page is
 * the dashboard, a page that saves nothing; the parent class adds its access tests.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class FlushOnResponseTest extends AbstractBackendController
{
    private const PAGE = 'backend/admin/dashboard/index';

    /**
     * @var string
     */
    protected $resource = 'Magento_Backend::dashboard';

    /**
     * @var string
     */
    protected $uri = self::PAGE;

    /**
     * @var RecordingStep
     */
    private RecordingStep $step;

    /**
     * @var object
     */
    private object $cacheProxy;

    /**
     * @var object
     */
    private object $snapshotStep;

    /**
     * @var PolicyChange
     */
    private PolicyChange $change;

    protected function setUp(): void
    {
        parent::setUp();
        $objectManager = $this->objectManager();
        $shared = $objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $shared);
        $shared->flush();

        $cacheProxy = $objectManager->create(ConsentCache::class . '\Proxy');
        self::assertInstanceOf(ConsentCache::class, $cacheProxy);
        $this->cacheProxy = $cacheProxy;
        $snapshotStep = $objectManager->create(EnsureSnapshots::class . '\Proxy');
        self::assertInstanceOf(EnsureSnapshots::class, $snapshotStep);
        $this->snapshotStep = $snapshotStep;
        $this->step = new RecordingStep();
        $change = $objectManager->create(
            PolicyChange::class,
            [
                'steps' => [
                    'clean_caches' => $objectManager->create(
                        CleanCaches::class,
                        ['cache' => $objectManager->create(ConsentCacheStorage::class, ['cache' => $cacheProxy])]
                    ),
                    'ensure_snapshots' => $snapshotStep,
                    'recording' => $this->step,
                ],
            ]
        );
        self::assertInstanceOf(PolicyChange::class, $change);
        $this->change = $change;
        $objectManager->addSharedInstance($change, PolicyChange::class);
        $objectManager->addSharedInstance(
            $objectManager->create(FlushPolicyChange::class, ['policyChange' => $change]),
            FlushPolicyChange::class
        );
    }

    protected function tearDown(): void
    {
        $objectManager = $this->objectManager();
        $objectManager->removeSharedInstance(FlushPolicyChange::class);
        $objectManager->removeSharedInstance(PolicyChange::class);
        parent::tearDown();
    }

    public function testARequestThatAnnouncesNothingRunsNoStepAndOpensNoCache(): void
    {
        $this->dispatch(self::PAGE);

        self::assertSame([], $this->step->calls);
        self::assertFalse($this->isOpened(), 'The cache type behind the proxy was never built.');
        self::assertFalse($this->isBuilt($this->snapshotStep), 'The snapshot step behind its proxy was never built.');
    }

    public function testARequestAfterAnAnnouncementRunsTheStepsOnce(): void
    {
        $storeId = $this->defaultStoreId();
        $this->change->announce([$storeId]);

        $this->dispatch(self::PAGE);

        self::assertSame([[$storeId]], $this->step->calls);
        self::assertTrue($this->isOpened(), 'Cleaning the stores opened the cache type.');
        self::assertTrue($this->isBuilt($this->snapshotStep), 'The snapshot step ran.');
    }

    /**
     * Whether the proxy built the cache type it stands for
     */
    private function isOpened(): bool
    {
        return $this->isBuilt($this->cacheProxy);
    }

    /**
     * Whether a generated proxy built the object it stands for
     */
    private function isBuilt(object $proxy): bool
    {
        $subject = new \ReflectionProperty($proxy, '_subject');

        return $subject->getValue($proxy) !== null;
    }

    private function objectManager(): ObjectManager
    {
        self::assertInstanceOf(ObjectManager::class, $this->_objectManager);

        return $this->_objectManager;
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager()->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
