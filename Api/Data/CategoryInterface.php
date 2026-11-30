<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A purpose a visitor can allow: the unit of consent
 *
 * The code, the essential flag and the two phrases are fixed when the category is created, so the contract has no
 * mutator for them. Everything outside this module refers to a category by its code, never by its id.
 *
 * The phrases are the module's untranslated source wording of a category it ships; a merchant's own category has
 * none and is worded by its default text.
 *
 * @api
 */
interface CategoryInterface
{
    /**
     * The row id, internal to this module; null until the category is saved
     *
     * @return int|null
     */
    public function getId(): ?int;

    /**
     * The stable code consent is keyed by
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Whether this is the one category that is always granted
     *
     * @return bool
     */
    public function isEssential(): bool;

    /**
     * Whether visitors are asked about the category
     *
     * @return bool
     */
    public function isActive(): bool;

    /**
     * Ask visitors about the category, or stop asking
     *
     * @param bool $active
     * @return CategoryInterface
     */
    public function setActive(bool $active): CategoryInterface;

    /**
     * The display position; ties are broken by code
     *
     * @return int
     */
    public function getSortOrder(): int;

    /**
     * Move the category in the display order
     *
     * @param int $sortOrder
     * @return CategoryInterface
     */
    public function setSortOrder(int $sortOrder): CategoryInterface;

    /**
     * The untranslated source phrase of the name; empty for a merchant's own category
     *
     * @return string
     */
    public function getNamePhrase(): string;

    /**
     * The untranslated source phrase of the description; empty for a merchant's own category
     *
     * @return string
     */
    public function getDescriptionPhrase(): string;

    /**
     * The texts a merchant typed, keyed and ordered by store id; 0 is the default text
     *
     * @return array<int, CategoryTextInterface>
     */
    public function getTexts(): array;

    /**
     * The text typed for one store view, or the default text for store 0
     *
     * @param int $storeId
     * @return CategoryTextInterface|null null when none is typed
     */
    public function getText(int $storeId): ?CategoryTextInterface;

    /**
     * Type the text for one store view, or the default text for store 0
     *
     * Both fields are trimmed. A text whose fields are both empty is not kept: setting one removes the store's
     * text. Nothing else is stripped or interpreted; the category rules refuse what is too long or holds a
     * control character when the category is saved.
     *
     * @param int $storeId
     * @param string $name
     * @param string $description
     * @return CategoryInterface
     */
    public function setText(int $storeId, string $name, string $description): CategoryInterface;

    /**
     * Remove the text of one store view, or the default text for store 0
     *
     * @param int $storeId
     * @return CategoryInterface
     */
    public function removeText(int $storeId): CategoryInterface;
}
