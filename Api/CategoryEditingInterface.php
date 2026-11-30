<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryInUseException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryOrderException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * What a person does to the categories one change at a time, in the declaration editor
 *
 * Each call is one write of the category repository (or one batch save), so it is checked by the category rules and
 * stored in one transaction, or not at all. A call that changes the set of offered categories — adding one, switching
 * one on or off, deleting an offered one — raises the policy revision in that transaction, as every category write
 * does, so every visitor is asked again. A text or a new order raises nothing.
 *
 * @api
 */
interface CategoryEditingInterface
{
    /**
     * Create a merchant's own category from its name and description: offered, placed last
     *
     * The code is derived from the name: lower-case ASCII with accents folded, anything else an underscore, cut to the
     * code grammar's length, and made unique with `_2`, `_3`… when taken. Once saved it never changes.
     *
     * @param string $name the default text's name
     * @param string $description the default text's description
     * @return CategoryInterface the category as stored
     * @throws CategoryRuleException the name is empty (`name_required`), or the category rules refuse it
     * @throws InvalidRevisionException the revision cannot go higher
     * @throws CouldNotSaveException
     */
    public function add(string $name, string $description): CategoryInterface;

    /**
     * Type the name and description of one scope
     *
     * Store 0 writes the default texts, whose name may not be empty; a field typed exactly as its source phrase is
     * left to the phrase, so the storefronts keep translating it. A store view whose name and description are both
     * empty loses its own text and shows the default one.
     *
     * @param string $code
     * @param int $storeId a store view, or 0 for the default texts
     * @param string $name
     * @param string $description
     * @return CategoryInterface the category as stored
     * @throws NoSuchEntityException
     * @throws CategoryRuleException the default name is empty (`name_required`), or the category rules refuse it
     * @throws CouldNotSaveException
     */
    public function setTexts(string $code, int $storeId, string $name, string $description): CategoryInterface;

    /**
     * Offer the category to visitors, or stop offering it
     *
     * Refused for the essential category, which is always offered. A call that changes nothing writes nothing.
     *
     * @param string $code
     * @param bool $offered
     * @return CategoryInterface the category as stored
     * @throws NoSuchEntityException
     * @throws CategoryRuleException the category is the essential one (`essential_inactive`), or the rules refuse it
     * @throws InvalidRevisionException the revision cannot go higher
     * @throws CouldNotSaveException
     */
    public function setOffered(string $code, bool $offered): CategoryInterface;

    /**
     * Put the categories in a new order, in one transaction
     *
     * @param list<string> $codes every stored category's code once, the essential one first
     * @return list<CategoryInterface> every category as stored, by its new order
     * @throws CategoryOrderException the codes are not every category once with the essential one first
     * @throws CategoryRuleException the category rules refuse the new order
     * @throws CouldNotSaveException
     */
    public function reorder(array $codes): array;

    /**
     * Delete a category other than the essential one
     *
     * Refused for the essential category, and while declared trackers or stored blocking rules name it — with how
     * many of each, so the person knows what to move first.
     *
     * @param string $code
     * @return void
     * @throws NoSuchEntityException
     * @throws CategoryInUseException trackers or rules still name the category
     * @throws CategoryRuleException the category is the essential one, or something else still uses it
     * @throws InvalidRevisionException the revision cannot go higher
     * @throws CouldNotDeleteException
     */
    public function delete(string $code): void;
}
