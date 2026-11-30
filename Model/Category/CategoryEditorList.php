<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryEditorListInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCountsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerCountsInterface;
use Hryvinskyi\CookieConsent\Model\Text\OwnTextRule;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;
use Hryvinskyi\CookieConsent\Model\Text\StoreLanguagesInterface;

/**
 * Lists every category for the declaration editor in a fixed number of queries
 *
 * Two queries read the categories with their texts, one counts the trackers and one the blocking rules per category.
 * For a store view, every phrase of every category is translated in one pass in that store view's storefront: the
 * translation is what the store view falls back to where neither it nor the default texts type a field, and it
 * decides, with the store view's language, whether the store view shows the category in its own language. A field
 * read as the store view's text, else the default text, else the translated phrase.
 */
class CategoryEditorList implements CategoryEditorListInterface
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param CategoryRepositoryInterface $categoryRepository
     * @param TrackerCountsInterface $trackerCounts
     * @param RuleCountsInterface $ruleCounts
     * @param OwnTextRule $ownTextRule
     * @param StoreLanguagesInterface $languages
     * @param PhraseTranslatorInterface $translator
     * @param CategoryEditorRowFactoryInterface $rowFactory
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly TrackerCountsInterface $trackerCounts,
        private readonly RuleCountsInterface $ruleCounts,
        private readonly OwnTextRule $ownTextRule,
        private readonly StoreLanguagesInterface $languages,
        private readonly PhraseTranslatorInterface $translator,
        private readonly CategoryEditorRowFactoryInterface $rowFactory
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws StoreEnvironmentException the store view's storefront could not be entered to translate a phrase
     */
    public function forStore(int $storeId): array
    {
        $categories = $this->categoryRepository->getList();
        $trackers = $this->trackerCounts->countByCategory();
        $rules = $this->ruleCounts->countByCategory();
        $wording = $this->wording($storeId, $categories);
        $isDefault = $storeId === self::DEFAULT_STORE_ID;
        $speaksDefault = $isDefault || $this->languages->speaksDefaultLanguage($storeId);
        $speaksSource = !$isDefault && $this->languages->speaksSourceLanguage($storeId);

        $rows = [];
        foreach ($categories as $category) {
            $default = $category->getText(self::DEFAULT_STORE_ID);
            $store = $isDefault ? null : $category->getText($storeId);
            $name = [
                $store?->getName() ?? '',
                $default?->getName() ?? '',
                $category->getNamePhrase(),
            ];
            $description = [
                $store?->getDescription() ?? '',
                $default?->getDescription() ?? '',
                $category->getDescriptionPhrase(),
            ];
            $own = $isDefault
                ? $this->ownTextRule->isShown(...$name) && $this->ownTextRule->isShown(...$description)
                : $this->isOwn($name, $wording, $speaksDefault, $speaksSource)
                    && $this->isOwn($description, $wording, $speaksDefault, $speaksSource);

            $rows[] = $this->rowFactory->create(
                $category->getCode(),
                $category->isEssential(),
                $category->isActive(),
                $category->getSortOrder(),
                $category->getNamePhrase(),
                $category->getDescriptionPhrase(),
                $own,
                $this->fallback($isDefault, $name, $wording),
                $this->fallback($isDefault, $description, $wording),
                $trackers[$category->getCode()] ?? 0,
                $rules[$category->getCode()] ?? 0,
                $default,
                $store
            );
        }

        return $rows;
    }

    /**
     * Every phrase of the categories as the store view's storefront words it; nothing for the default texts
     *
     * @param int $storeId
     * @param list<CategoryInterface> $categories
     * @return array<string, string> keyed by phrase
     * @throws StoreEnvironmentException
     */
    private function wording(int $storeId, array $categories): array
    {
        if ($storeId === self::DEFAULT_STORE_ID) {
            return [];
        }
        $phrases = [];
        foreach ($categories as $category) {
            foreach ([$category->getNamePhrase(), $category->getDescriptionPhrase()] as $phrase) {
                if ($phrase !== '') {
                    $phrases[$phrase] = $phrase;
                }
            }
        }

        return $phrases === [] ? [] : $this->translator->inStore($storeId, array_values($phrases));
    }

    /**
     * Whether the store view shows one field in its own language
     *
     * @param array{0:string,1:string,2:string} $field the store view's text, the default text and the phrase
     * @param array<string,string> $wording
     * @param bool $speaksDefault
     * @param bool $speaksSource
     * @return bool
     */
    private function isOwn(array $field, array $wording, bool $speaksDefault, bool $speaksSource): bool
    {
        [$store, $default, $phrase] = $field;

        return $this->ownTextRule->isOwn(
            $store,
            $default,
            $phrase,
            $wording[$phrase] ?? $phrase,
            $speaksDefault,
            $speaksSource
        );
    }

    /**
     * What a field shows where the scope's own text leaves it empty
     *
     * @param bool $isDefault
     * @param array{0:string,1:string,2:string} $field the store view's text, the default text and the phrase
     * @param array<string,string> $wording
     * @return string
     */
    private function fallback(bool $isDefault, array $field, array $wording): string
    {
        [, $default, $phrase] = $field;
        if ($isDefault) {
            return $phrase;
        }
        if ($default !== '') {
            return $default;
        }

        return $phrase === '' ? '' : ($wording[$phrase] ?? $phrase);
    }
}
