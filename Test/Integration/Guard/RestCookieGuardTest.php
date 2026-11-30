<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard;

use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettings;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture\CookieWritingReport;
use Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture\GuardScene;
use Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture\RestCall;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The guard in the REST area: a cookie code writes while a storefront's own REST call is answered is judged as on
 * the storefront
 *
 * The call is this module's anonymous observation endpoint, dispatched through the platform's REST front
 * controller; the service behind it is replaced for the test by one that writes cookies and reports nothing, and is
 * removed afterwards. The module's cache type is switched on and emptied for each test and put back emptied, the
 * readers that keep a request's answers are reset, and the request's cookies are put back as they were.
 */
#[AppArea('webapi_rest')]
#[DbIsolation(true)]
class RestCookieGuardTest extends TestCase
{
    private const PATH = '/rest/default/V1/cookie-consent/observations';
    private const BODY = '{"names":[],"storage":"cookie","path":"/"}';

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
        CookieWritingReport::uproot();
        $this->scene->restoreCookies();
        $this->scene->newRequest();
        $this->cacheType->restore();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testUnderStrictWithEverythingRefusedTheUndeclaredCookieIsHeldBackAndTheNeededOnesWritten(): void
    {
        $this->scene->refuseEverything();
        $undeclared = GuardScene::PREFIX . 'rest';
        CookieWritingReport::plant([$undeclared, 'form_key', 'private_content_version']);

        $response = RestCall::post(self::PATH, self::BODY);

        self::assertSame(200, $response->getHttpResponseCode());
        self::assertFalse($this->scene->written($undeclared));
        self::assertTrue($this->scene->written('form_key'));
        self::assertTrue($this->scene->written('private_content_version'));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'off', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheGuardOffTheSameCallWritesTheUndeclaredCookie(): void
    {
        $this->scene->refuseEverything();
        $undeclared = GuardScene::PREFIX . 'rest_off';
        CookieWritingReport::plant([$undeclared]);

        $response = RestCall::post(self::PATH, self::BODY);

        self::assertSame(200, $response->getHttpResponseCode());
        self::assertTrue($this->scene->written($undeclared));
    }
}
