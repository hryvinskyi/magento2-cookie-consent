<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Translate\ResourceInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\DesignLoader;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Renders phrases inside the storefront environment of a store: its locale, its theme, its translations
 *
 * The platform's environment emulation does the switching, and it has traps this class works around:
 * - it nests one level only: a start while an emulation runs is silently ignored, and a stop then ends the outer
 *   one; nor can it be asked whether one is running;
 * - it needs an area code, which a command line process may not have set;
 * - a storefront request that is answered from the page cache has loaded no design and no translations;
 * - in the admin area the platform reads the translations stored in the database for the admin store only, so an
 *   emulation started there leaves out the store's own stored translations.
 *
 * So, in this order:
 * 1. A storefront request of the store itself renders in place, after loading the area's design and translations
 *    (loading them again is a no-op once they are loaded).
 * 2. An environment that already is the store's storefront (an emulation someone else started) renders in place,
 *    starting and stopping nothing.
 * 3. Otherwise the store's storefront is emulated, forced, and the emulation is proven to be this call's own by
 *    the current store having become the store: a start the platform ignored leaves the current store as it was.
 *    When the current store already is the store, it is moved to the admin store first so the proof can be seen,
 *    and put back afterwards. A proven emulation is rendered in and stopped in a `finally`; an unproven one means
 *    another store's environment is emulated, and the call refuses rather than stop it or report its wording.
 * 4. A process without an area code runs step 3 inside an emulated storefront area code. Steps 1 and 2 are
 *    skipped whenever the area code is emulated: the design area then reads as the emulated code whatever is
 *    loaded.
 *
 * Each phrase is rendered to a string inside the environment, never returned as a lazy phrase. The store's own
 * stored translations of the store's locale are then applied over it, with the storefront's precedence (they come
 * last, and one that equals its phrase cancels any other translation), whichever area asked.
 */
class StorePhraseTranslator implements PhraseTranslatorInterface
{
    private const ADMIN_STORE_ID = 0;

    /**
     * @param State $appState
     * @param StoreManagerInterface $storeManager
     * @param Emulation $emulation
     * @param DesignInterface $design
     * @param DesignLoader $designLoader
     * @param ResourceInterface $storedTranslations
     * @param ResolverInterface $localeResolver
     */
    public function __construct(
        private readonly State $appState,
        private readonly StoreManagerInterface $storeManager,
        private readonly Emulation $emulation,
        private readonly DesignInterface $design,
        private readonly DesignLoader $designLoader,
        private readonly ResourceInterface $storedTranslations,
        private readonly ResolverInterface $localeResolver
    ) {
    }

    /**
     * @inheritDoc
     */
    public function inStore(int $storeId, array $phrases): array
    {
        if ($phrases === []) {
            return [];
        }
        $this->assertStorefront($storeId);

        $areaCode = $this->areaCode();
        if ($areaCode === null) {
            return $this->inEmulatedArea($storeId, $phrases);
        }

        $inPlace = !$this->appState->isAreaCodeEmulated()
            && $this->design->getArea() === Area::AREA_FRONTEND
            && $this->currentStoreId() === $storeId;
        if (!$inPlace) {
            return $this->inOwnEmulation($storeId, $phrases);
        }
        if ($areaCode === Area::AREA_FRONTEND) {
            $this->designLoader->load();
        }

        return $this->renderForStore($storeId, $phrases);
    }

    /**
     * @inheritDoc
     */
    public function inCurrentLocale(array $phrases): array
    {
        return $this->render($phrases);
    }

    /**
     * Refuse a store that does not exist, and the admin store, which has no storefront
     *
     * @param int $storeId
     * @return void
     * @throws StoreEnvironmentException
     */
    private function assertStorefront(int $storeId): void
    {
        if ($storeId === self::ADMIN_STORE_ID) {
            throw new StoreEnvironmentException('The admin store has no storefront to read wording from.');
        }

        try {
            $this->storeManager->getStore($storeId);
        } catch (NoSuchEntityException $e) {
            throw new StoreEnvironmentException('Store ' . $storeId . ' does not exist.', 0, $e);
        }
    }

