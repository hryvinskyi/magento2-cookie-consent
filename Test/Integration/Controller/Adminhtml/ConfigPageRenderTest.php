<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The module's configuration page as the admin renders it at each scope: the seven fieldsets, and in each only the
 * fields that can be set at that scope
 *
 * The parent class adds the page's access tests.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class ConfigPageRenderTest extends AbstractBackendController
{
    private const SECTION = 'hryvinskyi_cookie_consent';

    /**
     * @var string
     */
    protected $resource = 'Magento_Config::config';

    /**
     * @var string
     */
    protected $uri = 'backend/admin/system_config/edit/section/' . self::SECTION;

    public function testTheDefaultScopeDrawsEveryFieldsetAndEveryField(): void
    {
        $body = $this->page('');

        foreach (['general', 'consent', 'banner', 'texts', 'observations', 'gate', 'developer'] as $fieldset) {
            self::assertStringContainsString('id="' . self::SECTION . '_' . $fieldset . '"', $body, $fieldset);
        }
        foreach ([
            'general_enabled', 'general_revision', 'consent_model', 'consent_lifetime_days',
            'consent_retention_days', 'consent_native_categories', 'banner_look', 'banner_z_index', 'texts_title',
            'texts_privacy_page', 'observations_enabled', 'observations_sample', 'observations_auto_declare',
            'gate_enabled', 'gate_skip_paths', 'gate_mode', 'developer_console_log', 'developer_delivery',
        ] as $field) {
            self::assertTrue($this->drawsField($body, $field), $field);
        }
    }

    public function testTheRevisionFieldShowsTheCurrentRevision(): void
    {
        $body = $this->page('');

        self::assertMatchesRegularExpression(
            '/<input[^>]*id="' . self::SECTION . '_general_revision"[^>]*value="[1-9][0-9]*"/',
            $body
        );
    }

    public function testTheWebsiteScopeDrawsWebsiteAndStoreViewFieldsOnly(): void
    {
        $body = $this->page('/website/' . $this->defaultWebsiteId());

        foreach ([
            'general_enabled', 'consent_lifetime_days', 'consent_privacy_signal', 'consent_reload_on_withdraw',
            'consent_model', 'banner_look', 'texts_title', 'observations_enabled', 'gate_enabled', 'gate_skip_paths',
            'developer_delivery',
        ] as $field) {
            self::assertTrue($this->drawsField($body, $field), $field);
        }
        foreach ([
            'general_revision', 'consent_retention_days', 'observations_sample', 'observations_keep_days',
            'observations_auto_declare', 'developer_console_log',
        ] as $field) {
            self::assertFalse($this->drawsField($body, $field), $field);
        }
    }

    public function testTheStoreViewScopeDrawsStoreViewFieldsOnly(): void
    {
        $body = $this->page('/store/' . $this->defaultStoreId());

        foreach ([
            'general_enabled', 'consent_model', 'banner_look', 'banner_accent', 'texts_message', 'gate_mode',
        ] as $field) {
            self::assertTrue($this->drawsField($body, $field), $field);
        }
        foreach ([
            'general_revision', 'general_test_mode', 'consent_lifetime_days', 'consent_privacy_signal',
            'consent_reload_on_withdraw', 'observations_enabled', 'gate_enabled', 'gate_skip_paths',
            'developer_delivery',
        ] as $field) {
            self::assertFalse($this->drawsField($body, $field), $field);
        }
        foreach (['observations', 'developer'] as $fieldset) {
            self::assertStringNotContainsString('id="' . self::SECTION . '_' . $fieldset . '"', $body, $fieldset);
        }
    }

    #[Config(ConsentSettings::XML_PATH_LIFETIME_DAYS, '180')]
    public function testAStoredLifetimeNoOptionListsIsShownAsOneMoreSelectedOption(): void
    {
        $body = $this->page('');

        self::assertMatchesRegularExpression(
            '/<option value="180" id="optId\w+"\s+selected="selected">180 days — set outside this page<\/option>/u',
            $body
        );
        self::assertStringContainsString('<option value="365"', $body);
    }

    public function testAListedLifetimeAddsNoOption(): void
    {
        $body = $this->page('');

        self::assertStringNotContainsString('set outside this page', $body);
    }

    /**
     * The page's markup at a scope
     *
     * @param string $scope the scope's part of the address, empty for the default scope
     */
    private function page(string $scope): string
    {
        $this->dispatch($this->uri . $scope);
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string) $response->getBody();
    }

    /**
     * Whether the page draws a field of the section, by its group and field id
     */
    private function drawsField(string $body, string $field): bool
    {
        return preg_match('/\bid="' . self::SECTION . '_' . preg_quote($field, '/') . '"/', $body) === 1;
    }

    private function defaultStoreId(): int
    {
        return (int) $this->storeManager()->getDefaultStoreView()?->getId();
    }

    private function defaultWebsiteId(): int
    {
        return (int) $this->storeManager()->getDefaultStoreView()?->getWebsiteId();
    }

    private function storeManager(): StoreManagerInterface
    {
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return $storeManager;
    }
}
