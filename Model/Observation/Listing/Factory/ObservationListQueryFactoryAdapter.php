<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Listing\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\ObservationListQueryFactoryInterface;

/**
 * Delegates to the generated factory of the inbox list query contract
 */
class ObservationListQueryFactoryAdapter implements ObservationListQueryFactoryInterface
{
    /**
     * @param ObservationListQueryInterfaceFactory $generated
     */
    public function __construct(private readonly ObservationListQueryInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        ObservationStatus $tab,
        string $search = '',
        int $offset = 0,
        int $limit = ObservationListQueryInterface::DEFAULT_LIMIT,
        bool $flaggedOnly = false
    ): ObservationListQueryInterface {
        return $this->generated->create([
            'tab' => $tab,
            'search' => $search,
            'offset' => $offset,
            'limit' => $limit,
            'flaggedOnly' => $flaggedOnly,
        ]);
    }
}
