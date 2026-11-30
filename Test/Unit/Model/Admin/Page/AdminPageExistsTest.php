<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Page;

use Hryvinskyi\CookieConsent\Model\Admin\Page\AdminPageExists;
use Magento\Framework\App\Route\ConfigInterface as RouteConfigInterface;
use Magento\Framework\App\Router\ActionList;
use PHPUnit\Framework\TestCase;

/**
 * Whether an admin route leads to a page: the route id's front name, then each of its modules, asked of the router's
 * action list with the controller and action, `index` where the route leaves one out
 */
class AdminPageExistsTest extends TestCase
{
    public function testARouteIsThereWhenOneOfItsModulesHasTheAction(): void
    {
        $pages = $this->pages(['Other_Module' => [], 'Hryvinskyi_CookieConsent' => ['overview/index']]);

        self::assertTrue($pages->exists('hryvinskyi_cookieconsent/overview/index'));
        self::assertTrue($pages->exists('hryvinskyi_cookieconsent/overview'), 'the action is index when left out');
        self::assertFalse($pages->exists('hryvinskyi_cookieconsent/observed/index'));
    }

    public function testARouteIdWithoutAFrontNameLeadsNowhere(): void
    {
        self::assertFalse($this->pages([])->exists('unknown_route/page/index'));
    }

    /**
     * The check over the cookie consent front name's modules and the actions each has
     *
     * @param array<string, list<string>> $actions module → `controller/action` it has
     * @return AdminPageExists
     */
    private function pages(array $actions): AdminPageExists
    {
        $routes = $this->createMock(RouteConfigInterface::class);
        $routes->method('getRouteFrontName')->willReturnCallback(
            static fn (string $routeId): string => $routeId === 'hryvinskyi_cookieconsent' ? 'cookieconsent' : ''
        );
        $routes->method('getModulesByFrontName')->willReturnCallback(
            static fn (string $frontName): array => $frontName === 'cookieconsent' ? array_keys($actions) : []
        );
        $list = $this->createMock(ActionList::class);
        $list->method('get')->willReturnCallback(
            static fn (string $module, string $area, string $controller, string $action): ?string
                => $area === 'adminhtml' && in_array($controller . '/' . $action, $actions[$module] ?? [], true)
                    ? 'Action'
                    : null
        );

        return new AdminPageExists($routes, $list);
    }
}
