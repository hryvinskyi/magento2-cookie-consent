<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Admin;

use Hryvinskyi\CookieConsent\Controller\Adminhtml\Overview\Index as OverviewIndex;
use Hryvinskyi\CookieConsent\Model\Admin\Page\AdminPageExists;
use Hryvinskyi\CookieConsent\Model\Admin\Page\AdminPageExistsInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\LinksSection;
use Magento\Framework\AuthorizationInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Whether an admin page is there, asked of the real router configuration and action list: the Overview is, a route
 * of this module with no action is not, and the links section leaves out a page that is not there. No admin is signed
 * in here, so the links section is handed an authorization that allows every page: what is left out is left out
 * because the page is not there.
 */
#[AppArea('adminhtml')]
class AdminPageExistsTest extends TestCase
{
    public function testTheContainerAnswersWhetherAPageIsThere(): void
    {
        $pages = Bootstrap::getObjectManager()->get(AdminPageExistsInterface::class);

        self::assertInstanceOf(AdminPageExists::class, $pages);
        self::assertTrue($pages->exists(OverviewIndex::ROUTE));
        self::assertFalse($pages->exists('hryvinskyi_cookieconsent/no_such_page/index'));
        self::assertFalse($pages->exists('no_such_route/index/index'));
    }

    public function testTheLinksSectionLeavesOutAPageThatIsNotThere(): void
    {
        $nowhere = new class implements AdminPageExistsInterface {
            public function exists(string $route): bool
            {
                return $route === OverviewIndex::ROUTE;
            }
        };
        $everything = new class implements AuthorizationInterface {
            public function isAllowed($resource, $privilege = null): bool
            {
                return true;
            }
        };
        $section = Bootstrap::getObjectManager()->create(
            LinksSection::class,
            ['pageExists' => $nowhere, 'authorization' => $everything]
        );
        self::assertInstanceOf(LinksSection::class, $section);

        $links = $section->getData();

        self::assertNull($links['declaration']);
        self::assertNull($links['observed']);
        self::assertIsString($links['overview']);
        self::assertStringContainsString('/cookieconsent/overview/index/', $links['overview']);
    }
}
