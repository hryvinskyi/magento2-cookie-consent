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
use Hryvinskyi\CookieConsent\Model\Catalog\PlatformTrackers;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The platform's catalogue builds into valid entries, holds what a storefront needs under the strict cookie guard
 * in every store the storefront writes it to, and keeps to the two categories and the required rule
 */
class PlatformTrackersTest extends TestCase
{
    /**
     * @var list<KnownTrackerInterface>
     */
    private array $entries;

    protected function setUp(): void
    {
        $this->entries = (new PlatformTrackers(new KnownTrackerFactoryFake()))->trackers();
    }

    public function testItIsTheMagentoCatalogue(): void
    {
        $source = new PlatformTrackers(new KnownTrackerFactoryFake());

        self::assertSame('magento', $source->getCode());
        self::assertTrue((new CategoryCodeGrammar())->isValid($source->getCode()));
        self::assertSame('Magento', $source->getLabel());
    }

    public function testEveryEntryIsBuiltThroughTheFactoryAndSoIsValid(): void
    {
        self::assertNotEmpty($this->entries);
        self::assertTrue(array_is_list($this->entries));
    }

    public function testNoPatternRepeatsWithinAStorageKind(): void
    {
        $keys = array_map(
            static fn (KnownTrackerInterface $entry): string => $entry->getStorageKind()->value . ' '
                . $entry->getPattern(),
            $this->entries
        );

        self::assertSame(array_values(array_unique($keys)), $keys);
    }

    public function testEveryCategoryIsNecessaryOrPreferences(): void
    {
        foreach ($this->entries as $entry) {
            self::assertContains($entry->getCategoryCode(), ['necessary', 'preferences'], $entry->getPattern());
        }
    }

    public function testEveryRequiredEntryIsNecessary(): void
    {
        foreach ($this->entries as $entry) {
            if ($entry->isRequired()) {
                self::assertSame('necessary', $entry->getCategoryCode(), $entry->getPattern());
            }
        }
    }

    public function testEveryPhraseAndProviderIsNonEmptyAndNoEntryNamesAnotherProvider(): void
    {
        foreach ($this->entries as $entry) {
            self::assertNotSame('', $entry->getPurposePhrase(), $entry->getPattern());
            self::assertNotSame('', $entry->getRetentionPhrase(), $entry->getPattern());
            self::assertSame(TrackerInterface::PROVIDER_STORE, $entry->getProvider(), $entry->getPattern());
            self::assertSame('', $entry->getProviderUrl(), $entry->getPattern());
        }
    }

    public function testItHoldsWhatAStorefrontNeedsUnderTheStrictGuard(): void
    {
        $required = [
            'cookie form_key',
            'cookie private_content_version',
            'cookie mage-messages',
            'cookie store',
            'cookie X-Magento-Vary',
            'cookie section_data_ids',
            'cookie section_data_clean',
            'cookie mage-cache-sessid',
            'cookie guest-view',
            'cookie login_redirect',
            'cookie user_allowed_save_cookie',
            'local_storage mage-cache-storage',
            'session_storage mage-cache-storage',
            'cookie mage-cache-storage',
            'local_storage mage-cache-storage-section-invalidation',
            'session_storage mage-cache-storage-section-invalidation',
            'cookie mage-cache-storage-section-invalidation',
            'local_storage mage-cache-timeout',
        ];
        $kept = [
            'cookie persistent_shopping_cart',
            'local_storage product_data_storage',
            'session_storage product_data_storage',
            'cookie product_data_storage',
            'local_storage recently_viewed_product',
            'session_storage recently_viewed_product',
            'cookie recently_viewed_product',
            'local_storage recently_viewed_product_previous',
            'session_storage recently_viewed_product_previous',
            'cookie recently_viewed_product_previous',
            'local_storage recently_compared_product',
            'session_storage recently_compared_product',
            'cookie recently_compared_product',
            'local_storage recently_compared_product_previous',
            'session_storage recently_compared_product_previous',
            'cookie recently_compared_product_previous',
        ];

        $byKey = [];
        foreach ($this->entries as $entry) {
            $byKey[$entry->getStorageKind()->value . ' ' . $entry->getPattern()] = $entry;
        }
        foreach ($required as $key) {
            self::assertArrayHasKey($key, $byKey);
            self::assertTrue($byKey[$key]->isRequired(), $key . ' is required.');
        }
        foreach ($kept as $key) {
            self::assertArrayHasKey($key, $byKey);
            self::assertFalse($byKey[$key]->isRequired(), $key . ' is not required.');
        }
    }

    public function testTheSessionCookieIsNotAnEntry(): void
    {
        foreach ($this->entries as $entry) {
            self::assertNotSame('PHPSESSID', $entry->getPattern());
        }
    }

    public function testEveryEntryIsExactAndNoneIsAPixelOrADatabase(): void
    {
        foreach ($this->entries as $entry) {
            self::assertStringNotContainsString('*', $entry->getPattern());
            self::assertContains(
                $entry->getStorageKind(),
                [StorageKind::Cookie, StorageKind::LocalStorage, StorageKind::SessionStorage],
                $entry->getPattern()
            );
        }
    }
}
