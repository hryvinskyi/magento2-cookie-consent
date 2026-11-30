<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\DraftItemProviderInterface;
use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\LatestCheckInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CheckItem;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Magento\Framework\AuthorizationInterface;
use PHPUnit\Framework\TestCase;

/**
 * The check item: the storefront check's five endpoints under the setup's access rule, and the newest finished run of
 * every storefront store view, or nothing at all for a user the storefront check's own rule does not allow
 */
class CheckItemTest extends TestCase
{
    use ConsentWizardScenario;

    public function testItemIsTheContractsWithEveryStoreViewsNewestRun(): void
    {
        $runs = [1 => null, 2 => $this->contract('items', 'check', 'state', 'runs', '1', 'run')];
        $item = $this->item(true, [1, 2], static fn (int $storeId): mixed => $runs[$storeId]);

        self::assertMatchesRegularExpression(DraftItemProviderInterface::ID_PATTERN, $item->getId());
        self::assertSame('check', $item->getId());
        self::assertSame('Hryvinskyi_CookieConsent::setup', $item->getAclResource());
        $this->assertContract($item->getEndpoints(), 'items', 'check', 'endpoints');
        $this->assertContract($item->state(), 'items', 'check', 'state');
    }

    public function testAStoreViewThatVanishedIsLeftOut(): void
    {
        $item = $this->item(true, [1, 3], static function (int $storeId): mixed {
            if ($storeId === 3) {
                throw new CheckRefusedException(CheckRefusedException::UNKNOWN_STORE);
            }

            return null;
        });

        self::assertSame(['allowed' => true, 'runs' => [['store' => 'store:1', 'run' => null]]], $item->state());
    }

    public function testAUserWithoutTheCheckGetsNoRuns(): void
    {
        $item = $this->item(false, [1], static fn (): mixed => self::fail('no run is read'));

        self::assertSame(['allowed' => false, 'runs' => []], $item->state());
        self::assertSame('[]', json_encode($item->state()['runs']));
    }

    /**
     * The item over store views and their newest runs
     *
     * @param bool $allowed
     * @param list<int> $storeIds
     * @param callable(int): mixed $latest
     * @return CheckItem
     */
    private function item(bool $allowed, array $storeIds, callable $latest): CheckItem
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->with('Hryvinskyi_CookieConsent::check')->willReturn($allowed);
        $stores = $this->createMock(StorefrontStoresInterface::class);
        $stores->method('ids')->willReturn($storeIds);
        $latestCheck = $this->createMock(LatestCheckInterface::class);
        $latestCheck->method('latest')->willReturnCallback($latest);

        return new CheckItem($authorization, $stores, $latestCheck);
    }
}
