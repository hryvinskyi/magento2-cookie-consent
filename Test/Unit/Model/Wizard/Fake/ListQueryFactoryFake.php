<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\ObservationListQueryFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListQuery;

/**
 * Creates inbox list queries as the module's own class
 */
class ListQueryFactoryFake implements ObservationListQueryFactoryInterface
{
    public function create(
        ObservationStatus $tab,
        string $search = '',
        int $offset = 0,
        int $limit = ObservationListQueryInterface::DEFAULT_LIMIT,
        bool $flaggedOnly = false
    ): ObservationListQueryInterface {
        return new ObservationListQuery(
            tab: $tab,
            search: $search,
            offset: $offset,
            limit: $limit,
            flaggedOnly: $flaggedOnly
        );
    }
}
