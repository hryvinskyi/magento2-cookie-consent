<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\AdminSetupWizard\Api\WizardDefinitionsInterface;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Inspect as CheckInspect;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Latest as CheckLatest;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Start as CheckStart;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Status as CheckStatus;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Stop as CheckStop;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Overview\Choices as OverviewChoices;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Overview\Index as OverviewIndex;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Overview\Status as OverviewStatus;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrl;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesLinks;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\StorefrontCheckItem;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\StrictGuardWaitingItem;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\StoreTextsItem;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\TrackersChangedItem;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\UnconsentedTrackersItem;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\UnreviewedTrackersItem;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoriesItem;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\BlockingItem;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\LiveItem;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\RevisionItem;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackersItem;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\TextHelpSection;
use Hryvinskyi\CookieConsent\ViewModel\Admin\ModuleNavigation;
use Magento\Framework\AuthorizationInterface;
use Magento\Backend\App\Area\FrontNameResolver;
use Magento\Backend\Model\Url;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\App\Route\ConfigInterface as RouteConfigInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every admin path the module publishes builds an address whose secret key the request for that address accepts
 *
 * The admin builds the key from the first part of the path it is given, and checks it against the route id the
 * router gives the request. So a path is written with the route id: one written with the route's front name builds
 * an address that opens, but whose key the admin refuses, sending the person to the dashboard. The test builds each
 * address through the backend URL builder with secret keys on, reads the front name, controller and action back
 * from it, resolves the front name to its route id as the router does, and compares the address's key with the key
 * the admin expects for that request. A path written with the front name is shown to fail the same comparison.
 */
#[AppArea('adminhtml')]
class PublishedAdminPathsTest extends TestCase
{
    private const WIZARD_ID = 'cookie_consent';

