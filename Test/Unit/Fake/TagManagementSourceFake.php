<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Api\TagManagementSourceInterface;

/**
 * A module that loads tags on the store views it was given a management for, and on no other; throws what it was
 * given instead
 */
class TagManagementSourceFake implements TagManagementSourceInterface
{
    /**
     * @param array<int, TagManagementInterface> $managements store id to what the module loads there
     * @param \Throwable|null $failure thrown by forStore() instead of answering
     */
    public function __construct(private readonly array $managements = [], private readonly ?\Throwable $failure = null)
    {
    }

    public function forStore(int $storeId): ?TagManagementInterface
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->managements[$storeId] ?? null;
    }
}
