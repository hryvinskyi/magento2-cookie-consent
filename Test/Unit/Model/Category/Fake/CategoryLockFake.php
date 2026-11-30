<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Model\Category\CategoryLockInterface;

/**
 * The stored categories the test gives, counting how often they were read under the lock
 */
class CategoryLockFake implements CategoryLockInterface
{
    /**
     * @var int
     */
    public int $locks = 0;

    /**
     * @param list<CategoryInterface> $stored
     */
    public function __construct(private readonly array $stored)
    {
    }

    public function lockStored(): array
    {
        ++$this->locks;

        return $this->stored;
    }
}
