<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Config;

use Hryvinskyi\CookieConsent\Model\Config\TextLanguageSettingsInterface;
use Magento\Config\Model\Config;
use Magento\Config\Model\Config\Structure;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * "Keep the Default texts" is a store view's own flag: the settings page offers it at a store view only, saves it
 * there, and the reader answers it for that store view
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class TextLanguageSettingsTest extends TestCase
{
    private const PATH = 'hryvinskyi_cookie_consent/texts/keep_default_texts';

    public function testTheSettingsPageOffersTheFieldAtAStoreViewOnly(): void
    {
        $structure = Bootstrap::getObjectManager()->get(Structure::class);
        self::assertInstanceOf(Structure::class, $structure);
        $field = $structure->getElement(self::PATH);
        self::assertNotNull($field, 'The settings page has no such field.');

        $reach = [];
        $scopes = [
            ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
            ScopeInterface::SCOPE_WEBSITE,
            ScopeInterface::SCOPE_STORE,
        ];
        foreach ($scopes as $scope) {
            $field->setData($field->getData(), $scope);
            $reach[$scope] = $field->isVisible();
        }

        self::assertSame(['default' => false, 'website' => false, 'store' => true], $reach);
    }

    /**
     * The configuration model reloads the application's configuration after it saves, so the saved row would stay in
     * the loaded configuration after the framework rolls the row back. The test removes the row and reloads the
     * configuration itself, which leaves both as the rollback leaves the table.
     */
    public function testTheFlagSavedAtAStoreViewIsStoredForThatStoreView(): void
    {
        $config = Bootstrap::getObjectManager()->create(Config::class);
        self::assertInstanceOf(Config::class, $config);
        $config->setData('section', 'hryvinskyi_cookie_consent');
        $config->setData('store', '1');
        $config->setData('groups', ['texts' => ['fields' => ['keep_default_texts' => ['value' => '1']]]]);
        $config->save();

        $stored = $this->storedRows();
        $this->forgetSavedRows();

        self::assertSame([['scope' => 'stores', 'scope_id' => '1', 'value' => '1']], $stored);
    }

    #[ConfigFixture(self::PATH, '1', 'store', 'default')]
    public function testTheReaderAnswersTheStoreViewsFlag(): void
    {
        self::assertTrue($this->settings()->keepsDefaultTexts(1));
    }

    public function testAStoreViewThatSaidNothingDoesNotKeepTheDefaultTexts(): void
    {
        self::assertFalse($this->settings()->keepsDefaultTexts(1));
    }

    /**
     * Delete every stored row of the flag and reload the application's configuration without it
     */
    private function forgetSavedRows(): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $resource->getConnection()->delete(
            $resource->getTableName('core_config_data'),
            ['path = ?' => self::PATH]
        );
        $config = Bootstrap::getObjectManager()->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
    }

    /**
     * Every stored row of the flag, whatever its scope
     *
     * @return list<array{scope: string, scope_id: string, value: string}>
     */
    private function storedRows(): array
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        $select = $connection->select()
            ->from($resource->getTableName('core_config_data'), ['scope', 'scope_id', 'value'])
            ->where('path = ?', self::PATH);

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            self::assertIsArray($row);
            $rows[] = [
                'scope' => is_scalar($row['scope'] ?? null) ? (string) $row['scope'] : '',
                'scope_id' => is_scalar($row['scope_id'] ?? null) ? (string) $row['scope_id'] : '',
                'value' => is_scalar($row['value'] ?? null) ? (string) $row['value'] : '',
            ];
        }

        return $rows;
    }

    private function settings(): TextLanguageSettingsInterface
    {
        $settings = Bootstrap::getObjectManager()->get(TextLanguageSettingsInterface::class);
        self::assertInstanceOf(TextLanguageSettingsInterface::class, $settings);

        return $settings;
    }
}
