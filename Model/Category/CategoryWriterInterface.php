<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryBatchException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * The one way categories are written: in one transaction, with at most one raise of the policy revision inside it
 *
 * Whoever writes decides what to write and whether the write raises the revision; this stores it. A write and its
 * raise are stored together or not at all, and a write that fails is undone: the transaction is rolled back, and a
 * category that was new loses the id the rolled-back insert gave it, so saving it again inserts it again. One policy
 * change is announced for every store once the write is stored, whatever the number of categories.
 */
interface CategoryWriterInterface
{
    /**
     * Save the categories a plan names, in one transaction
     *
     * The plan runs inside the transaction before anything is written, so what it reads with a lock stays as it read
     * it until the transaction ends. It refuses by throwing, which rolls the transaction back.
     *
     * @param callable():array{categories:list<CategoryInterface>,cause:RevisionCause|null,detail:string} $plan
     *     the categories to save in order, and the raise they cause: none when the cause is null
     * @return void
     * @throws CategoryRuleException the plan refused a category
     * @throws CategoryBatchException the storage found a category's code taken
     * @throws InvalidRevisionException the raise is refused
     * @throws CouldNotSaveException a category was not created by the category factory, the plan could not be
     *     carried out, or the storage failed
     */
    public function save(callable $plan): void;

    /**
     * Delete a stored category, in one transaction with the raise it causes
     *
     * @param CategoryInterface $category the stored category
     * @param RevisionCause|null $cause the raise the delete causes, with the code as its detail; null for none
     * @return void
     * @throws InvalidRevisionException the raise is refused
     * @throws CouldNotDeleteException
     */
    public function delete(CategoryInterface $category, ?RevisionCause $cause): void;
}
