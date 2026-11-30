<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Attention;

use Hryvinskyi\CookieConsent\Api\AttentionItemsInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\TextCoverageInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\LocaleWithoutWording;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The attention list through the real container answers the Declaration's two items: the trackers added after the
 * revision, and a store view of another language that shows the default language's texts, with the banner's texts
 * among what is counted
 *
 * The store view of another language has a locale no translation file speaks, so its banner shows the source phrases.
 *
 * The tracker is declared inside the test's isolating transaction, which takes it back.
 */
#[AppArea('adminhtml')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class TrackerAttentionItemsTest extends TestCase
{
    public function testATrackerAddedAfterTheRevisionIsAWarningThatLeadsToWhatChanged(): void
    {
        $factory = self::service(TrackerFactoryInterface::class);
        self::service(TrackerRepositoryInterface::class)->save(
            $factory->manual('_a2b_attention_probe', StorageKind::Cookie, 'statistics')
        );

        $item = $this->item('trackers_added', null);

        self::assertSame(AttentionSeverity::Warning, $item->getSeverity());
        self::assertStringContainsString('added after revision', $item->getTitle());
        self::assertSame('hryvinskyi_cookieconsent/declaration/index', $item->getActionRoute());
        self::assertSame(['filter' => 'changed'], $item->getActionParams());
    }

    public function testNoTrackerAddedNoItem(): void
    {
        $codes = array_map(
            static fn (AttentionItemInterface $item): string => $item->getCode(),
            self::service(AttentionItemsInterface::class)->forStore(null)
        );

        self::assertNotContains('trackers_added', $codes);
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', LocaleWithoutWording::LOCALE, ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAStoreViewOfAnUntranslatedLanguageIsAWarningNamingTheBannerAmongWhatIsMissing(): void
    {
        LocaleWithoutWording::assertNoWordingFor(array_values(StoreBannerTexts::PHRASES));
        $storeId = SecondStoreTranslation::storeId();

        $coverage = array_values(array_filter(
            self::service(TextCoverageInterface::class)->storesShowingOtherLanguage(),
            static fn ($candidate): bool => $candidate->getStoreId() === $storeId
        ));
        self::assertCount(1, $coverage);
        self::assertArrayHasKey('banner', $coverage[0]->getMissingByPart());

        $item = $this->item('store_texts_' . $storeId, $storeId);
        self::assertSame(AttentionSeverity::Warning, $item->getSeverity());
        self::assertStringContainsString('banner text', $item->getDetail());
        self::assertSame('hryvinskyi_setup_wizard/wizard/index', $item->getActionRoute());
    }

    /**
     * The item with the code the list holds for the store view asked about
     */
    private function item(string $code, ?int $storeId): AttentionItemInterface
    {
        foreach (self::service(AttentionItemsInterface::class)->forStore($storeId) as $item) {
            if ($item->getCode() === $code) {
                return $item;
            }
        }
        self::fail('The attention list holds no item "' . $code . '".');
    }

    /**
     * An object of the container, of the type asked for
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private static function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
