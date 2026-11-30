<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Backend\Model\Locale\Manager as LocaleManager;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\TranslateInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * An administrator whose interface locale is Danish gets the Overview page's island document with its phrases in
 * Danish, from the module's own Danish translation file
 *
 * The interface locale is switched the way the platform switches it when an administrator saves a new one in their
 * account, which reloads the translations; the locale the test found is put back afterwards. The parent class adds
 * the access tests for the Overview's own resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class AdminLocaleWordingTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const PAGE = 'backend/cookieconsent/overview/index';
    private const ISLAND = 'cookie-consent-overview';
    private const LOCALE = 'da_DK';

    /**
     * The module's Danish wording of two Overview phrases, by the key the island asks for
     */
    private const DANISH = [
        'overview.store.label' => 'Butiksvisning',
        'overview.privacy.title' => 'Privatlivssignal',
    ];

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::overview';

    /**
     * @var string
     */
    protected $uri = self::PAGE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    /**
     * The interface locale the test found, put back when it ends
     *
     * @var string
     */
    private string $foundLocale = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->foundLocale = $this->translate()->getLocale();
    }

    protected function tearDown(): void
    {
        $this->localeManager()->switchBackendInterfaceLocale($this->foundLocale);
        $this->localeResolver()->setLocale($this->foundLocale);
        parent::tearDown();
    }

    public function testADanishAdministratorGetsTheOverviewPhrasesInDanish(): void
    {
        $this->localeManager()->switchBackendInterfaceLocale(self::LOCALE);
        $this->localeResolver()->setLocale();
        self::assertSame(self::LOCALE, $this->localeResolver()->getLocale(), 'The interface locale is Danish.');

        $this->follow(self::PAGE);

        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        $config = '#<script[^>]*data-role="' . self::ISLAND . '-config"[^>]*>(.*?)</script>#s';
        if (preg_match($config, (string) $this->httpResponse()->getBody(), $match) !== 1) {
            self::fail('The page has no island document.');
        }
        $document = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        foreach (self::DANISH as $key => $danish) {
            self::assertSame($danish, $this->at($document, 'page', 'phrases', $key), $key);
        }
    }

    private function localeManager(): LocaleManager
    {
        $manager = $this->testObjectManager()->get(LocaleManager::class);
        self::assertInstanceOf(LocaleManager::class, $manager);

        return $manager;
    }

    private function localeResolver(): ResolverInterface
    {
        $resolver = $this->testObjectManager()->get(ResolverInterface::class);
        self::assertInstanceOf(ResolverInterface::class, $resolver);

        return $resolver;
    }

    private function translate(): TranslateInterface
    {
        $translate = $this->testObjectManager()->get(TranslateInterface::class);
        self::assertInstanceOf(TranslateInterface::class, $translate);

        return $translate;
    }
}
