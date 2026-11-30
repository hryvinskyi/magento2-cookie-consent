<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackersResult;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackersResultFactoryInterface;

/**
 * Builds the real result, as the container's factory would
 */
class KnownTrackersResultFactoryFake implements KnownTrackersResultFactoryInterface
{
    public function create(array $declared, array $skipped): KnownTrackersResultInterface
    {
        return new KnownTrackersResult($declared, $skipped);
    }
}