    /**
     * @return array<string, array{0: callable(): string}>
     */
    public static function publishedPaths(): array
    {
        return [
            'the categories save of the setup wizard' => [
                static fn (): string => self::endpoint(CategoriesItem::class),
            ],
            'the revision save of the setup wizard' => [
                static fn (): string => self::endpoint(RevisionItem::class),
            ],
            'the trackers save of the setup wizard' => [
                static fn (): string => self::endpoint(TrackersItem::class),
            ],
            'the blocking save of the setup wizard' => [
                static fn (): string => self::endpoint(BlockingItem::class),
            ],
            'the live save of the setup wizard' => [static fn (): string => self::endpoint(LiveItem::class)],
            'the translate endpoint' => [static fn (): string => TextHelpSection::TRANSLATE_ROUTE],
            'the setup wizard\'s close route' => [
                static fn (): string => self::service(WizardDefinitionsInterface::class)
                    ->get(self::WIZARD_ID)
                    ->getCloseRoute(),
            ],
            'the unreviewed trackers action' => [static fn (): string => UnreviewedTrackersItem::ROUTE],
            'the strict guard action' => [static fn (): string => StrictGuardWaitingItem::ROUTE],
            'the storefront check start' => [static fn (): string => CheckStart::ROUTE],
            'the storefront check inspection' => [static fn (): string => CheckInspect::ROUTE],
            'the storefront check status' => [static fn (): string => CheckStatus::ROUTE],
            'the storefront check latest run' => [static fn (): string => CheckLatest::ROUTE],
            'the storefront check stop' => [static fn (): string => CheckStop::ROUTE],
            'the overview page' => [static fn (): string => OverviewIndex::ROUTE],
            'the overview choices' => [static fn (): string => OverviewChoices::ROUTE],
            'the overview status' => [static fn (): string => OverviewStatus::ROUTE],
            'the overview link to the setup wizard' => [static fn (): string => OverviewLinks::SETUP_ROUTE],
            'the overview link to the observed page' => [static fn (): string => OverviewLinks::OBSERVED_ROUTE],
            'the overview link to the records page' => [static fn (): string => OverviewLinks::RECORDS_ROUTE],
            'the overview link to the settings' => [static fn (): string => OverviewLinks::SETTINGS_ROUTE],
            'the storefront check action' => [static fn (): string => StorefrontCheckItem::ROUTE],
            'the declaration page' => [static fn (): string => DeclarationLinks::PAGE_ROUTE],
            'the declaration categories' => [static fn (): string => DeclarationLinks::CATEGORIES_ROUTE],
            'the declaration category add' => [static fn (): string => DeclarationLinks::ADD_ROUTE],
            'the declaration category texts' => [static fn (): string => DeclarationLinks::TEXTS_ROUTE],
            'the declaration category offer' => [static fn (): string => DeclarationLinks::OFFERED_ROUTE],
            'the declaration category order' => [static fn (): string => DeclarationLinks::REORDER_ROUTE],
            'the declaration category delete' => [static fn (): string => DeclarationLinks::DELETE_ROUTE],
            'the declaration revision raise' => [static fn (): string => DeclarationLinks::RAISE_ROUTE],
            'the declaration trackers' => [static fn (): string => DeclarationLinks::TRACKERS_ROUTE],
            'the declaration tracker save' => [static fn (): string => DeclarationLinks::SAVE_TRACKER_ROUTE],
            'the declaration tracker remove' => [static fn (): string => DeclarationLinks::REMOVE_TRACKER_ROUTE],
            'the text-help suggestion' => [static fn (): string => DeclarationLinks::SUGGEST_ROUTE],
            'the trackers added action' => [static fn (): string => TrackersChangedItem::ROUTE],
            'the store texts declaration action' => [static fn (): string => StoreTextsItem::DECLARATION_ROUTE],
            'the store texts setup action' => [static fn (): string => StoreTextsItem::WIZARD_ROUTE],
            'the records page' => [static fn (): string => RecordsLinks::INDEX_ROUTE],
            'the records search' => [static fn (): string => RecordsLinks::SEARCH_ROUTE],
            'the records find' => [static fn (): string => RecordsLinks::FIND_ROUTE],
            'the records detail' => [static fn (): string => RecordsLinks::DETAIL_ROUTE],
            'the records pdf' => [static fn (): string => RecordsLinks::PDF_ROUTE],
            'the records history delete' => [static fn (): string => RecordsLinks::DELETE_ROUTE],
            'the records export start' => [static fn (): string => RecordsLinks::EXPORT_START_ROUTE],
            'the records export status' => [static fn (): string => RecordsLinks::EXPORT_STATUS_ROUTE],
            'the records export cancel' => [static fn (): string => RecordsLinks::EXPORT_CANCEL_ROUTE],
            'the records export download' => [static fn (): string => RecordsLinks::EXPORT_DOWNLOAD_ROUTE],
            'the records link to the setup wizard' => [static fn (): string => RecordsLinks::RULES_ROUTE],
            'the rules page' => [static fn (): string => RulesLinks::PAGE_ROUTE],
            'the rules list' => [static fn (): string => RulesLinks::LIST_ROUTE],
            'the rules save' => [static fn (): string => RulesLinks::SAVE_ROUTE],
            'the rules toggle' => [static fn (): string => RulesLinks::TOGGLE_ROUTE],
            'the rules category change' => [static fn (): string => RulesLinks::CATEGORY_ROUTE],
            'the rules delete' => [static fn (): string => RulesLinks::DELETE_ROUTE],
            'the rules link to the setup wizard' => [static fn (): string => RulesLinks::SETUP_ROUTE],
            'the rules link to the observed page' => [static fn (): string => RulesLinks::OBSERVED_ROUTE],
            'the observed page' => [static fn (): string => ObservedLinks::PAGE_ROUTE],
            'the observed list' => [static fn (): string => ObservedLinks::LIST_ROUTE],
            'the observed declare' => [static fn (): string => ObservedLinks::DECLARE_ROUTE],
            'the observed bulk declare' => [static fn (): string => ObservedLinks::DECLARE_MANY_ROUTE],
            'the observed ignore' => [static fn (): string => ObservedLinks::IGNORE_ROUTE],
            'the observed restore' => [static fn (): string => ObservedLinks::RESTORE_ROUTE],
            'the observed undo' => [static fn (): string => ObservedLinks::UNDO_ROUTE],
            'the observed review' => [static fn (): string => ObservedLinks::REVIEW_ROUTE],
            'the observed collection start' => [static fn (): string => ObservedLinks::START_COLLECTING_ROUTE],
            'the observed link to the settings' => [static fn (): string => ObservedLinks::SETTINGS_ROUTE],
            'the unconsented trackers action' => [static fn (): string => UnconsentedTrackersItem::ROUTE],
        ];
    }

