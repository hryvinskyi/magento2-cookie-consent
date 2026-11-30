<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\SetupProgressInterface;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;
use Hryvinskyi\CookieConsent\Model\Status\BannerLivenessInterface;
use Hryvinskyi\CookieConsent\Model\Status\SetupProgress;
use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMoments;
use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMomentsInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The consent wizard's live item saved through its endpoint, the real container and the database: switching the banner
 * on writes the switch at the default scope through the configuration's save, whose field rule records the moment;
 * keeping it off on a fresh installation still finishes setup; a website's own value stays; keeping it off for a
 * website writes that website alone and leaves the default scope as it is; keeping it off for a store view writes
 * that store view alone, so the storefront and the status read it off there while its website and a sibling store
 * view stay on; a scope outside the tree is refused; a switch the deployment configuration fixes is refused with the
 * lock's own reason
 *
 * The parent class adds the access tests of the endpoint for the setup's access rule. Every moment the item touches
 * is cleared first and the switch stored off at the default scope with no value of the default website's or the
 * default store view's own; the switch's rows are deleted again and the configuration read again after every test.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class ConsentWizardLiveTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const SAVE = 'backend/cookieconsent/wizard_live/save';
    private const ENV_LOCK = 'CONFIG__DEFAULT__HRYVINSKYI_COOKIE_CONSENT__GENERAL__ENABLED';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @var string
     */
    protected $uri = self::SAVE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Start from a fresh installation's switch, and send requests the way the browser does
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $milestones = $this->service(MilestonesInterface::class);
        foreach ([SetupProgress::FINISHED, SwitchOnMoments::FIRST, 'banner_on_default'] as $code) {
            $milestones->clear($code);
        }
        $milestones->clear('banner_on_website_' . $this->websiteId());
        $milestones->clear('banner_on_store_' . $this->storeId());
        $writer = $this->service(WriterInterface::class);
        $writer->save(ConsentSettings::XML_PATH_ENABLED, '0');
        $writer->delete(ConsentSettings::XML_PATH_ENABLED, 'websites', $this->websiteId());
        $writer->delete(ConsentSettings::XML_PATH_ENABLED, 'stores', $this->storeId());
        $this->service(ReinitableConfigInterface::class)->reinit();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['on' => false]);
    }

    /**
     * Take the switch's rows and the deployment lock away again, and read the configuration again
     *
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        unset($_ENV[self::ENV_LOCK]);
        $writer = $this->service(WriterInterface::class);
        $writer->delete(ConsentSettings::XML_PATH_ENABLED);
        $writer->delete(ConsentSettings::XML_PATH_ENABLED, 'websites', $this->websiteId());
        $writer->delete(ConsentSettings::XML_PATH_ENABLED, 'stores', $this->storeId());
        $this->service(ReinitableConfigInterface::class)->reinit();
        parent::tearDown();
    }

    public function testSwitchingOnStoresTheSwitchAtTheDefaultScopeAndRecordsTheMoment(): void
    {
        $answer = $this->post(self::SAVE, ['on' => true]);

        self::assertSame(['saved', true, true], [
            $answer['outcome'] ?? null,
            $answer['stored'] ?? null,
            $answer['setupFinished'] ?? null,
        ]);
        self::assertSame('1', $this->stored());
        $moments = $this->service(SwitchOnMomentsInterface::class);
        self::assertNotNull($moments->forStore($this->storeId(), $this->websiteId()));
        self::assertNotNull($this->service(SetupProgressInterface::class)->getSetupFinishedAt());
        self::assertSame($answer, $this->post(self::SAVE, ['on' => true]), 'the same body again answers the same');
    }

    public function testKeepingTheBannerOffOnAFreshInstallationFinishesSetup(): void
    {
        $progress = $this->service(SetupProgressInterface::class);
        self::assertFalse($progress->isSetUp());

        $answer = $this->post(self::SAVE, ['on' => false]);

        self::assertSame(['saved', false, true], [
            $answer['outcome'] ?? null,
            $answer['stored'] ?? null,
            $answer['setupFinished'] ?? null,
        ]);
        self::assertTrue($progress->isSetUp());
        self::assertNull($this->service(SwitchOnMomentsInterface::class)->firstSwitchedOn());
        self::assertSame('0', $this->stored());
    }

    public function testAWebsitesOwnValueStays(): void
    {
        $this->service(WriterInterface::class)
            ->save(ConsentSettings::XML_PATH_ENABLED, '0', 'websites', $this->websiteId());
        $this->service(ReinitableConfigInterface::class)->reinit();

        $answer = $this->post(self::SAVE, ['on' => true]);

        self::assertSame('1', $this->stored());
        self::assertFalse($this->service(ScopeConfigInterface::class)
            ->isSetFlag(ConsentSettings::XML_PATH_ENABLED, 'websites', $this->websiteId()));
        $scopes = $answer['scopes'] ?? null;
        self::assertIsArray($scopes);
        self::assertContains(
            ['id' => 'website:' . $this->websiteId(), 'name' => $this->websiteName(), 'own' => true, 'value' => false],
            $scopes
        );
    }

    public function testKeepingTheBannerOffForAWebsiteWritesThatWebsiteAlone(): void
    {
        $this->service(WriterInterface::class)->save(ConsentSettings::XML_PATH_ENABLED, '1');
        $this->service(ReinitableConfigInterface::class)->reinit();
        $website = 'website:' . $this->websiteId();

        $answer = $this->post(self::SAVE, ['on' => false, 'scope' => $website]);

        self::assertSame(['saved', true, true], [
            $answer['outcome'] ?? null,
            $answer['stored'] ?? null,
            $answer['setupFinished'] ?? null,
        ]);
        self::assertSame('1', $this->stored(), 'the default scope keeps showing the banner');
        self::assertSame('0', $this->storedAtWebsite(), 'the website holds the choice as its own');
        $scopes = $answer['scopes'] ?? null;
        self::assertIsArray($scopes);
        self::assertContains(
            ['id' => $website, 'name' => $this->websiteName(), 'own' => true, 'value' => false],
            $scopes
        );
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    public function testKeepingTheBannerOffForAStoreViewWritesThatStoreViewAlone(): void
    {
        $this->service(WriterInterface::class)->save(ConsentSettings::XML_PATH_ENABLED, '1');
        $this->service(ReinitableConfigInterface::class)->reinit();
        $sibling = (int) $this->service(StoreManagerInterface::class)->getStore('fixture_second_store')->getId();

        $answer = $this->post(self::SAVE, ['on' => false, 'scope' => 'store:' . $this->storeId()]);

        self::assertSame(['saved', true, true], [
            $answer['outcome'] ?? null,
            $answer['stored'] ?? null,
            $answer['setupFinished'] ?? null,
        ]);
        self::assertSame('1', $this->stored(), 'the default scope keeps showing the banner');
        self::assertNull($this->storedAtWebsite(), 'the website holds no value of its own');
        self::assertSame('0', $this->storedAt('stores', $this->storeId()), 'the store view holds the choice');
        $settings = $this->service(ConsentSettingsInterface::class);
        $liveness = $this->service(BannerLivenessInterface::class);
        self::assertSame(
            [false, true, false, true],
            [
                $settings->isEnabled($this->storeId()),
                $settings->isEnabled($sibling),
                $liveness->isLive($this->storeId()),
                $liveness->isLive($sibling),
            ],
            'the storefront and the status read the store view off and its sibling on'
        );
        $scopes = $answer['scopes'] ?? null;
        self::assertIsArray($scopes);
        self::assertContains(
            ['id' => 'website:' . $this->websiteId(), 'name' => $this->websiteName(), 'own' => false, 'value' => true],
            $scopes
        );
        self::assertContains(
            ['id' => 'store:' . $sibling, 'name' => 'Fixture Store', 'own' => false, 'value' => true],
            $scopes
        );
    }

    public function testAScopeOutsideTheTreeIsRefusedAndWritesNothing(): void
    {
        self::assertSame(
            ['error' => 'body'],
            $this->post(self::SAVE, ['on' => true, 'scope' => 'store:99999'], 400)
        );
        self::assertSame('0', $this->stored());
        self::assertNull($this->storedAtWebsite());
        self::assertFalse($this->service(SetupProgressInterface::class)->isSetUp());
    }

    public function testASwitchTheDeploymentConfigurationFixesIsRefusedWithTheLocksReason(): void
    {
        $_ENV[self::ENV_LOCK] = '0';
        $this->service(ReinitableConfigInterface::class)->reinit();

        $answer = $this->post(self::SAVE, ['on' => true]);

        self::assertSame(['refused', 'locked', false], [
            $answer['outcome'] ?? null,
            $answer['reason'] ?? null,
            $answer['setupFinished'] ?? null,
        ]);
        self::assertIsString($answer['message'] ?? null);
        self::assertNotSame('', $answer['message']);
        self::assertFalse($this->service(SetupProgressInterface::class)->isSetUp());
    }

    public function testABodyWithoutAYesOrNoIsRefused(): void
    {
        self::assertSame(['error' => 'body'], $this->post(self::SAVE, ['on' => 'yes'], 400));
    }

    /**
     * The switch as the default scope reads it, from the database
     *
     * @return string|null
     */
    private function stored(): ?string
    {
        $this->service(ReinitableConfigInterface::class)->reinit();
        $value = $this->service(ScopeConfigInterface::class)->getValue(ConsentSettings::XML_PATH_ENABLED);

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * The default website's own value of the switch, from the database; null while it holds none
     *
     * @return string|null
     */
    private function storedAtWebsite(): ?string
    {
        return $this->storedAt('websites', $this->websiteId());
    }

    /**
     * A scope's own value of the switch, from the database; null while it holds none
     *
     * @param string $scope
     * @param int $scopeId
     * @return string|null
     */
    private function storedAt(string $scope, int $scopeId): ?string
    {
        $resource = $this->service(ResourceConnection::class);
        $connection = $resource->getConnection();
        $values = $connection->fetchCol(
            $connection->select()
                ->from($resource->getTableName('core_config_data'), ['value'])
                ->where('path = ?', ConsentSettings::XML_PATH_ENABLED)
                ->where('scope = ?', $scope)
                ->where('scope_id = ?', $scopeId)
        );
        $value = $values[0] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * The default store view's id
     *
     * @return int
     */
    private function storeId(): int
    {
        return (int) $this->service(StoreManagerInterface::class)->getDefaultStoreView()?->getId();
    }

    /**
     * The default website's id
     *
     * @return int
     */
    private function websiteId(): int
    {
        return (int) $this->service(StoreManagerInterface::class)->getDefaultStoreView()?->getWebsiteId();
    }

    /**
     * The default website's name
     *
     * @return string
     */
    private function websiteName(): string
    {
        return (string) $this->service(StoreManagerInterface::class)->getWebsite($this->websiteId())->getName();
    }

    /**
     * A service from the test's object manager, of the type asked for
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function service(string $type): object
    {
        $service = $this->testObjectManager()->get($type);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
