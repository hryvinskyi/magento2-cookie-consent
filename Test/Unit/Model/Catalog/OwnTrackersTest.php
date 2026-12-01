<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNames;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnTrackers;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The module declares its own consent cookie under its configured name and the storage keys its storefront code
 * writes: necessary, required, each with its phrases; what only test mode writes is not declared
 */
class OwnTrackersTest extends TestCase
{
    public function testItIsTheConsentCatalogue(): void
    {
        $source = $this->source();

        self::assertSame('consent', $source->getCode());
        self::assertTrue((new CategoryCodeGrammar())->isValid($source->getCode()));
        self::assertSame('Cookie Consent', $source->getLabel());
    }

    public function testItDeclaresTheConsentCookieAndTheStorefrontsStorageKeys(): void
    {
        $entries = $this->source()->trackers();

        self::assertSame(
            [
                'cookie ' . VisitorConsentInterface::COOKIE_NAME,
                'local_storage hryvinskyi_cookie_consent_pending',
                'session_storage hryvinskyi_cookie_consent_observed',
                'session_storage hryvinskyi_cookie_consent_rule_hits',
                'session_storage hryvinskyi_cookie_consent_visit',
                'session_storage hryvinskyi-cc-withdrawn',
            ],
            array_map(
                static fn (KnownTrackerInterface $entry): string => $entry->getStorageKind()->value . ' '
                    . $entry->getPattern(),
                $entries
            )
        );
        self::assertSame(
            'Remembers which blocking rules were already reported to the store.',
            $entries[3]->getPurposePhrase()
        );
        self::assertSame('Session', $entries[3]->getRetentionPhrase());
    }

    public function testEveryEntryIsNecessaryRequiredAndWorded(): void
    {
        foreach ($this->source()->trackers() as $entry) {
            self::assertSame('necessary', $entry->getCategoryCode(), $entry->getPattern());
            self::assertTrue($entry->isRequired(), $entry->getPattern());
            self::assertNotSame('', $entry->getPurposePhrase(), $entry->getPattern());
            self::assertNotSame('', $entry->getRetentionPhrase(), $entry->getPattern());
            self::assertSame(TrackerInterface::PROVIDER_STORE, $entry->getProvider(), $entry->getPattern());
            self::assertNotSame(StorageKind::Pixel, $entry->getStorageKind());
        }
    }

    public function testTheConsentCookieIsDeclaredUnderTheConfiguredNameAndTestModesCookiesAreNot(): void
    {
        $patterns = array_map(
            static fn (KnownTrackerInterface $entry): string => $entry->getPattern(),
            $this->source('shop_consent')->trackers()
        );

        self::assertSame('shop_consent', $patterns[0]);
        self::assertNotContains(VisitorConsentInterface::COOKIE_NAME, $patterns);
        self::assertNotContains('shop_consent_test', $patterns);
        self::assertNotContains('shop_consent_test_mode', $patterns);
    }

    private function source(?string $cookieName = null): OwnTrackers
    {
        $values = $cookieName === null ? [] : [ConsentCookieNames::XML_PATH_COOKIE_NAME => $cookieName];

        return new OwnTrackers(
            new KnownTrackerFactoryFake(),
            new OwnStorageNames(new ConsentCookieNames(new ScopeConfigFake($values), new CookieNameGrammar()))
        );
    }
}
