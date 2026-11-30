<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Cookie;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Config\Backend\CookieName;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributesInterface;
use Hryvinskyi\CookieConsent\Model\Guard\ExemptNamesInterface;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Magento\Framework\Exception\ValidatorException;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A renamed consent cookie, through the container: the settings document prints the new name, the cookie's
 * attributes — which the issuer writes with — carry it, and the guard exempts the new name with its test variant
 * and marker instead of the old ones; saving a new name moves the module's own declared consent cookie to it; the
 * setting's backend model refuses the session cookie's name
 *
 * The saved setting and the moved tracker go back with the test's transaction.
 */
#[DbIsolation(true)]
class ConsentCookieRenameTest extends TestCase
{
    private const STORE = 'default';
    private const RENAMED = 'shop_consent';

    #[AppArea('frontend')]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ConsentCookieNames::XML_PATH_COOKIE_NAME, self::RENAMED)]
    public function testTheSettingsDocumentTheIssuersAttributesAndTheGuardUseTheNewName(): void
    {
        $storeId = $this->storeId();
        $this->resetPolicy();

        $document = json_decode(
            self::service(SettingsDocumentInterface::class)->forStore($storeId),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        self::assertIsArray($document);
        $cookie = $document['cookie'] ?? null;
        self::assertIsArray($cookie);
        self::assertSame(self::RENAMED, $cookie['name'] ?? null);

        self::assertSame(self::RENAMED, self::service(CookieAttributesInterface::class)->forStore($storeId)->getName());

        $exempt = self::service(ExemptNamesInterface::class);
        self::assertTrue($exempt->covers(self::RENAMED));
        self::assertTrue($exempt->covers(self::RENAMED . '_test'));
        self::assertTrue($exempt->covers(self::RENAMED . '_test_mode'));
        self::assertFalse($exempt->covers(VisitorConsentInterface::COOKIE_NAME), 'The old name is no longer exempt.');
    }

    #[AppArea('adminhtml')]
    public function testSavingANewNameMovesTheModulesOwnDeclaredCookieToIt(): void
    {
        $trackers = self::service(TrackerRepositoryInterface::class);
        $own = $trackers->find(StorageKind::Cookie, VisitorConsentInterface::COOKIE_NAME);
        self::assertNotNull($own, 'The installation declares the module\'s own consent cookie.');

        $model = $this->backend(self::RENAMED);
        $model->setData('scope', 'default');
        $model->setData('scope_id', 0);
        $model->save();

        $moved = $trackers->find(StorageKind::Cookie, self::RENAMED);
        self::assertNotNull($moved, 'The declared tracker follows the new name.');
        self::assertSame($own->getId(), $moved->getId(), 'The same tracker is moved, not a new one declared.');
        self::assertTrue($moved->isRequired());
        self::assertNull(
            $trackers->find(StorageKind::Cookie, VisitorConsentInterface::COOKIE_NAME),
            'The old name is no longer declared.'
        );
    }

    #[AppArea('adminhtml')]
    public function testTheSettingRefusesTheSessionCookiesNames(): void
    {
        foreach (['PHPSESSID', 'admin'] as $sessionName) {
            try {
                $this->backend($sessionName)->beforeSave();
                self::fail('The name "' . $sessionName . '" is refused.');
            } catch (ValidatorException $e) {
                self::assertStringContainsString('session cookie', $e->getMessage());
            }
        }
    }

    #[AppArea('adminhtml')]
    public function testTheSettingRefusesARequiredPlatformCookiesNameAndKeepsAUsableOne(): void
    {
        try {
            $this->backend('form_key')->beforeSave();
            self::fail('A required platform cookie\'s name is refused.');
        } catch (ValidatorException $e) {
            self::assertStringContainsString('already needs a cookie of this name', $e->getMessage());
        }

        $usable = $this->backend(' ' . self::RENAMED . ' ');
        $usable->beforeSave();
        self::assertSame(self::RENAMED, $usable->getValue());
    }

    private function backend(string $value): CookieName
    {
        $model = Bootstrap::getObjectManager()->create(CookieName::class);
        self::assertInstanceOf(CookieName::class, $model);
        $model->setData('path', ConsentCookieNames::XML_PATH_COOKIE_NAME);
        $model->setData('value', $value);

        return $model;
    }

    private function resetPolicy(): void
    {
        $policy = self::service(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $policy);
        $policy->_resetState();
    }

    private function storeId(): int
    {
        return (int) self::service(StoreManagerInterface::class)->getStore(self::STORE)->getId();
    }

    /**
     * A shared instance from the container of the current area, of the class asked for
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
