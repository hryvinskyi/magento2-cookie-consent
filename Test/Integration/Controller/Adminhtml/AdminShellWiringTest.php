<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Magento\Backend\Model\Menu\Config as MenuConfig;
use Magento\Backend\Model\Menu\Item as MenuItem;
use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The consent admin's shell through the real container: every page's ACL resource with the permissions nested
 * under their page, and the menu items under the module's root with their resources and actions, in the order of
 * the module navigation's tabs
 */
#[AppArea('adminhtml')]
class AdminShellWiringTest extends TestCase
{

    private const MODULE = 'Hryvinskyi_CookieConsent::';
    private const PAGES = 'hryvinskyi_cookieconsent/';

    private const RESOURCES = [
        'Hryvinskyi_CookieConsent::overview',
        'Hryvinskyi_CookieConsent::records',
        'Hryvinskyi_CookieConsent::records_export',
        'Hryvinskyi_CookieConsent::records_delete',
        'Hryvinskyi_CookieConsent::declaration',
        'Hryvinskyi_CookieConsent::observed',
        'Hryvinskyi_CookieConsent::observation_settings',
        'Hryvinskyi_CookieConsent::rules',
        'Hryvinskyi_CookieConsent::setup',
        'Hryvinskyi_CookieConsent::config',
    ];

    public function testEveryPagesResourceIsDeclared(): void
    {
        $builder = Bootstrap::getObjectManager()->get(AclBuilder::class);
        self::assertInstanceOf(AclBuilder::class, $builder);
        $acl = $builder->getAcl();
        foreach (self::RESOURCES as $resource) {
            self::assertTrue($acl->hasResource($resource), $resource);
        }
        self::assertTrue(
            $acl->inheritsResource(self::MODULE . 'records_delete', self::MODULE . 'records'),
            'deleting a history is a permission under the records'
        );
        self::assertTrue(
            $acl->inheritsResource(self::MODULE . 'observation_settings', self::MODULE . 'observed'),
            'switching collection on is a permission under the observed page'
        );
    }

    public function testTheMenuListsEveryPageUnderTheModulesRootInTheDesignsOrder(): void
    {
        $config = Bootstrap::getObjectManager()->get(MenuConfig::class);
        self::assertInstanceOf(MenuConfig::class, $config);
        $root = $config->getMenu()->get(self::MODULE . 'menu');
        self::assertNotNull($root);
        $items = [];
        foreach ($root->getChildren() as $item) {
            self::assertInstanceOf(MenuItem::class, $item);
            $item = $item->toArray();
            $items[] = [$item['id'] ?? null, $item['resource'] ?? null, $item['action'] ?? null];
        }

        self::assertSame([
            [self::MODULE . 'overview', self::MODULE . 'overview', self::PAGES . 'overview/index'],
            [self::MODULE . 'setup', self::MODULE . 'setup', 'hryvinskyi_setup_wizard/wizard/index/id/cookie_consent'],
            [self::MODULE . 'declaration', self::MODULE . 'declaration', self::PAGES . 'declaration/index'],
            [self::MODULE . 'observed', self::MODULE . 'observed', self::PAGES . 'observed/index'],
            [self::MODULE . 'rules', self::MODULE . 'rules', self::PAGES . 'rules/index'],
            [self::MODULE . 'records', self::MODULE . 'records', self::PAGES . 'records/index'],
            [
                self::MODULE . 'settings',
                self::MODULE . 'config',
                'adminhtml/system_config/edit/section/hryvinskyi_cookie_consent',
            ],
        ], $items);
    }
}
