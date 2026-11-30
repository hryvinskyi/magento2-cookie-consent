<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The stored categories with their texts
 *
 * The categories are a handful of rows, so the list is always whole. Every write is checked by the category rules
 * first. A write that changes the set of active category codes — an active category added or deleted, a category
 * activated or deactivated — raises the policy revision in the same transaction, so every visitor is asked again;
 * when the revision cannot be raised, the write is undone.
 *
 * @api
 */
interface CategoryRepositoryInterface
{
    /**
     * Store the category and its texts in one transaction
     *
     * @param CategoryInterface $category one the category factory created or this repository returned
     * @return CategoryInterface the category as stored, read again
     * @throws CategoryRuleException
     * @throws InvalidRevisionException the save would raise the revision, which cannot go higher
     * @throws CouldNotSaveException
     */
    public function save(CategoryInterface $category): CategoryInterface;

    /**
     * The category with this code, with its texts
     *
     * @param string $code
     * @return CategoryInterface
     * @throws NoSuchEntityException
     */
    public function getByCode(string $code): CategoryInterface;

    /**
     * Every category, active or not, by sort order then code, with their texts
     *
     * @return list<CategoryInterface>
     */
    public function getList(): array;

    /**
     * Delete the category with this code, and its texts
     *
     * @param string $code
     * @return void
     * @throws CategoryRuleException
     * @throws NoSuchEntityException
     * @throws InvalidRevisionException the delete would raise the revision, which cannot go higher
     * @throws CouldNotDeleteException
     */
    public function deleteByCode(string $code): void;
}
