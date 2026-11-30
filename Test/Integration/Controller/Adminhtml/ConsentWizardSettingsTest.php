<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Magento\Config\Model\ResourceModel\Config\Data\CollectionFactory as ConfigDataCollectionFactory;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The settings of the consent wizard's Rules and Texts steps saved through the wizard package's save endpoint: each
 * lands on the configuration path the configuration page's own field stores it under (the record retention's field
 * stores under `records/`), and that field's save rule applies, so a banner message one character past its limit is
 * refused
 *
 * The parent class adds the access tests of the save endpoint for the setup's access rule. Configuration a test
 * writes outside the test's transaction is put back, and the configuration is read again afterwards.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class ConsentWizardSettingsTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const SAVE = 'backend/hryvinskyi_setup_wizard/wizard/save/id/cookie_consent';
    private const SECTION = 'hryvinskyi_cookie_consent/';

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
     * Send requests the way the browser does, the parent's access tests included
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['changes' => []]);
    }

    /**
     * Read the configuration again, so no later test reads a value of this one
     *
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $config = $this->testObjectManager()->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
        parent::tearDown();
    }

    public function testSettingsOfBothStepsLandOnTheConfigurationPaths(): void
    {
        $store = 'store:' . $this->storeViewId();
        $answer = $this->post(self::SAVE, ['changes' => [
            $this->set('default', 'model', 'opt_out'),
            $this->set('default', 'privacy_signal', true),
            $this->set('default', 'lifetime', '365'),
            $this->set('default', 'reload_on_withdraw', true),
            $this->set('default', 'retention', '730'),
            $this->set('default', 'text_title', '  We use cookies  '),
            $this->set('default', 'text_message', "Necessary cookies make the shop work.\nYou choose the rest."),
            $this->set('default', 'text_accept', 'Accept all'),
            $this->set('default', 'text_reject', 'Reject all'),
            $this->set('default', 'text_choose', 'Let me choose'),
            $this->set('default', 'text_link', 'Privacy policy'),
            $this->set($store, 'keep_default_texts', true),
        ]]);

        self::assertIsArray($answer['results'] ?? null);
        self::assertSame(
            array_fill(0, 12, 'saved'),
            array_column($answer['results'], 'status'),
            (string) json_encode($answer['results'])
        );
        self::assertSame(
            [
                'consent/model' => 'opt_out',
                'consent/privacy_signal' => '1',
                'consent/lifetime_days' => '365',
                'consent/reload_on_withdraw' => '1',
                'records/retention_days' => '730',
                'texts/title' => 'We use cookies',
                'texts/message' => "Necessary cookies make the shop work.\nYou choose the rest.",
                'texts/accept' => 'Accept all',
                'texts/reject' => 'Reject all',
                'texts/choose' => 'Let me choose',
                'texts/link' => 'Privacy policy',
            ],
            $this->storedValues([
                'consent/model',
                'consent/privacy_signal',
                'consent/lifetime_days',
                'consent/reload_on_withdraw',
                'records/retention_days',
                'texts/title',
                'texts/message',
                'texts/accept',
                'texts/reject',
                'texts/choose',
                'texts/link',
            ])
        );
        self::assertSame(
            '1',
            $this->storedValue('texts/keep_default_texts', ScopeInterface::SCOPE_STORES, $this->storeViewId())
        );
    }

    /**
     * A refused value rolls back the configuration model's own transaction; inside the transaction the database
     * isolation keeps open, that rollback would poison every later write of the test, so this test writes for real
     * and puts the stored rows back itself.
     *
     * @return void
     */
    #[DbIsolation(false)]
    public function testMessagePastItsLimitIsRefusedByItsOwnSaveRule(): void
    {
        $paths = [self::SECTION . 'texts/message', self::SECTION . 'texts/title'];
        $rows = $this->storedRows($paths);
        try {
            $before = $this->storedValue('texts/message');
            $answer = $this->post(self::SAVE, ['changes' => [
                $this->set('default', 'text_message', str_repeat('ä', 1001)),
                $this->set('default', 'text_title', 'Cookies'),
            ]]);

            $results = $answer['results'] ?? null;
            self::assertIsArray($results);
            self::assertSame('failed', $this->at($results, 0, 'status'));
            self::assertSame('refused', $this->at($results, 0, 'reason'));
            self::assertSame('saved', $this->at($results, 1, 'status'));
            self::assertSame($before, $this->storedValue('texts/message'));
            self::assertSame('Cookies', $this->storedValue('texts/title'));

            $accepted = $this->post(self::SAVE, ['changes' => [
                $this->set('default', 'text_message', str_repeat('ä', 1000)),
            ]]);
            self::assertSame('saved', $this->at($accepted, 'results', 0, 'status'));
        } finally {
            $this->restoreRows($paths, $rows);
        }
    }

    /**
     * A `set` change of the save body
     *
     * @param string $scope
     * @param string $key
     * @param mixed $value
     * @return array<string, mixed>
     */
    private function set(string $scope, string $key, mixed $value): array
    {
        return ['scope' => $scope, 'key' => $key, 'op' => 'set', 'value' => $value];
    }

    /**
     * The values the store reads now at the default scope, by path below the section
     *
     * @param list<string> $paths
     * @return array<string, mixed>
     */
    private function storedValues(array $paths): array
    {
        $values = [];
        foreach ($paths as $path) {
            $values[$path] = $this->storedValue($path);
        }

        return $values;
    }

    /**
     * A value the store reads now, below the section, after the configuration is read again
     *
     * @param string $path
     * @param string $scopeType
     * @param int|null $scopeId
     * @return mixed
     */
    private function storedValue(string $path, string $scopeType = 'default', ?int $scopeId = null): mixed
    {
        $config = $this->testObjectManager()->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
        $scopeConfig = $this->testObjectManager()->get(ScopeConfigInterface::class);
        self::assertInstanceOf(ScopeConfigInterface::class, $scopeConfig);

        return $scopeConfig->getValue(self::SECTION . $path, $scopeType, $scopeId);
    }

    /**
     * The rows stored at the default scope for the paths
     *
     * @param list<string> $paths
     * @return array<string, string>
     */
    private function storedRows(array $paths): array
    {
        $collections = $this->testObjectManager()->get(ConfigDataCollectionFactory::class);
        self::assertInstanceOf(ConfigDataCollectionFactory::class, $collections);
        $collection = $collections->create();
        $collection->addFieldToFilter('path', ['in' => $paths]);
        $collection->addFieldToFilter('scope', 'default');
        $rows = [];
        foreach ($collection->getItems() as $row) {
            $path = $row->getData('path');
            $value = $row->getData('value');
            self::assertIsString($path);
            self::assertIsScalar($value, $path . ' holds no value it could be put back with');
            $rows[$path] = (string) $value;
        }

        return $rows;
    }

    /**
     * Put the default-scope rows of the paths back as they were
     *
     * @param list<string> $paths
     * @param array<string, string> $rows
     * @return void
     */
    private function restoreRows(array $paths, array $rows): void
    {
        $writer = $this->testObjectManager()->get(WriterInterface::class);
        self::assertInstanceOf(WriterInterface::class, $writer);
        foreach ($paths as $path) {
            if (array_key_exists($path, $rows)) {
                $writer->save($path, $rows[$path]);
                continue;
            }
            $writer->delete($path);
        }
    }
}
