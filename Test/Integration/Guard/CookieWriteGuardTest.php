<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettings;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Guard\CookieGuard;
use Hryvinskyi\CookieConsent\Model\Guard\CookieGuardInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture\GuardScene;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The guard on the storefront's cookie manager, through the real container of the storefront area, the seeded
 * trackers and the store's settings
 *
 * Every write goes through the container's cookie manager, so it passes the guard's plugin exactly as a write of
 * storefront code does. The tests run inside the isolating transaction: a tracker they declare goes with it, and the
 * inbox, which never writes inside an open transaction, is not touched. The module's cache type is switched on and
 * emptied for each test and put back, the readers that keep a request's answers are reset, and the request's
 * cookies are put back as they were.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class CookieWriteGuardTest extends TestCase
{
    /**
     * @var GuardScene
     */
    private GuardScene $scene;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->scene = new GuardScene();
        $this->scene->newRequest();
    }

    protected function tearDown(): void
    {
        $this->scene->restoreCookies();
        $this->scene->newRequest();
        $this->cacheType->restore();
    }

    public function testTheContainerGivesTheGuardAndItsSettings(): void
    {
        self::assertInstanceOf(CookieGuard::class, GuardScene::service(CookieGuardInterface::class));
        self::assertInstanceOf(GuardSettings::class, GuardScene::service(GuardSettingsInterface::class));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testUnderStrictWithEverythingRefusedEveryRequiredPlatformCookieAndTheSessionCookieAreWritten(): void
    {
        $this->scene->refuseEverything();
        $required = $this->requiredCookieNames();
        self::assertContains('form_key', $required, 'The platform\'s catalogue is seeded.');
        self::assertContains('private_content_version', $required);

        foreach ([...$required, $this->scene->sessionName(), VisitorConsentInterface::COOKIE_NAME] as $name) {
            $this->scene->write($name);

            self::assertTrue($this->scene->written($name), $name . ' is written.');
        }
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testUnderStrictWithEverythingRefusedAnUndeclaredCookieIsNotWritten(): void
    {
        $this->scene->refuseEverything();

        $this->scene->write(GuardScene::PREFIX . 'undeclared');

        self::assertFalse($this->scene->written(GuardScene::PREFIX . 'undeclared'));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'declared', ScopeInterface::SCOPE_STORE, 'default')]
    public function testACookieDeclaredInARefusedCategoryIsNotWrittenAndWithTheCategoryAllowedItIs(): void
    {
        $name = GuardScene::PREFIX . 'marketing';
        $this->declare($name, 'marketing');
        $this->scene->consent(DecisionMethod::Custom, ['necessary', 'statistics']);

        $this->scene->write($name);

        self::assertFalse($this->scene->written($name), 'Marketing is refused.');

        $this->scene->newRequest();
        $this->scene->consent(DecisionMethod::Custom, ['necessary', 'marketing']);
        $this->scene->write($name);

        self::assertTrue($this->scene->written($name), 'Marketing is allowed.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'off', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModeOffADeclaredCookieOfARefusedCategoryIsWritten(): void
    {
        $name = GuardScene::PREFIX . 'marketing_off';
        $this->declare($name, 'marketing');
        $this->scene->refuseEverything();

        $this->scene->write($name);
        $this->scene->write(GuardScene::PREFIX . 'undeclared_off');

        self::assertTrue($this->scene->written($name));
        self::assertTrue($this->scene->written(GuardScene::PREFIX . 'undeclared_off'));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWhereTheModuleIsOffEveryCookieIsWrittenWhateverTheMode(): void
    {
        $this->scene->refuseEverything();

        $this->scene->write(GuardScene::PREFIX . 'undeclared_module_off');

        self::assertTrue($this->scene->written(GuardScene::PREFIX . 'undeclared_module_off'));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheDecisionsOfARequestRunNoQueryOnAWarmCache(): void
    {
        $declared = GuardScene::PREFIX . 'statistics';
        $this->declare($declared, 'statistics');
        $this->scene->refuseEverything();
        $names = [
            'form_key',
            'private_content_version',
            'mage-messages',
            'store',
            'section_data_ids',
            'persistent_shopping_cart',
            $this->scene->sessionName(),
            VisitorConsentInterface::COOKIE_NAME,
            $declared,
            GuardScene::PREFIX . 'warm_undeclared',
        ];
        $writeAll = function () use ($names): void {
            foreach ($names as $name) {
                $this->scene->write($name);
            }
        };
        $writeAll();
        $this->scene->newRequest();

        self::assertSame(0, $this->scene->queriesOf($writeAll), 'Ten decisions of one request cost no query.');
        self::assertTrue($this->scene->written('form_key'));
        self::assertFalse($this->scene->written($declared));
        self::assertFalse($this->scene->written(GuardScene::PREFIX . 'warm_undeclared'));
    }

    /**
     * The exact names of the cookies the store cannot work without, as the seeded trackers declare them
     *
     * @return list<string>
     */
    private function requiredCookieNames(): array
    {
        $names = [];
        foreach (GuardScene::service(DeclaredTrackersInterface::class)->all() as $tracker) {
            if ($tracker->isRequired()
                && $tracker->getStorageKind() === StorageKind::Cookie
                && $tracker->getPattern()->isExact()
            ) {
                $names[] = $tracker->getPattern()->getValue();
            }
        }

        return $names;
    }

    /**
     * Declare a cookie tracker in a category, and let the change reach the readers as a saved tracker's does
     *
     * @param string $pattern
     * @param string $categoryCode
     * @return void
     */
    private function declare(string $pattern, string $categoryCode): void
    {
        $tracker = GuardScene::service(TrackerFactoryInterface::class)
            ->manual($pattern, StorageKind::Cookie, $categoryCode);
        GuardScene::service(TrackerRepositoryInterface::class)->save($tracker);
        GuardScene::service(PolicyChangeInterface::class)->flush();
    }
}