    /**
     * Emulate the store's storefront inside an emulated storefront area code, for a process that set none
     *
     * @param int $storeId
     * @param list<string> $phrases
     * @return array<string, string>
     * @throws StoreEnvironmentException
     */
    private function inEmulatedArea(int $storeId, array $phrases): array
    {
        $wording = [];
        try {
            $this->appState->emulateAreaCode(
                Area::AREA_FRONTEND,
                function () use ($storeId, $phrases, &$wording): void {
                    $wording = $this->inOwnEmulation($storeId, $phrases);
                }
            );
        } catch (StoreEnvironmentException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new StoreEnvironmentException('The storefront area could not be emulated.', 0, $e);
        }

        return $wording;
    }

    /**
     * Start an emulation of the store's storefront, prove it is this call's own, render in it and stop it
     *
     * @param int $storeId
     * @param list<string> $phrases
     * @return array<string, string>
     * @throws StoreEnvironmentException
     */
    private function inOwnEmulation(int $storeId, array $phrases): array
    {
        $initialStoreId = $this->currentStoreId();
        $moved = $initialStoreId === $storeId;
        if ($moved) {
            $this->storeManager->setCurrentStore(self::ADMIN_STORE_ID);
        }

        try {
            $this->startEmulation($storeId);
            if ($this->currentStoreId() !== $storeId) {
                throw new StoreEnvironmentException(
                    'Another store\'s environment is emulated; store ' . $storeId . ' cannot be entered.'
                );
            }

            try {
                return $this->renderForStore($storeId, $phrases);
            } finally {
                $this->emulation->stopEnvironmentEmulation();
            }
        } finally {
            if ($moved) {
                $this->storeManager->setCurrentStore($initialStoreId);
            }
        }
    }

    /**
     * Start the emulation; a start that fails got past the platform's nesting guard, so what it began is stopped
     *
     * @param int $storeId
     * @return void
     * @throws StoreEnvironmentException
     */
    private function startEmulation(int $storeId): void
    {
        try {
            $this->emulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);
        } catch (\Exception $e) {
            $this->emulation->stopEnvironmentEmulation();
            throw new StoreEnvironmentException(
                'The storefront environment of store ' . $storeId . ' could not be entered.',
                0,
                $e
            );
        }
    }

    /**
     * Each phrase rendered in the store's environment, the store's own stored translations applied last
     *
     * @param int $storeId
     * @param list<string> $phrases
     * @return array<string, string>
     */
    private function renderForStore(int $storeId, array $phrases): array
    {
        $wording = $this->render($phrases);
        $stored = $this->storedTranslations->getTranslationArray($storeId, $this->localeResolver->getLocale());
        foreach ($phrases as $phrase) {
            $translation = $stored[$phrase] ?? null;
            if (!is_string($translation)) {
                continue;
            }
            $translation = htmlspecialchars_decode($translation);
            $wording[$phrase] = $translation === $phrase ? $phrase : str_replace('""', '"', $translation);
        }

        return $wording;
    }

    /**
     * Each phrase rendered to a string in the environment as it is now
     *
     * @param list<string> $phrases
     * @return array<string, string>
     */
    private function render(array $phrases): array
    {
        $wording = [];
        foreach ($phrases as $phrase) {
            $wording[$phrase] = (string) __($phrase);
        }

        return $wording;
    }

    /**
     * The application's area code, or null where none is set
     *
     * @return string|null
     */
    private function areaCode(): ?string
    {
        try {
            return $this->appState->getAreaCode();
        } catch (LocalizedException) {
            return null;
        }
    }

    /**
     * The id of the store the request currently runs in
     *
     * @return int
     */
    private function currentStoreId(): int
    {
        return (int) $this->storeManager->getStore()->getId();
    }
}