    /**
     * @param callable(): string $path
     */
    #[DataProvider('publishedPaths')]
    #[Config(Url::XML_PATH_USE_SECURE_KEY, '1')]
    public function testThePathBuildsAnAddressWhoseKeyItsRequestAccepts(callable $path): void
    {
        $route = $path();

        [$built, $expected] = $this->keys($route);

        self::assertSame($expected, $built, sprintf('The secret key of "%s" is refused by its own request.', $route));
    }

    #[Config(Url::XML_PATH_USE_SECURE_KEY, '1')]
    public function testEveryTabOfTheModuleNavigationBuildsAnAddressWhoseKeyItsRequestAccepts(): void
    {
        $url = Bootstrap::getObjectManager()->create(Url::class);
        self::assertInstanceOf(Url::class, $url);
        $navigation = Bootstrap::getObjectManager()->create(ModuleNavigation::class, [
            'authorization' => new class implements AuthorizationInterface {
                public function isAllowed($resource, $privilege = null): bool
                {
                    return true;
                }
            },
            'urlBuilder' => Bootstrap::getObjectManager()->create(KeyedAdminUrl::class, ['backendUrl' => $url]),
        ]);
        self::assertInstanceOf(ModuleNavigation::class, $navigation);

        $links = $navigation->getLinks('');

        self::assertCount(7, $links, 'every tab is declared');
        foreach ($links as $link) {
            [$built, $expected] = $this->keysOf($url, $link['url']);
            self::assertSame($expected, $built, sprintf('The secret key of the "%s" tab is refused.', $link['code']));
        }
    }

    #[Config(Url::XML_PATH_USE_SECURE_KEY, '1')]
    public function testAPathWrittenWithTheFrontNameFailsTheCheck(): void
    {
        [$routeId, $controller, $action] = explode('/', self::endpoint(CategoriesItem::class));
        $frontName = self::service(RouteConfigInterface::class)->getRouteFrontName($routeId, 'adminhtml');
        self::assertNotSame($routeId, $frontName, 'The module\'s front name differs from its route id.');

        [$built, $expected] = $this->keys($frontName . '/' . $controller . '/' . $action);

        self::assertNotSame($expected, $built);
    }

    /**
     * The secret key of the address a path builds, and the key the request for that address is checked against
     *
     * @param string $route route path, `route/controller/action`
     * @return array{0: string, 1: string}
     */
    private function keys(string $route): array
    {
        $url = Bootstrap::getObjectManager()->create(Url::class);
        self::assertInstanceOf(Url::class, $url);

        return $this->keysOf($url, $url->getUrl($route));
    }

    /**
     * The secret key of an admin address, and the key the request for that address is checked against
     *
     * @param Url $url the builder that built the address
     * @param string $address
     * @return array{0: string, 1: string}
     */
    private function keysOf(Url $url, string $address): array
    {
        self::assertTrue($url->useSecretKey(), 'Secret keys are on.');
        $path = (string) parse_url($address, PHP_URL_PATH);
        $adminFrontName = (string) self::service(FrontNameResolver::class)->getFrontName();
        $parts = array_values(array_filter(explode('/', $path), static fn (string $part): bool => $part !== ''));
        $start = array_search($adminFrontName, $parts, true);
        self::assertIsInt($start, sprintf('"%s" is an admin address.', $address));
        [$frontName, $controller, $action] = array_slice($parts, $start + 1, 3) + ['', '', ''];

        $params = array_slice($parts, $start + 4);
        $key = '';
        $count = count($params);
        for ($index = 0; $index + 1 < $count; $index += 2) {
            if ($params[$index] === UrlInterface::SECRET_KEY_PARAM_NAME) {
                $key = $params[$index + 1];
            }
        }
        self::assertNotSame('', $key, sprintf('"%s" carries a secret key.', $address));

        $routeId = self::service(RouteConfigInterface::class)->getRouteByFrontName($frontName, 'adminhtml');
        self::assertNotSame('', $routeId, sprintf('The front name "%s" belongs to an admin route.', $frontName));

        return [$key, $url->getSecretKey($routeId, $controller, $action)];
    }

    /**
     * The save endpoint a wizard item publishes
     *
     * @param class-string<CategoriesItem|RevisionItem|TrackersItem|BlockingItem|LiveItem> $item
     * @return string
     */
    private static function endpoint(string $item): string
    {
        $endpoints = self::service($item)->getEndpoints();
        $save = $endpoints['save'] ?? null;
        self::assertIsString($save);

        return $save;
    }

    /**
     * A shared instance from the container, of the class asked for
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
