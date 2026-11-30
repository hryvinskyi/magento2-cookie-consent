<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNames;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNamesInterface;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNamesInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReporterInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;
use Hryvinskyi\CookieConsent\Setup\Patch\Data\DeclareOwnSessionKeys;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The module's own cookies and storage keys through the real container and database: an installation declares every
 * one a visitor may hold, as necessary and required, and the inbox of observed names takes none of them, declared or
 * written in test mode only
 *
 * The reporter writes nothing inside an open transaction, so the inbox test runs without the isolating transaction;
 * it removes every row the module's own names could have left, whatever the outcome.
 */
class OwnStorageNamesTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testTheContainerGivesTheList(): void
    {
        self::assertInstanceOf(OwnStorageNames::class, $this->objectManager->get(OwnStorageNamesInterface::class));
    }

    #[DbIsolation(true)]
    public function testTheInstallationDeclaresEveryNameAVisitorMayHoldAsNecessaryAndRequired(): void
    {
        $patch = $this->objectManager->create(DeclareOwnSessionKeys::class);
        self::assertInstanceOf(DeclareOwnSessionKeys::class, $patch);
        $patch->apply();

        $declared = [];
        $trackers = $this->objectManager->get(DeclaredTrackersInterface::class);
        self::assertInstanceOf(DeclaredTrackersInterface::class, $trackers);
        foreach ($trackers->all() as $tracker) {
            $declared[$this->key($tracker->getStorageKind(), $tracker->getPattern()->getValue())] = $tracker;
        }

        foreach ($this->own()->declared() as $own) {
            $tracker = $declared[$this->key($own['kind'], $own['name'])] ?? null;
            self::assertInstanceOf(DeclaredTrackerInterface::class, $tracker, $own['name']);
            self::assertSame('necessary', $tracker->getCategoryCode(), $own['name']);
            self::assertTrue($tracker->isRequired(), $own['name']);
        }
        self::assertArrayHasKey('session_storage hryvinskyi_cookie_consent_rule_hits', $declared);
    }

    #[DbIsolation(false)]
    #[Config(ObservationSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheInboxTakesNoneOfTheModulesOwnNames(): void
    {
        $cookies = $this->objectManager->get(ConsentCookieNamesInterface::class);
        self::assertInstanceOf(ConsentCookieNamesInterface::class, $cookies);
        $names = [
            [StorageKind::Cookie, [$cookies->configured(), $cookies->testVariant(), $cookies->marker()]],
            [StorageKind::LocalStorage, ['hryvinskyi_cookie_consent_pending']],
            [StorageKind::SessionStorage, [
                'hryvinskyi_cookie_consent_observed',
                'hryvinskyi_cookie_consent_rule_hits',
                'hryvinskyi_cookie_consent_visit',
                'hryvinskyi-cc-withdrawn',
                'hryvinskyi-consent-check-run',
                'hryvinskyi-consent-check-signal',
            ]],
        ];
        $rows = $this->objectManager->get(ObservationTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $rows);
        $reporter = $this->objectManager->get(ObservationReporterInterface::class);
        self::assertInstanceOf(ObservationReporterInterface::class, $reporter);
        $store = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $store);
        $storeId = (int) $store->getStore('default')->getId();
        $probe = ObservationTableRows::PREFIX . 'own_names_probe';
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);

        try {
            foreach ($names as [$kind, $list]) {
                $reporter->report($storeId, [...$list, $probe], $kind, Evidence::Browser, '/', '');
            }

            self::assertNotNull($rows->row(StorageKind::Cookie, $probe), 'the inbox takes reports from this store');
            foreach ($names as [$kind, $list]) {
                foreach ($list as $name) {
                    self::assertNull($rows->row($kind, $name), $kind->value . ' ' . $name);
                }
            }
        } finally {
            foreach ($names as [$kind, $list]) {
                foreach ($list as $name) {
                    $rows->connection()->delete(
                        $resource->getTableName(Observation::TABLE),
                        [Observation::STORAGE_KIND . ' = ?' => $kind->value, Observation::NAME . ' = ?' => $name]
                    );
                }
            }
            $rows->removeTestRows();
        }
    }

    private function own(): OwnStorageNamesInterface
    {
        $own = $this->objectManager->get(OwnStorageNamesInterface::class);
        self::assertInstanceOf(OwnStorageNamesInterface::class, $own);

        return $own;
    }

    private function key(StorageKind $kind, string $name): string
    {
        return $kind->value . ' ' . $name;
    }
}
