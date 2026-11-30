<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text;

use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;
use Hryvinskyi\CookieConsent\Model\Text\StorePhraseTranslator;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\Renderer\Placeholder;
use Magento\Framework\Translate\ResourceInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\DesignLoader;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A process that set no area code reads a store's wording inside an emulated storefront area code, through an
 * emulation it can prove is its own
 *
 * The integration framework always sets an area code, so this branch is driven with doubles of the framework's
 * services: the store manager keeps a current store id that the emulation double moves, as the platform's does.
 */
class StorePhraseTranslatorTest extends TestCase
{
    private const STORE = 2;

    /**
     * @var int
     */
    private int $currentStoreId = 1;

    /**
     * @var list<string>
     */
    private array $events = [];

    /**
     * @var bool
     */
    private bool $emulationIgnoresStart = false;

    /**
     * @var State
     */
    private State $appState;

    /**
     * @var Emulation
     */
    private Emulation $emulation;

    /**
     * @var DesignInterface
     */
    private DesignInterface $design;

    /**
     * @var DesignLoader
     */
    private DesignLoader $designLoader;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var array<string, string>
     */
    private array $storedTranslations = [];

    protected function setUp(): void
    {
        Phrase::setRenderer(new Placeholder());

        $appState = $this->createMock(State::class);
        $appState->method('getAreaCode')->willThrowException(
            new LocalizedException(new Phrase('Area code is not set'))
        );
        $appState->method('emulateAreaCode')->willReturnCallback(
            function (string $areaCode, callable $callback): mixed {
                $this->events[] = 'area:' . $areaCode;
                try {
                    return $callback();
                } finally {
                    $this->events[] = 'area:end';
                }
            }
        );

        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturnCallback(
            function (int|string|null $storeId = null): StoreInterface {
                $store = $this->createMock(StoreInterface::class);
                $store->method('getId')->willReturn($storeId === null ? $this->currentStoreId : (int) $storeId);

                return $store;
            }
        );
        $storeManager->method('setCurrentStore')->willReturnCallback(
            function (int|string $storeId): void {
                $this->events[] = 'store:' . $storeId;
                $this->currentStoreId = (int) $storeId;
            }
        );

        $emulation = $this->createMock(Emulation::class);
        $emulation->method('startEnvironmentEmulation')->willReturnCallback(
            function (int $storeId, string $area, bool $force): void {
                $this->events[] = 'start:' . $storeId . ':' . $area . ':' . ($force ? 'force' : 'lazy');
                if (!$this->emulationIgnoresStart) {
                    $this->currentStoreId = $storeId;
                }
            }
        );
        $emulation->method('stopEnvironmentEmulation')->willReturnCallback(
            function (): Emulation {
                $this->events[] = 'stop';

                return $this->emulation;
            }
        );

        $design = $this->createMock(DesignInterface::class);
        $design->method('getArea')->willReturn('frontend');
        $designLoader = $this->createMock(DesignLoader::class);
        $designLoader->expects(self::never())->method('load');

        $this->appState = $appState;
        $this->storeManager = $storeManager;
        $this->emulation = $emulation;
        $this->design = $design;
        $this->designLoader = $designLoader;
    }

    public function testItEmulatesTheStorefrontInsideAnEmulatedAreaCodeAndStopsWhatItStarted(): void
    {
        $wording = $this->translator()->inStore(self::STORE, ['Statistics']);

        self::assertSame(['Statistics' => 'Statistics'], $wording);
        self::assertSame(
            ['area:frontend', 'start:2:frontend:force', 'stored:2:de_DE', 'stop', 'area:end'],
            $this->events
        );
    }

    public function testItEmulatesEvenWhenTheCurrentStoreIsAlreadyTheStore(): void
    {
        $this->currentStoreId = self::STORE;

        $this->translator()->inStore(self::STORE, ['Statistics']);

        self::assertSame(
            ['area:frontend', 'store:0', 'start:2:frontend:force', 'stored:2:de_DE', 'stop', 'store:2', 'area:end'],
            $this->events,
            'The emulated area code makes the design area read as the storefront whatever is loaded, so the'
            . ' environment is never taken as entered already.'
        );
        self::assertSame(self::STORE, $this->currentStoreId);
    }

    public function testAnIgnoredStartIsRefusedAndNothingIsStopped(): void
    {
        $this->emulationIgnoresStart = true;

        try {
            $this->translator()->inStore(self::STORE, ['Statistics']);
            self::fail('The wording of another store\'s environment was returned.');
        } catch (StoreEnvironmentException) {
            self::assertSame(['area:frontend', 'start:2:frontend:force', 'area:end'], $this->events);
            self::assertSame(1, $this->currentStoreId);
        }
    }

    public function testAnIgnoredStartForTheCurrentStoreIsRefusedAndTheCurrentStoreIsPutBack(): void
    {
        $this->currentStoreId = self::STORE;
        $this->emulationIgnoresStart = true;

        try {
            $this->translator()->inStore(self::STORE, ['Statistics']);
            self::fail('The wording of another store\'s environment was returned.');
        } catch (StoreEnvironmentException) {
            self::assertSame(
                ['area:frontend', 'store:0', 'start:2:frontend:force', 'store:2', 'area:end'],
                $this->events
            );
            self::assertSame(self::STORE, $this->currentStoreId);
        }
    }

    public function testAnEmptyListTouchesNothing(): void
    {
        self::assertSame([], $this->translator()->inStore(self::STORE, []));
        self::assertSame([], $this->events);
    }

    public function testTheAdminStoreIsRefused(): void
    {
        $this->expectException(StoreEnvironmentException::class);

        $this->translator()->inStore(0, ['Statistics']);
    }

    public function testTheStoresOwnStoredTranslationsAreAppliedLast(): void
    {
        $this->storedTranslations = ['Statistics' => 'Statistik &amp; mehr', 'Marketing' => 'Marketing'];

        self::assertSame(
            ['Statistics' => 'Statistik & mehr', 'Marketing' => 'Marketing', 'Necessary' => 'Necessary'],
            $this->translator()->inStore(self::STORE, ['Statistics', 'Marketing', 'Necessary'])
        );
    }

    private function storedTranslations(): ResourceInterface
    {
        $resource = $this->createMock(ResourceInterface::class);
        $resource->method('getTranslationArray')->willReturnCallback(
            function (?int $storeId, ?string $locale): array {
                $this->events[] = 'stored:' . $storeId . ':' . $locale;

                return $this->storedTranslations;
            }
        );

        return $resource;
    }

    private function localeResolver(): ResolverInterface
    {
        $resolver = $this->createMock(ResolverInterface::class);
        $resolver->method('getLocale')->willReturnCallback(
            fn (): string => $this->currentStoreId === self::STORE ? 'de_DE' : 'en_US'
        );

        return $resolver;
    }

    private function translator(): StorePhraseTranslator
    {
        return new StorePhraseTranslator(
            $this->appState,
            $this->storeManager,
            $this->emulation,
            $this->design,
            $this->designLoader,
            $this->storedTranslations(),
            $this->localeResolver()
        );
    }
}
