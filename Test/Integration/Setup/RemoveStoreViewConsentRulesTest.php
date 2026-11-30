<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Setup;

use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Setup\Patch\Data\RemoveStoreViewConsentRules;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The patch deletes the store-view values of the three consent settings set per website, and nothing else: the
 * banner's switch, set per store view, keeps its store-view values
 */
#[DbIsolation(true)]
class RemoveStoreViewConsentRulesTest extends TestCase
{
    private const MOVED = [
        ConsentSettings::XML_PATH_LIFETIME_DAYS,
        ConsentSettings::XML_PATH_PRIVACY_SIGNAL,
        ConsentSettings::XML_PATH_RELOAD_ON_WITHDRAW,
    ];

    public function testStoreViewRowsOfTheThreeSettingsGoAndEveryOtherRowStays(): void
    {
        $writer = $this->writer();
        foreach (self::MOVED as $path) {
            $writer->save($path, '1', ScopeInterface::SCOPE_STORES, 1);
            $writer->save($path, '1', ScopeInterface::SCOPE_WEBSITES, 1);
            $writer->save($path, '1', ScopeConfigInterface::SCOPE_TYPE_DEFAULT, 0);
        }
        $writer->save(ConsentSettings::XML_PATH_MODEL, 'opt_out', ScopeInterface::SCOPE_STORES, 1);
        $writer->save(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORES, 1);
        $writer->save(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_WEBSITES, 1);

        $this->patch()->apply();

        foreach (self::MOVED as $path) {
            self::assertSame(
                [ScopeConfigInterface::SCOPE_TYPE_DEFAULT, ScopeInterface::SCOPE_WEBSITES],
                $this->scopes($path),
                $path
            );
        }
        self::assertSame([ScopeInterface::SCOPE_STORES], $this->scopes(ConsentSettings::XML_PATH_MODEL));
        self::assertContains(
            ScopeInterface::SCOPE_STORES,
            $this->scopes(ConsentSettings::XML_PATH_ENABLED),
            'the banner is switched per store view, so its store-view value stays'
        );
    }

    public function testWithNoStoreViewRowsThePatchChangesNothing(): void
    {
        $this->writer()->save(ConsentSettings::XML_PATH_LIFETIME_DAYS, '183', ScopeInterface::SCOPE_WEBSITES, 1);

        $this->patch()->apply();

        self::assertSame([ScopeInterface::SCOPE_WEBSITES], $this->scopes(ConsentSettings::XML_PATH_LIFETIME_DAYS));
    }

    /**
     * The scopes a path holds a row at, sorted
     *
     * @param string $path
     * @return list<string>
     */
    private function scopes(string $path): array
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        $select = $connection->select()
            ->from($resource->getTableName('core_config_data'), ['scope'])
            ->where('path = ?', $path)
            ->order('scope');

        $scopes = [];
        foreach ($connection->fetchCol($select) as $scope) {
            $scopes[] = is_string($scope) ? $scope : '';
        }

        return $scopes;
    }

    private function patch(): RemoveStoreViewConsentRules
    {
        $patch = Bootstrap::getObjectManager()->create(RemoveStoreViewConsentRules::class);
        self::assertInstanceOf(RemoveStoreViewConsentRules::class, $patch);

        return $patch;
    }

    private function writer(): WriterInterface
    {
        $writer = Bootstrap::getObjectManager()->get(WriterInterface::class);
        self::assertInstanceOf(WriterInterface::class, $writer);

        return $writer;
    }
}
