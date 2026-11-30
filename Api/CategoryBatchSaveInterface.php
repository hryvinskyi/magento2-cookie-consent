<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryBatchException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * Saves several categories at once, for a caller that edits the whole list together
 *
 * The categories are stored in one transaction or not at all. The category rules judge every category against the
 * state the whole save leaves: the stored rows, read again under a row lock, with the categories of the save in
 * place of their stored rows. A reorder or a swap of the active categories that passes through a state the rules
 * would refuse is therefore not refused. A category the save does not name is left as it is: nothing is deleted.
 *
 * When the set of active category codes the save leaves differs from the set stored before it, the policy revision
 * is raised once, in the same transaction: with the category's own cause and its code when one code entered or
 * left the set, with the cause for several categories and the sorted codes otherwise. A save that leaves the set as
 * it was — a reorder, a text, or the same save sent again — raises nothing. One policy change is announced after the
 * save is stored.
 *
 * @api
 */
interface CategoryBatchSaveInterface
{
    /**
     * Store every category given, in one transaction
     *
     * @param list<CategoryInterface> $categories each created by the category factory or returned by the category
     *     repository; no code twice
     * @return list<CategoryInterface> every stored category, read again, by sort order then code, with their texts
     * @throws CategoryBatchException a category is refused, or a code is given twice; nothing is stored
     * @throws InvalidRevisionException the save would raise the revision, which cannot go higher; nothing is stored
     * @throws CouldNotSaveException a category was not created by the factory, no longer exists, or the storage
     *     failed; nothing is stored
     */
    public function saveAll(array $categories): array;
}
