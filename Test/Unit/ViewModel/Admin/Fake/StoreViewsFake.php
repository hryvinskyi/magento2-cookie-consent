<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake;

use Hryvinskyi\CookieConsent\Model\Admin\StoreViewsInterface;

/**
 * The store views and the storefront home it is given
 *
 * @phpstan-import-type StoreView from StoreViewsInterface
 */
class StoreViewsFake implements StoreViewsInterface
{
    /**
     * @param list<StoreView> $views
     * @param string $home
     */
    public function __construct(private readonly array $views = [], private readonly string $home = '')
    {
    }

    public function all(): array
    {
        return $this->views;
    }

    public function defaultHome(): string
    {
        return $this->home;
    }
}
