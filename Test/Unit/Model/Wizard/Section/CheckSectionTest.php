<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Section;

use Hryvinskyi\AdminSetupWizard\Api\ConfigFieldPathInterface;
use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\StorefrontInterface;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\CheckSection;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Magento\Store\Api\Data\GroupInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The check section: whether test mode is on, each storefront store view's test address, and the store view the
 * default scope and each website stand for
 */
class CheckSectionTest extends TestCase
{
    use ConsentWizardScenario;

    public function testTheSectionIsTheContractsOverItsShop(): void
    {
        $section = $this->section(true, [1, 2], [1 => 'https://www.example.com/', 2 => 'https://www.example.com/de/']);

        self::assertSame('check', $section->getKey());
        $this->assertContract($section->getData(), 'extensionData', 'cookie_consent', 'check');
    }

    public function testAStoreViewWithoutABaseAndAWebsiteWithoutAStorefrontAreLeftOut(): void
    {
        $data = $this->section(false, [1], [1 => 'https://www.example.com/', 2 => null], [1 => 1, 2 => 9])->getData();

        self::assertFalse($data['testMode']);
        self::assertSame(
            [['scope' => 'store:1', 'address' => 'https://www.example.com/?consent_test=1']],
            $data['stores']
        );
        self::assertSame(
            [['scope' => 'default', 'store' => 'store:1'], ['scope' => 'website:1', 'store' => 'store:1']],
            $data['resolve']
        );
    }

    public function testAStoreViewSharingItsWebsitesAddressIsOpenedWithTheStoreParameter(): void
    {
        $base = 'https://www.example.com/';
        $data = $this->section(true, [1, 3], [1 => $base, 3 => $base], [1 => 1], [3])->getData();

        self::assertSame(
            [
                ['scope' => 'store:1', 'address' => 'https://www.example.com/?consent_test=1'],
                ['scope' => 'store:3', 'address' => 'https://www.example.com/?consent_test=1&___store=view3'],
            ],
            $data['stores']
        );
    }

    public function testTheTestModeAnchorOpensTheGroupTheFieldSitsIn(): void
    {
        self::assertSame(
            'hryvinskyi_cookie_consent_general-link',
            $this->section(false, [1], [1 => 'https://www.example.com/'])->getData()['testModeAnchor']
        );
    }

    /**
     * The section over a shop: test mode, its storefront store views and their secure bases, and its websites with
     * their default store views
     *
     * @param bool $testMode
     * @param list<int> $storeIds
     * @param array<int, string|null> $bases store view id → its secure base; null for one that vanished
     * @param array<int, int> $websites website id → its default store view id
     * @param list<int> $sharing the store views that share their website's address
     * @return CheckSection
     */
    private function section(
        bool $testMode,
        array $storeIds,
        array $bases,
        array $websites = [1 => 1],
        array $sharing = []
    ): CheckSection {
        $mode = $this->createMock(TestModeSettingsInterface::class);
        $mode->method('isOn')->willReturn($testMode);
        $stores = $this->createMock(StorefrontStoresInterface::class);
        $stores->method('ids')->willReturn($storeIds);
        $stores->method('has')->willReturnCallback(static fn (int $id): bool => in_array($id, $storeIds, true));
        $storefront = $this->createMock(StorefrontInterface::class);
        $storefront->method('secureBase')->willReturnCallback(static function (int $id) use ($bases): string {
            return $bases[$id] ?? throw new CheckRefusedException(CheckRefusedException::UNKNOWN_STORE);
        });
        $storefront->method('reach')->willReturnCallback(
            static fn (int $id, string $address): string => in_array($id, $sharing, true)
                ? $address . '&___store=view' . $id
                : $address
        );
        $fieldPath = $this->createMock(ConfigFieldPathInterface::class);
        $fieldPath->method('locate')->willReturnMap([
            ['hryvinskyi_cookie_consent/general/test_mode', 'hryvinskyi_cookie_consent/general/test_mode'],
        ]);

        $defaultStore = $this->createMock(StoreInterface::class);
        $defaultStore->method('getId')->willReturn(1);
        $websiteList = [];
        $groups = [];
        foreach ($websites as $websiteId => $storeId) {
            $website = $this->createMock(WebsiteInterface::class);
            $website->method('getId')->willReturn($websiteId);
            $website->method('getDefaultGroupId')->willReturn($websiteId * 10);
            $websiteList[] = $website;
            $group = $this->createMock(GroupInterface::class);
            $group->method('getDefaultStoreId')->willReturn($storeId);
            $groups[(string) ($websiteId * 10)] = $group;
        }
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getDefaultStoreView')->willReturn($defaultStore);
        $storeManager->method('getWebsites')->willReturn($websiteList);
        $storeManager->method('getGroup')->willReturnCallback(static fn (string $id): GroupInterface => $groups[$id]);

        return new CheckSection($mode, $stores, $storefront, $storeManager, $fieldPath);
    }
}
