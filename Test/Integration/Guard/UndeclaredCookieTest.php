<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettings;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture\GuardScene;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A cookie no tracker declares, written through the storefront's cookie manager: reported to the inbox as seen by
 * the server under either guarding mode, written under `declared`, held back under `strict`, and neither reported
 * nor held back with the guard off
 *
 * The inbox writes nothing inside an open transaction, so these tests run without the isolating transaction and
 * remove what they caused: every name carries the test prefix and its observation is deleted afterwards, the
 * module's cache type — which keeps the inbox's known names — is switched on and emptied for each test and put
 * back emptied, the readers that keep a request's answers are reset, and the request's cookies are put back.
 */
#[AppArea('frontend')]
#[DbIsolation(false)]
class UndeclaredCookieTest extends TestCase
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
        $this->scene->removeObservations();
        $this->scene->newRequest();
    }

    protected function tearDown(): void
    {
        $this->scene->restoreCookies();
        $this->scene->removeObservations();
        $this->scene->newRequest();
        $this->cacheType->restore();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'declared', ScopeInterface::SCOPE_STORE, 'default')]
    public function testUnderDeclaredItIsWrittenAndWaitsInTheInboxAsSeenByTheServer(): void
    {
        $name = GuardScene::PREFIX . 'declared_mode';
        $this->scene->refuseEverything();

        $this->scene->write($name);

        self::assertTrue($this->scene->written($name));
        $observation = $this->scene->observation($name);
        self::assertNotNull($observation, 'The name is in the inbox.');
        self::assertSame(Evidence::Server, $observation->getEvidence());
        self::assertSame(ObservationStatus::Waiting, $observation->getStatus());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testUnderStrictItIsNotWrittenAndWaitsInTheInboxAsSeenByTheServer(): void
    {
        $name = GuardScene::PREFIX . 'strict_mode';
        $this->scene->refuseEverything();

        $this->scene->write($name);

        self::assertFalse($this->scene->written($name));
        $observation = $this->scene->observation($name);
        self::assertNotNull($observation, 'The name is in the inbox.');
        self::assertSame(Evidence::Server, $observation->getEvidence());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_UNKNOWN_CATEGORY, 'statistics', ScopeInterface::SCOPE_STORE, 'default')]
    public function testUnderStrictItIsWrittenOnceTheConfiguredCategoryIsAllowed(): void
    {
        $name = GuardScene::PREFIX . 'strict_statistics';
        $this->scene->consent(DecisionMethod::Custom, ['necessary', 'statistics']);

        $this->scene->write($name);

        self::assertTrue($this->scene->written($name));
        self::assertNotNull($this->scene->observation($name), 'It is reported all the same.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'off', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheGuardOffItIsWrittenAndNothingIsReported(): void
    {
        $name = GuardScene::PREFIX . 'off_mode';
        $this->scene->refuseEverything();

        $this->scene->write($name);

        self::assertTrue($this->scene->written($name));
        self::assertNull($this->scene->observation($name));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAnUndeclaredNameAlreadyCountedTodayCostsTheNextRequestNoQuery(): void
    {
        $unknown = GuardScene::PREFIX . 'counted';
        $this->scene->refuseEverything();
        $names = [
            'form_key',
            'private_content_version',
            'mage-messages',
            'store',
            'section_data_ids',
            'persistent_shopping_cart',
            'stf',
            $this->scene->sessionName(),
            VisitorConsentInterface::COOKIE_NAME,
            $unknown,
        ];
        $writeAll = function () use ($names): void {
            foreach ($names as $name) {
                $this->scene->write($name);
            }
        };
        $writeAll();
        self::assertNotNull($this->scene->observation($unknown), 'The first request reported it.');
        $this->scene->newRequest();

        self::assertSame(0, $this->scene->queriesOf($writeAll), 'Ten decisions and one report cost no query.');
        self::assertFalse($this->scene->written($unknown));
        self::assertTrue($this->scene->written('form_key'));
    }
}
