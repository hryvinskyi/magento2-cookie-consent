<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Overview;

use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\StatusPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Hryvinskyi\CookieConsent\Model\Attention\AttentionItem;
use PHPUnit\Framework\TestCase;

/**
 * The status card and the attention list as the Overview page reads them
 */
class StatusPresenterTest extends TestCase
{
    public function testWritesTheStatusExactlyAsTheSharedFixtureTheBrowserReads(): void
    {
        $presenter = new StatusPresenter($this->createMock(KeyedAdminUrlInterface::class));

        self::assertSame(OverviewFixture::at('status'), $presenter->status(OverviewFixture::status()));
    }

    public function testBuildsEachItemsActionAddressThroughTheAdminUrlBuilder(): void
    {
        $urls = $this->createMock(KeyedAdminUrlInterface::class);
        $urls->expects(self::once())->method('getUrl')
            ->with('hryvinskyi_setup_wizard/wizard/index', ['id' => 'cookie_consent'])
            ->willReturn('https://admin.test/admin/hryvinskyi_setup_wizard/wizard/index/id/cookie_consent/key/0a1b2c/');
        $item = new AttentionItem(
            'storefront_check',
            AttentionSeverity::Info,
            'The storefront check last ran 12 days ago',
            'Run it after theme or extension updates.',
            'Run the check',
            'hryvinskyi_setup_wizard/wizard/index',
            ['id' => 'cookie_consent'],
            40
        );

        self::assertSame([[
            'code' => 'storefront_check',
            'severity' => 'info',
            'title' => 'The storefront check last ran 12 days ago',
            'detail' => 'Run it after theme or extension updates.',
            'action' => [
                'label' => 'Run the check',
                'url' => 'https://admin.test/admin/hryvinskyi_setup_wizard/wizard/index/id/cookie_consent/key/0a1b2c/',
            ],
        ]], (new StatusPresenter($urls))->attention([$item]));
    }
}
