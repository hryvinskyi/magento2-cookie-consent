<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\Optional\LibrarySliceInterface;

/**
 * A library's slice as given, counting how often it is built; a failure given is thrown instead
 */
class LibrarySliceFake implements LibrarySliceInterface
{
    /**
     * @var int
     */
    public int $builds = 0;

    /**
     * @param array<array-key, mixed> $slice
     * @param \Throwable|null $failure thrown instead of answering
     */
    public function __construct(private readonly array $slice = [], private readonly ?\Throwable $failure = null)
    {
    }

    public function forStore(int $storeId): array
    {
        ++$this->builds;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->slice;
    }
}
