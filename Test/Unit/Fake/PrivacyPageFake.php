<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\Banner\PrivacyPageInterface;

/**
 * Answers a fixed address per store, empty for any other, and records the stores asked about
 */
class PrivacyPageFake implements PrivacyPageInterface
{
    /**
     * @var list<int>
     */
    public array $stores = [];

    /**
     * @param array<int, string> $urls
     */
    public function __construct(private readonly array $urls = [])
    {
    }

    public function url(int $storeId): string
    {
        $this->stores[] = $storeId;

        return $this->urls[$storeId] ?? '';
    }
}
