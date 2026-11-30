<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\BannerTextsInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface as BannerTextsData;

/**
 * Answers the same wording for every store and records the stores asked about, or throws the failure it was given
 */
class BannerTextsFake implements BannerTextsInterface
{
    /**
     * @var list<int>
     */
    public array $stores = [];

    public function __construct(private readonly BannerTextsData $texts, private readonly ?\Throwable $failure = null)
    {
    }

    public function forStore(int $storeId): BannerTextsData
    {
        $this->stores[] = $storeId;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->texts;
    }
}
