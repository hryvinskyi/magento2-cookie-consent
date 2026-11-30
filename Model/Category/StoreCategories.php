<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;
use Hryvinskyi\CookieConsent\Api\PolicyCategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;

/**
 * Words the active categories for one store: store text, then default text, then the translated phrase
 *
 * The chain runs per field, so a store may type only a name and read the description from the default text. A
 * shop that types nothing reads the module's phrases in each store's own language. Only the phrases that a field
 * actually falls through to are translated, in one call per store; none, and the translator is not called.
 */
class StoreCategories implements StoreCategoriesInterface
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param CategoryRepositoryInterface $repository
     * @param PhraseTranslatorInterface $translator
     * @param PolicyCategoryFactoryInterface $policyCategoryFactory
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $repository,
        private readonly PhraseTranslatorInterface $translator,
        private readonly PolicyCategoryFactoryInterface $policyCategoryFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): array
    {
        $active = array_values(array_filter(
            $this->repository->getList(),
            static fn (CategoryInterface $category): bool => $category->isActive()
        ));
        usort(
            $active,
            static fn (CategoryInterface $a, CategoryInterface $b): int
                => [$a->getSortOrder(), $a->getCode()] <=> [$b->getSortOrder(), $b->getCode()]
        );

        $typed = [];
        $phrases = [];
        foreach ($active as $index => $category) {
            $name = $this->typed(
                $category,
                $storeId,
                static fn (CategoryTextInterface $text): string => $text->getName()
            );
            $description = $this->typed(
                $category,
                $storeId,
                static fn (CategoryTextInterface $text): string => $text->getDescription()
            );
            if ($name === '' && $category->getNamePhrase() !== '') {
                $phrases[] = $category->getNamePhrase();
            }
            if ($description === '' && $category->getDescriptionPhrase() !== '') {
                $phrases[] = $category->getDescriptionPhrase();
            }
            $typed[$index] = [$name, $description];
        }

        $wording = $phrases === []
            ? []
            : $this->translator->inStore($storeId, array_values(array_unique($phrases)));

        $categories = [];
        foreach ($active as $index => $category) {
            [$name, $description] = $typed[$index];
            $categories[] = $this->policyCategoryFactory->create(
                $category->getCode(),
                $category->isEssential(),
                $name !== '' ? $name : $this->worded($category->getNamePhrase(), $wording),
                $description !== '' ? $description : $this->worded($category->getDescriptionPhrase(), $wording)
            );
        }

        return $categories;
    }

    /**
     * A field of the store's text, else of the default text; empty when neither sets it
     *
     * @param CategoryInterface $category
     * @param int $storeId
     * @param callable(CategoryTextInterface):string $field
     * @return string
     */
    private function typed(CategoryInterface $category, int $storeId, callable $field): string
    {
        foreach ([$storeId, self::DEFAULT_STORE_ID] as $textStoreId) {
            $text = $category->getText($textStoreId);
            $value = $text === null ? '' : $field($text);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * The translated wording of a phrase; an empty phrase stays empty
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
