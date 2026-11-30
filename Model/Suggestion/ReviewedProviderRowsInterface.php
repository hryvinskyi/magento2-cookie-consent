<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * The provider names the reviewed trackers carry, read from the tracker table
 */
interface ReviewedProviderRowsInterface
{
    /**
     * Each distinct, non-empty provider name of a tracker a person has reviewed; one query
     *
     * @return list<string>
     */
    public function reviewedProviders(): array;
}
