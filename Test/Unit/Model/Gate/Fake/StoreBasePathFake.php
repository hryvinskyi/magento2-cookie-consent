<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake;

use Hryvinskyi\CookieConsent\Model\Gate\StoreBasePathInterface;

/**
 * The base path it was given, for every store, with the stores it was asked for; or a failure to resolve the store
 */
class StoreBasePathFake implements StoreBasePathInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    public function __construct(public string $path = '/', public bool $unresolvable = false)
    {
    }

    public function forStore(int $storeId): string
    {
        $this->asked[] = $storeId;
        if ($this->unresolvable) {
            throw new \LogicException('No store ' . $storeId . '.');
        }

        return $this->path;
    }
}
