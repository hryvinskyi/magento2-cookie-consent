<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Model\Banner\DefaultBannerTextsInterface;

/**
 * The empty texts' wording of each store view it is given, and the store views asked
 */
class StoreBannerTextsFake implements DefaultBannerTextsInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    /**
     * @param array<int, array<string, string>> $texts each store view's wording, by option key
     */
    public function __construct(private readonly array $texts)
    {
    }

    public function forStore(int $storeId): array
    {
        $this->asked[] = $storeId;

        return $this->texts[$storeId] ?? [];
    }
}
