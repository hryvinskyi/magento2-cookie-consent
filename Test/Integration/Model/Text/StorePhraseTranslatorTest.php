<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Text;

use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;
use Hryvinskyi\CookieConsent\Model\Text\StorePhraseTranslator;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Magento\Framework\App\AreaList;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\TranslateInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\DesignLoader;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A store's wording is its storefront's whoever asks, and the request is left exactly as it was
 */
class StorePhraseTranslatorTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    protected function tearDown(): void
    {
        SecondStoreTranslation::cleanCache();
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testFromTheAdminAreaTheEnvironmentIsPutBackAfterEachStoreIsRead(): void
    {
        SecondStoreTranslation::write();
        $before = $this->environment();

        self::assertSame(
            ['Statistics' => 'Statistik'],
            $this->translator()->inStore(SecondStoreTranslation::storeId(), ['Statistics'])
        );
        self::assertSame($before, $this->environment());

        self::assertSame(
            ['Statistics' => 'Statistics'],
            $this->translator()->inStore($this->defaultStoreId(), ['Statistics'])
        );
        self::assertSame($before, $this->environment());
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAStoreThatDoesNotExistIsRefusedAndTheRequestIsLeftIntact(): void
    {
        SecondStoreTranslation::write();
        $before = $this->environment();

        try {
            $this->translator()->inStore(SecondStoreTranslation::storeId() + 1000, ['Statistics']);
            self::fail('A store that does not exist was read.');
        } catch (StoreEnvironmentException) {
            self::assertSame($before, $this->environment());
        }
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testWhileAnotherStoresEmulationRunsTheCallIsRefusedAndThatEmulationKeepsRunning(): void
    {
        SecondStoreTranslation::write();
        $before = $this->environment();
        $emulation = $this->emulation();
        $emulation->startEnvironmentEmulation($this->defaultStoreId(), 'frontend', true);

        try {
            $this->translator()->inStore(SecondStoreTranslation::storeId(), ['Statistics']);
            self::fail('The wording was read inside another store\'s emulation.');
        } catch (StoreEnvironmentException) {
            self::assertSame($this->defaultStoreId(), $this->currentStoreId(), 'The emulation was ended.');
            self::assertSame('frontend', $this->design()->getArea());
        } finally {
            $emulation->stopEnvironmentEmulation();
        }

        self::assertSame($before, $this->environment());
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testWhileTheSameStoresStorefrontIsEmulatedTheCallAnswersAndLeavesThatEmulationRunning(): void
    {
        SecondStoreTranslation::write();
        $before = $this->environment();
        $storeId = SecondStoreTranslation::storeId();
        $emulation = $this->emulation();
        $emulation->startEnvironmentEmulation($storeId, 'frontend', true);

        try {
            $emulated = $this->environment();
            self::assertSame(['Statistics' => 'Statistik'], $this->translator()->inStore($storeId, ['Statistics']));
            self::assertSame($storeId, $this->currentStoreId(), 'The emulation was ended.');
            self::assertSame($emulated, $this->environment(), 'The emulated environment was changed.');
        } finally {
            $emulation->stopEnvironmentEmulation();
        }

        self::assertSame($before, $this->environment());
    }

    #[AppArea('frontend')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testInTheStoresOwnStorefrontWithNothingLoadedTheWordingIsTheTranslatedOne(): void
    {
        SecondStoreTranslation::write();
        $storeId = SecondStoreTranslation::storeId();
        $initialStoreId = $this->currentStoreId();
        $locale = $this->localeResolver()->getLocale();
        $theme = $this->design()->getDesignTheme();

        // A request of the second store, answered from the page cache: its store and locale are resolved, but no
        // part of the storefront area has been loaded yet.
        $this->storeManager()->setCurrentStore($storeId);
        $this->localeResolver()->setLocale(SecondStoreTranslation::LOCALE);
        $this->translate()->setLocale(SecondStoreTranslation::LOCALE);
        $unloadedArea = $this->objectManager->create(AreaList::class);
        $translator = $this->objectManager->create(
            StorePhraseTranslator::class,
            ['designLoader' => $this->objectManager->create(DesignLoader::class, ['areaList' => $unloadedArea])]
        );
        self::assertInstanceOf(StorePhraseTranslator::class, $translator);

        try {
            self::assertSame('Statistics', (string) __('Statistics'), 'The store\'s translations were loaded already.');
            self::assertSame(['Statistics' => 'Statistik'], $translator->inStore($storeId, ['Statistics']));
            self::assertSame($storeId, $this->currentStoreId());
            self::assertSame(
                'Statistik',
                (string) __('Statistics'),
                'The request\'s own templates print what the call returned: the area\'s translations are loaded.'
            );
        } finally {
            $this->storeManager()->setCurrentStore($initialStoreId);
            $this->localeResolver()->setLocale($locale);
            $this->translate()->setLocale($locale)->loadData('frontend');
            $this->design()->setDesignTheme($theme, 'frontend');
        }
    }

    /**
     * What a request may not find changed after asking for a store's wording
     *
     * @return array{store: int, locale: string, area: string, theme: int, wording: string}
     */
    private function environment(): array
    {
        return [
            'store' => $this->currentStoreId(),
            'locale' => $this->localeResolver()->getLocale(),
            'area' => $this->design()->getArea(),
            'theme' => $this->design()->getDesignTheme()->getId(),
            'wording' => (string) __('Statistics'),
        ];
    }

    private function translator(): PhraseTranslatorInterface
    {
        $translator = $this->objectManager->get(PhraseTranslatorInterface::class);
        self::assertInstanceOf(PhraseTranslatorInterface::class, $translator);

        return $translator;
    }

    private function currentStoreId(): int
    {
        return (int) $this->storeManager()->getStore()->getId();
    }

    private function defaultStoreId(): int
    {
        return (int) $this->storeManager()->getDefaultStoreView()?->getId();
    }

    private function storeManager(): StoreManagerInterface
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return $storeManager;
    }

    private function emulation(): Emulation
    {
        $emulation = $this->objectManager->get(Emulation::class);
        self::assertInstanceOf(Emulation::class, $emulation);

        return $emulation;
    }

    private function design(): DesignInterface
    {
        $design = $this->objectManager->get(DesignInterface::class);
        self::assertInstanceOf(DesignInterface::class, $design);

        return $design;
    }

    private function localeResolver(): ResolverInterface
    {
        $resolver = $this->objectManager->get(ResolverInterface::class);
        self::assertInstanceOf(ResolverInterface::class, $resolver);

        return $resolver;
    }

    private function translate(): TranslateInterface
    {
        $translate = $this->objectManager->get(TranslateInterface::class);
        self::assertInstanceOf(TranslateInterface::class, $translate);

        return $translate;
    }
}
