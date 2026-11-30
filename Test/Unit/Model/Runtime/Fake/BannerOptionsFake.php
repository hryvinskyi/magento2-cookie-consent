<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Model\Banner\BannerOptionsInterface;

/**
 * Answers the same options for every store
 */
class BannerOptionsFake implements BannerOptionsInterface
{
    /**
     * @param array<string, string|int|bool> $options
     */
    public function __construct(private readonly array $options = [])
    {
    }

    public function forStore(int $storeId): array
    {
        return $this->options;
    }
}
