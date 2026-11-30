<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Model\Locale\ScopeLocalesInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;
use Psr\Log\LoggerInterface;

/**
 * What visitors read for a category where no text is typed: its phrases as each scope's storefront translates them
 *
 * Every store view's wording is read in that store's storefront environment, one translator pass per store view for
 * every phrase at once. The default scope is worded in the default scope's locale: as the first store view (by id)
 * whose locale is that one translates it, or as the phrase is written when no store view reads that locale. A
 * merchant's own category has no phrases, so its wording is empty everywhere. A store whose environment cannot be
 * entered is logged and shows the phrases as they are written.
 */
class CategoryShownTexts
{
    public const DEFAULT_SCOPE = 'default';
    public const STORE_PREFIX = 'store:';

    /**
     * @param PhraseTranslatorInterface $phraseTranslator
     * @param StorefrontStoresInterface $storefrontStores
     * @param ScopeLocalesInterface $scopeLocales
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly PhraseTranslatorInterface $phraseTranslator,
        private readonly StorefrontStoresInterface $storefrontStores,
        private readonly ScopeLocalesInterface $scopeLocales,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Each category's wording at the default scope and at every store view
     *
     * @param list<CategoryInterface> $categories
     * @return array<string, array<string, array{name: string, description: string}>> keyed by category code, then by
     *     scope id (`default` first, then `store:<id>` by id)
     */
    public function forCategories(array $categories): array
    {
        $wordings = $this->wordings($this->phrases($categories));
        $shown = [];
        foreach ($categories as $category) {
            foreach ($wordings as $scopeId => $wording) {
                $shown[$category->getCode()][$scopeId] = [
                    'name' => $this->worded($category->getNamePhrase(), $wording),
                    'description' => $this->worded($category->getDescriptionPhrase(), $wording),
                ];
            }
        }

        return $shown;
    }

    /**
     * Every phrase the categories are worded by, once each
     *
     * @param list<CategoryInterface> $categories
     * @return list<string>
     */
    private function phrases(array $categories): array
    {
        $phrases = [];
        foreach ($categories as $category) {
            foreach ([$category->getNamePhrase(), $category->getDescriptionPhrase()] as $phrase) {
                if ($phrase !== '') {
                    $phrases[$phrase] = true;
                }
            }
        }

        return array_keys($phrases);
    }

    /**
     * The wording of every phrase at each scope
     *
     * @param list<string> $phrases
     * @return array<string, array<string, string>> keyed by scope id, then by phrase
     */
    private function wordings(array $phrases): array
    {
        $locales = $this->scopeLocales->locales();
        $defaultLocale = $locales[self::DEFAULT_SCOPE] ?? null;
        $stores = [];
        $default = null;
        foreach ($this->storefrontStores->ids() as $storeId) {
            $scopeId = self::STORE_PREFIX . $storeId;
            $stores[$scopeId] = $this->inStore($storeId, $phrases);
            if ($default === null && ($locales[$scopeId] ?? null) === $defaultLocale) {
                $default = $stores[$scopeId];
            }
        }

        return [self::DEFAULT_SCOPE => $default ?? array_combine($phrases, $phrases)] + $stores;
    }

    /**
     * The phrases as the store's storefront words them, or as written when that environment cannot be entered
     *
     * @param int $storeId
     * @param list<string> $phrases
     * @return array<string, string>
     */
    private function inStore(int $storeId, array $phrases): array
    {
        if ($phrases === []) {
            return [];
        }

        try {
            return $this->phraseTranslator->inStore($storeId, $phrases);
        } catch (StoreEnvironmentException $failure) {
            $this->logger->warning(
                'The category phrases are shown as written: the store\'s wording could not be read.',
                ['store' => $storeId, 'exception' => $failure]
            );

            return array_combine($phrases, $phrases);
        }
    }

    /**
     * A phrase's wording; empty for no phrase
     *
     * @param string $phrase
     * @param array<string,string> $wording
     * @return string
     */
    private function worded(string $phrase, array $wording): string
    {
        return $phrase === '' ? '' : ($wording[$phrase] ?? $phrase);
    }
}
