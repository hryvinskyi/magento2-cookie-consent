<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Search\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordPage;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordPageFactoryInterface;

/**
 * Builds the real record page, as the container's factory would
 */
class RecordPageFactoryFake implements RecordPageFactoryInterface
{
    public function create(array $records, ?int $nextBefore, int $total, bool $totalCapped): RecordPageInterface
    {
        return new RecordPage($records, $total, $totalCapped, $nextBefore);
    }
}
