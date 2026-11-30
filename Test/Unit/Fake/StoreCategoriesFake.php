<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Model\Category\StoreCategoriesInterface;

/**
 * Words every store's categories the same way, or fails as it was told to, and counts the reads
 */
class StoreCategoriesFake implements StoreCategoriesInterface
{
    /**
     * @var int
     */
    public int $reads = 0;

    /**
     * @param list<PolicyCategoryInterface> $categories
     * @param \Throwable|null $failure thrown on every read when set
     */
    public function __construct(public array $categories = [], public ?\Throwable $failure = null)
    {
    }

    public function forStore(int $storeId): array
    {
        ++$this->reads;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->categories;
    }
}
