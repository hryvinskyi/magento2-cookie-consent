<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;

/**
 * The stored categories, read again with a row lock in the caller's transaction
 *
 * Until that transaction ends, no other write can change, add or remove a category, so a decision made on what was
 * read still holds when the transaction commits. Called outside a transaction, the lock ends with the read.
 */
interface CategoryLockInterface
{
    /**
     * Every stored category, without its texts, locked for the rest of the caller's transaction
     *
     * @return list<CategoryInterface>
     */
    public function lockStored(): array;
}
