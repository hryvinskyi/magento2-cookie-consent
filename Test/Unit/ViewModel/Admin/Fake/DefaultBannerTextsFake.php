<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake;

use Hryvinskyi\CookieConsent\Model\Banner\DefaultBannerTextsInterface;

/**
 * Answers the title's wording for the store view asked, and notes the store views
 */
class DefaultBannerTextsFake implements DefaultBannerTextsInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    public function forStore(int $storeId): array
    {
        $this->asked[] = $storeId;

        return ['textTitle' => 'Title of store ' . $storeId];
    }
}
