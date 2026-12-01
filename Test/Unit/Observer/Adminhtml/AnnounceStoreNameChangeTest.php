<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Observer\Adminhtml;

use Hryvinskyi\CookieConsent\Model\PolicyChange\SettingsScopeChange;
use Hryvinskyi\CookieConsent\Observer\Adminhtml\AnnounceStoreNameChange;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyChangeFake;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A save of the general settings announces the saved scope's stores only when it changed the store's name
 */
class AnnounceStoreNameChangeTest extends TestCase
{
    public function testAChangedStoreNameAnnouncesTheSavedStoreView(): void
    {
        self::assertSame([[3]], $this->announced(['general/locale/code', 'general/store_information/name']));
    }

    public function testASaveThatLeftTheStoreNameAsItWasAnnouncesNothing(): void
    {
        self::assertSame([], $this->announced(['general/locale/code']));
        self::assertSame([], $this->announced(null));
    }

    /**
     * The announcements of a save of store view 3 that changed the paths
     *
     * @param list<string>|null $changed
     * @return list<list<int>>
     */
    private function announced(?array $changed): array
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);
        $policyChange = new PolicyChangeFake();

        (new AnnounceStoreNameChange(new SettingsScopeChange($stores, $policyChange)))->execute(
            new Observer(['event' => new Event(['website' => '', 'store' => '3', 'changed_paths' => $changed])])
        );

        return $policyChange->announced;
    }
}
