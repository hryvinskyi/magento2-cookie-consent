<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Page;

use Magento\Framework\App\Route\ConfigInterface as RouteConfigInterface;
use Magento\Framework\App\Router\ActionList;

/**
 * Asks the admin router's own action list whether a route has an action, the way the router finds the action of a
 * request: the route id's front name, then each module the front name belongs to, in their order
 */
class AdminPageExists implements AdminPageExistsInterface
{
    /** The admin area as the route configuration and the action list name it */
    private const AREA = 'adminhtml';

    private const INDEX = 'index';

    /**
     * @param RouteConfigInterface $routeConfig
     * @param ActionList $actionList
     */
    public function __construct(
        private readonly RouteConfigInterface $routeConfig,
        private readonly ActionList $actionList
    ) {
    }

    /**
     * @inheritDoc
     */
    public function exists(string $route): bool
    {
        $parts = explode('/', trim($route, '/'));
        $frontName = (string) $this->routeConfig->getRouteFrontName($parts[0], self::AREA);
        if ($frontName === '') {
            return false;
        }
        $controller = ($parts[1] ?? '') === '' ? self::INDEX : $parts[1];
        $action = ($parts[2] ?? '') === '' ? self::INDEX : $parts[2];
        foreach ($this->routeConfig->getModulesByFrontName($frontName, self::AREA) as $module) {
            if ($this->actionList->get($module, self::AREA, $controller, $action) !== null) {
                return true;
            }
        }

        return false;
    }
}
