<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Listing\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListPageFactoryInterface;

/**
 * Delegates to the generated factory of the inbox page contract
 */
class ObservationListPageFactoryAdapter implements ObservationListPageFactoryInterface
{
    /**
     * @param ObservationListPageInterfaceFactory $generated
     */
    public function __construct(private readonly ObservationListPageInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $rows, int $total, bool $more): ObservationListPageInterface
    {
        return $this->generated->create(['rows' => $rows, 'total' => $total, 'more' => $more]);
    }
}
