<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Observed;

use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedPermissions;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * *Start collecting* through the real admin: the switch is stored at the default scope through the platform's
 * configuration save, the answer says collection is on and names a website whose own value still keeps it off, and
 * that website's value stays its own. The parent class adds the access tests for the resource that may switch it on.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class ObservedCollectionTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const START = 'backend/cookieconsent/observed/startCollecting';

    /**
     * @var string
     */
    protected $resource = ObservedPermissions::SETTINGS_RESOURCE;

    /**
     * @var string
     */
    protected $uri = self::START;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Start with collection off at the default scope and no website value, asking as the browser does
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $writer = $this->service(WriterInterface::class);
        $writer->save(ObservationSettings::XML_PATH_ENABLED, '0');
        $writer->delete(ObservationSettings::XML_PATH_ENABLED, ScopeInterface::SCOPE_WEBSITES, $this->websiteId());
        $this->service(ReinitableConfigInterface::class)->reinit();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, []);
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $writer = $this->service(WriterInterface::class);
        $writer->delete(ObservationSettings::XML_PATH_ENABLED);
        $writer->delete(ObservationSettings::XML_PATH_ENABLED, ScopeInterface::SCOPE_WEBSITES, $this->websiteId());
        $this->service(ReinitableConfigInterface::class)->reinit();
        parent::tearDown();
    }

    public function testStartingStoresTheSwitchAtTheDefaultScopeAndAnswersCollectionOn(): void
    {
        $answer = $this->post(self::START, []);

        self::assertSame('1', $this->stored());
        self::assertTrue($this->at($answer, 'collection', 'on'));
        self::assertIsInt($this->at($answer, 'collection', 'sampleEvery'));
        self::assertIsInt($this->at($answer, 'collection', 'keepDays'));
        self::assertSame([], $answer['offWebsites'] ?? null);
    }

    public function testAWebsiteThatKeepsCollectionOffWithItsOwnValueIsNamedAndKeepsIt(): void
    {
        $this->service(WriterInterface::class)
            ->save(ObservationSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_WEBSITES, $this->websiteId());
        $this->service(ReinitableConfigInterface::class)->reinit();

        $answer = $this->post(self::START, []);

        self::assertSame('1', $this->stored());
        self::assertSame([$this->websiteName()], $answer['offWebsites'] ?? null);
        self::assertFalse($this->service(ScopeConfigInterface::class)->isSetFlag(
            ObservationSettings::XML_PATH_ENABLED,
            ScopeInterface::SCOPE_WEBSITES,
            $this->websiteId()
        ));
    }

    /**
     * The switch as stored at the default scope
     *
     * @return string|null
     */
    private function stored(): ?string
    {
        $value = $this->service(ScopeConfigInterface::class)->getValue(ObservationSettings::XML_PATH_ENABLED);

        return is_scalar($value) ? (string) $value : null;
    }

    private function websiteId(): int
    {
        return (int) $this->service(StoreManagerInterface::class)->getDefaultStoreView()?->getWebsiteId();
    }

    private function websiteName(): string
    {
        return (string) $this->service(StoreManagerInterface::class)->getWebsite($this->websiteId())->getName();
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function service(string $class): object
    {
        $object = $this->testObjectManager()->get($class);
        self::assertInstanceOf($class, $object);

        return $object;
    }
}
