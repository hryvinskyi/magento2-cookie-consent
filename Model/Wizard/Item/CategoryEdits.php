<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\CategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;

/**
 * Turns the categories item's save body into the categories to store
 *
 * The body is `{"categories": [{"code", "active", "sortOrder", "new", "texts": [{"store", "name", "description"}]}]}`:
 * every category the person changed, whole, a new one marked `new` with the code it gets. `texts` lists only the store
 * views whose text changed (store 0 is the default text); a text whose name and description are both empty removes
 * that store's typed text. Category texts are kept per store view, so a text names a store id, never a website.
 *
 * An existing category is read from the repository and changed; a new one is created by the category factory with its
 * default text, unless the same body already created it (see isSentAgain()). Nothing is checked here that the
 * category rules check when the categories are saved: a code outside the grammar or already taken is refused by that
 * save.
 */
class CategoryEdits
{
    private const CATEGORIES = 'categories';
    private const CODE = 'code';
    private const ACTIVE = 'active';
    private const SORT_ORDER = 'sortOrder';
    private const NEW = 'new';
    private const TEXTS = 'texts';
    private const STORE = 'store';
    private const NAME = 'name';
    private const DESCRIPTION = 'description';
    private const DEFAULT_STORE_ID = 0;

    /**
     * Why a body with a text that names something other than a store view is refused
     */
    public const REASON_TEXT_SCOPE = 'text_scope';

    /**
     * @param CategoryRepositoryInterface $categoryRepository
     * @param CategoryFactoryInterface $categoryFactory
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly CategoryFactoryInterface $categoryFactory
    ) {
    }

    /**
     * The categories the body asks to store, in the order sent
     *
     * @param array<mixed> $body the decoded request body
     * @return list<CategoryInterface>
     * @throws InvalidWizardRequestException the body is not of this shape (`body`), or a text names no store view
     *     (`text_scope`)
     * @throws CategoryEditRefusedException a category not marked new is not stored
     */
    public function categories(array $body): array
    {
        $entries = $body[self::CATEGORIES] ?? null;
        if (!is_array($entries) || !array_is_list($entries)) {
            $this->refuseBody('needs "categories" as a list');
        }

        $stored = [];
        foreach ($this->categoryRepository->getList() as $category) {
            $stored[$category->getCode()] = $category;
        }

        $categories = [];
        foreach ($entries as $entry) {
            $categories[] = $this->category(is_array($entry) ? $entry : [], $stored);
        }

        return $categories;
    }

    /**
     * One category, created or changed as its entry says
     *
     * @param array<mixed> $entry
     * @param array<string,CategoryInterface> $stored the stored categories, keyed by code
     * @return CategoryInterface
     * @throws InvalidWizardRequestException
     * @throws CategoryEditRefusedException
     */
    private function category(array $entry, array $stored): CategoryInterface
    {
        $code = $entry[self::CODE] ?? null;
        $active = $entry[self::ACTIVE] ?? null;
        $sortOrder = $entry[self::SORT_ORDER] ?? null;
        $new = $entry[self::NEW] ?? false;
        if (!is_string($code) || !is_bool($active) || !is_int($sortOrder) || !is_bool($new)) {
            $this->refuseBody('needs each category as a code, "active", "sortOrder" and an optional "new"');
        }
        $texts = $this->texts($entry[self::TEXTS] ?? []);

        if ($new && !$this->isSentAgain($stored[$code] ?? null, $texts)) {
            $default = $texts[self::DEFAULT_STORE_ID] ?? ['name' => '', 'description' => ''];
            unset($texts[self::DEFAULT_STORE_ID]);
            $category = $this->categoryFactory->create(
                $code,
                $default['name'],
                $default['description'],
                $sortOrder,
                $active
            );
        } else {
            $category = $stored[$code] ?? throw new CategoryEditRefusedException(
                $code,
                CategoryEditRefusedException::REASON_UNKNOWN_CATEGORY
            );
            $category->setActive($active)->setSortOrder($sortOrder);
        }

        foreach ($texts as $storeId => $text) {
            if (trim($text['name']) === '' && trim($text['description']) === '') {
                $category->removeText($storeId);
                continue;
            }
            $category->setText($storeId, $text['name'], $text['description']);
        }

        return $category;
    }

    /**
     * Whether a category sent as new is the one an earlier request of the same body already created
     *
     * A save is sent again after a timeout. The new category it created is then stored under its code, as a
     * merchant's own category with the default text sent; that is the same request again, and it changes that
     * category rather than being refused as a code taken. A code taken by any other category is still created anew,
     * so the save refuses it.
     *
     * @param CategoryInterface|null $stored the stored category of the code
     * @param array<int,array{name:string,description:string}> $texts the texts sent, keyed by store id
     * @return bool
     */
    private function isSentAgain(?CategoryInterface $stored, array $texts): bool
    {
        if ($stored === null || $stored->getNamePhrase() !== '' || $stored->getDescriptionPhrase() !== '') {
            return false;
        }
        $sent = $texts[self::DEFAULT_STORE_ID] ?? ['name' => '', 'description' => ''];
        $default = $stored->getText(self::DEFAULT_STORE_ID);

        return $default !== null
            && $default->getName() === trim($sent['name'])
            && $default->getDescription() === trim($sent['description']);
    }

    /**
     * The changed texts of one category, keyed by store id
     *
     * @param mixed $texts
     * @return array<int, array{name: string, description: string}>
     * @throws InvalidWizardRequestException
     */
    private function texts(mixed $texts): array
    {
        if (!is_array($texts) || !array_is_list($texts)) {
            $this->refuseBody('needs "texts" as a list');
        }

        $byStore = [];
        foreach ($texts as $text) {
            $store = is_array($text) ? ($text[self::STORE] ?? null) : null;
            $name = is_array($text) ? ($text[self::NAME] ?? null) : null;
            $description = is_array($text) ? ($text[self::DESCRIPTION] ?? null) : null;
            if (!is_int($store) || $store < 0) {
                throw new InvalidWizardRequestException(
                    self::REASON_TEXT_SCOPE,
                    'A category text names something other than a store view: texts are kept per store view.'
                );
            }
            if (!is_string($name) || !is_string($description)) {
                $this->refuseBody('needs each text as a name and a description');
            }
            $byStore[$store] = ['name' => $name, 'description' => $description];
        }

        return $byStore;
    }

    /**
     * Refuse a body of the wrong shape
     *
     * @param string $problem
     * @return never
     * @throws InvalidWizardRequestException
     */
    private function refuseBody(string $problem): never
    {
        throw new InvalidWizardRequestException(
            InvalidWizardRequestException::REASON_BODY,
            'The categories save ' . $problem . '.'
        );
    }
}
