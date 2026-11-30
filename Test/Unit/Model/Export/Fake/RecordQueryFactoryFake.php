<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Api\RecordQueryFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordQuery;

/**
 * Builds the real record query, as the container's factory would
 */
class RecordQueryFactoryFake implements RecordQueryFactoryInterface
{
    public function create(
        int $limit,
        bool $includeTest = false,
        ?int $from = null,
        ?int $to = null,
        ?int $storeId = null,
        ?DecisionMethod $method = null,
        ?int $before = null
    ): RecordQueryInterface {
        return new RecordQuery($limit, $includeTest, $from, $to, $storeId, $before, $method);
    }
}
