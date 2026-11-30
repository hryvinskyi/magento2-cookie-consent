<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\DeclaredListInterface;

/**
 * A declared list as given, the same for every store; a failure given is thrown instead
 */
class DeclaredListFake implements DeclaredListInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    /**
     * @param list<array{string, string, string}> $entries
     * @param \Throwable|null $failure thrown instead of answering
     */
    public function __construct(private readonly array $entries = [], private readonly ?\Throwable $failure = null)
    {
    }

    public function forStore(int $storeId): array
    {
        $this->asked[] = $storeId;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->entries;
    }
}
