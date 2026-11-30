<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackersResult;

/**
 * Stands in for the generated factory of the result contract: keeps every array it was handed and returns an empty
 * result, which is all an adapter test needs
 *
 * Load it only after GeneratedCatalogFactoryStandIn::standIn() ran.
 */
class KnownTrackersResultInterfaceFactoryFake extends KnownTrackersResultInterfaceFactory
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $created = [];

    public function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data = []): KnownTrackersResultInterface
    {
        $this->created[] = $data;

        return new KnownTrackersResult();
    }
}
