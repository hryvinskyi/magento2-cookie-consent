<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\PolicyChange;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Cache\MemoInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Policy\VisitorConsent;
use Hryvinskyi\CookieConsent\Model\PolicyChange\CleanCaches;
use Hryvinskyi\CookieConsent\Model\PolicyChange\PolicyChange;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The revision, the policy change and the policy reader depend on one another only through the generated proxies
 * of the memo pool: each resolves from a fresh container in any order, and a memo told to forget through the pool
 * is the very instance a consumer holds
 */
#[DbIsolation(true)]
class PolicyChangeWiringTest extends TestCase
{
    /**
     * @param list<class-string> $order
     */
    #[DataProvider('orders')]
    public function testTheThreeResolveFromAFreshContainerInThisOrder(array $order): void
    {
        Bootstrap::getInstance()->reinitialize();
        $objectManager = Bootstrap::getObjectManager();

        foreach ($order as $type) {
            self::assertInstanceOf($type, $objectManager->get($type));
        }
    }

    /**
     * @return array<string, array{0: list<class-string>}>
     */
    public static function orders(): array
    {
        return [
            'revision, change, policy' => [
                [PolicyRevisionInterface::class, PolicyChangeInterface::class, StorefrontPolicyInterface::class],
            ],
            'change, policy, revision' => [
                [PolicyChangeInterface::class, StorefrontPolicyInterface::class, PolicyRevisionInterface::class],
            ],
            'policy, revision, change' => [
                [StorefrontPolicyInterface::class, PolicyRevisionInterface::class, PolicyChangeInterface::class],
            ],
        ];
    }

    public function testAMemoForgottenThroughThePoolIsTheInstanceAConsumerHolds(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        try {
            $visitor = $objectManager->get(VisitorConsentInterface::class);
            self::assertInstanceOf(VisitorConsent::class, $visitor);
            $held = (new \ReflectionProperty(VisitorConsent::class, 'policies'))->getValue($visitor);
            self::assertInstanceOf(StorefrontPolicy::class, $held);
            self::assertSame($objectManager->get(StorefrontPolicyInterface::class), $held);

            $memos = $this->memos();
            self::assertSame(StorefrontPolicy::class . '\Proxy', get_class($memos['storefront_policy']));
            self::assertSame(VisitorConsent::class . '\Proxy', get_class($memos['visitor_consent']));

            $storeId = $this->defaultStoreId();
            $remembered = $held->forStore($storeId);
            self::assertSame($remembered, $held->forStore($storeId), 'The reader keeps its answer for the request.');

            $memos['storefront_policy']->forget();

            self::assertNotSame($remembered, $held->forStore($storeId));
        } finally {
            $cacheType->restore();
        }
    }

    /**
     * The memo pool of the cache-cleaning step in the shared policy change
     *
     * @return array<array-key, MemoInterface>
     */
    private function memos(): array
    {
        $change = Bootstrap::getObjectManager()->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChange::class, $change);
        $steps = (new \ReflectionProperty(PolicyChange::class, 'steps'))->getValue($change);
        self::assertIsArray($steps);
        $clean = $steps['clean_caches'] ?? null;
        self::assertInstanceOf(CleanCaches::class, $clean);
        $memos = (new \ReflectionProperty(CleanCaches::class, 'memos'))->getValue($clean);
        self::assertIsArray($memos);
        $typed = [];
        foreach ($memos as $name => $memo) {
            self::assertInstanceOf(MemoInterface::class, $memo);
            $typed[$name] = $memo;
        }

        return $typed;
    }

    private function defaultStoreId(): int
    {
        $storeManager = Bootstrap::getObjectManager()->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
