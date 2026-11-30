<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNames;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\TestCase;

/**
 * The module's own cookies and storage keys are exactly the names the shared vector lists, the ones the storefront's
 * script tests hold every written key to: the declared ones a visitor may hold, the others only a tester
 */
class OwnStorageNamesTest extends TestCase
{
    public function testItCoversEveryNameTheModuleWritesAndDeclaresExactlyTheOnesAVisitorMayHold(): void
    {
        $names = $this->names();
        $declared = [];
        foreach (Vectors::records(Vectors::load('own-names'), 'names') as $record) {
            $kind = StorageKind::from(Vectors::string($record, 'storage'));
            $name = Vectors::string($record, 'name');
            self::assertTrue($names->covers($kind, $name), $kind->value . ' ' . $name);
            if (Vectors::bool($record, 'declared')) {
                $declared[] = $kind->value . ' ' . $name;
            }
        }

        self::assertSame($declared, $this->keys($names->declared()));
    }

    public function testTheConsentCookieComesFirstWithItsPhrasesAndEveryEntryIsWorded(): void
    {
        $declared = $this->names()->declared();

        self::assertSame(StorageKind::Cookie, $declared[0]['kind'] ?? null);
        self::assertSame('Remembers which kinds of cookies you allowed.', $declared[0]['purpose']);
        self::assertSame('Until your choice expires', $declared[0]['retention']);
        foreach ($declared as $own) {
            self::assertNotSame('', $own['purpose'], $own['name']);
            self::assertNotSame('', $own['retention'], $own['name']);
        }
    }

    public function testTheCookiesFollowTheConfiguredNameAndAnyOtherNameIsNotTheModules(): void
    {
        $names = $this->names('shop_consent');

        self::assertSame('cookie shop_consent', $this->keys($names->declared())[0] ?? null);
        self::assertTrue($names->covers(StorageKind::Cookie, 'shop_consent'));
        self::assertTrue($names->covers(StorageKind::Cookie, 'shop_consent_test'));
        self::assertTrue($names->covers(StorageKind::Cookie, 'shop_consent_test_mode'));
        self::assertFalse($names->covers(StorageKind::Cookie, 'hryvinskyi_cookie_consent'));
        self::assertFalse($names->covers(StorageKind::Cookie, 'shop_consent_other'));
        self::assertFalse($names->covers(StorageKind::Cookie, '_ga'));
    }

    public function testAKeyCountsOnlyInTheStorageTheModuleWritesItTo(): void
    {
        $names = $this->names();

        self::assertFalse($names->covers(StorageKind::LocalStorage, 'hryvinskyi_cookie_consent_rule_hits'));
        self::assertFalse($names->covers(StorageKind::Cookie, 'hryvinskyi_cookie_consent_pending'));
        self::assertFalse($names->covers(StorageKind::LocalStorage, 'hryvinskyi-consent-check-run'));
        self::assertFalse($names->covers(StorageKind::SessionStorage, 'hryvinskyi_cookie_consent'));
        self::assertTrue($names->covers(StorageKind::SessionStorage, 'hryvinskyi-consent-check-anything'));
    }

    /**
     * @param string|null $cookieName the consent cookie name setting; the default when null
     * @return OwnStorageNames
     */
    private function names(?string $cookieName = null): OwnStorageNames
    {
        $values = $cookieName === null ? [] : [ConsentCookieNames::XML_PATH_COOKIE_NAME => $cookieName];

        return new OwnStorageNames(new ConsentCookieNames(new ScopeConfigFake($values), new CookieNameGrammar()));
    }

    /**
     * @param list<array{kind: StorageKind, name: string, purpose: string, retention: string}> $declared
     * @return list<string>
     */
    private function keys(array $declared): array
    {
        return array_map(static fn (array $own): string => $own['kind']->value . ' ' . $own['name'], $declared);
    }
}
