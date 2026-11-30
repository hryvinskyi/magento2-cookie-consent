<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Attention\Provider;

use Hryvinskyi\AdminSetupWizard\Api\WizardUrlsInterface;
use Hryvinskyi\CookieConsent\Api\AttentionItemFactoryInterface;
use Hryvinskyi\CookieConsent\Api\AttentionItemProviderInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Api\Data\StoreCoverageInterface;
use Hryvinskyi\CookieConsent\Api\TextCoverageInterface;
use Hryvinskyi\CookieConsent\Model\Text\BannerCoverageSource;
use Hryvinskyi\CookieConsent\Model\Text\CategoryCoverageSource;
use Hryvinskyi\CookieConsent\Model\Text\LanguageNameInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreLanguagesInterface;
use Hryvinskyi\CookieConsent\Model\Text\TrackerCoverageSource;
use Magento\Store\Model\StoreManagerInterface;

/**
 * One warning per store view that speaks another language than the default texts and shows the default language's
 * text in places: the banner's, the categories' or the trackers'
 *
 * The detail names what is missing, part by part. A store view whose banner texts are missing is sent to the setup
 * wizard, where the banner's texts are written; one that misses only category or tracker texts is sent to the
 * Declaration page for that store view, filtered to what needs text.
 */
class StoreTextsItem implements AttentionItemProviderInterface
{
    public const CODE_PREFIX = 'store_texts_';
    public const DECLARATION_ROUTE = 'hryvinskyi_cookieconsent/declaration/index';
    public const WIZARD_ROUTE = WizardUrlsInterface::ROUTE . 'index';
    public const WIZARD_ID = 'cookie_consent';
    public const FILTER = 'text';

    private const SORT_ORDER = 30;
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param TextCoverageInterface $coverage
     * @param StoreManagerInterface $storeManager
     * @param StoreLanguagesInterface $languages
     * @param LanguageNameInterface $languageNames
     * @param AttentionItemFactoryInterface $items
     */
    public function __construct(
        private readonly TextCoverageInterface $coverage,
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreLanguagesInterface $languages,
        private readonly LanguageNameInterface $languageNames,
        private readonly AttentionItemFactoryInterface $items
    ) {
    }

    /**
     * @inheritDoc
     */
    public function items(?int $storeId): array
    {
        $items = [];
        foreach ($this->coverage->storesShowingOtherLanguage() as $coverage) {
            if ($storeId !== null && $coverage->getStoreId() !== $storeId) {
                continue;
            }
            $items[] = $this->item($coverage);
        }

        return $items;
    }

    /**
     * The warning for one store view
     *
     * @param StoreCoverageInterface $coverage
     * @return AttentionItemInterface
     */
    private function item(StoreCoverageInterface $coverage): AttentionItemInterface
    {
        $missing = $coverage->getMissingByPart();
        $banner = isset($missing[BannerCoverageSource::CODE]);
        $store = $this->storeManager->getStore($coverage->getStoreId());
        $language = $this->languageNames->of($this->languages->localeOf(self::DEFAULT_STORE_ID));

        return $this->items->create(
            self::CODE_PREFIX . $coverage->getStoreId(),
            AttentionSeverity::Warning,
            (string) __('%1 shows the %2 texts', $store->getName(), $language),
            $this->detail($missing, $this->languageNames->of($coverage->getLocale())),
            $banner ? (string) __('Open the setup') : (string) __('Write the missing texts'),
            $banner ? self::WIZARD_ROUTE : self::DECLARATION_ROUTE,
            $banner
                ? [WizardUrlsInterface::WIZARD_PARAM => self::WIZARD_ID]
                : ['store' => (string) $coverage->getStoreId(), 'filter' => self::FILTER],
            self::SORT_ORDER
        );
    }

    /**
     * What is missing, part by part, in the store view's own language
     *
     * @param array<string,int> $missing each part's code to how many of its texts fall back
     * @param string $language the store view's language
     * @return string
     */
    private function detail(array $missing, string $language): string
    {
        $parts = [];
        $count = $missing[BannerCoverageSource::CODE] ?? 0;
        if ($count > 0) {
            $parts[] = $count === 1 ? (string) __('1 banner text') : (string) __('%1 banner texts', $count);
        }
        $count = $missing[CategoryCoverageSource::CODE] ?? 0;
        if ($count > 0) {
            $parts[] = $count === 1 ? (string) __('1 category text') : (string) __('%1 category texts', $count);
        }
        $count = $missing[TrackerCoverageSource::CODE] ?? 0;
        if ($count > 0) {
            $parts[] = $count === 1 ? (string) __('1 tracker text') : (string) __('%1 tracker texts', $count);
        }

        return (string) __('Not in %1 yet: %2.', $language, implode((string) __(', '), $parts));
    }
}
