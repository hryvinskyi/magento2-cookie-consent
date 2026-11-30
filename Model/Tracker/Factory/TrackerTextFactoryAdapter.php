<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Factory;

use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerTextFactoryInterface;

/**
 * Delegates to the generated factory of the tracker text contract
 */
class TrackerTextFactoryAdapter implements TrackerTextFactoryInterface
{
    /**
     * @param TrackerTextInterfaceFactory $generated
     */
    public function __construct(private readonly TrackerTextInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(int $storeId, string $purpose, string $retention): TrackerTextInterface
    {
        return $this->generated->create([
            'storeId' => $storeId,
            'purpose' => $purpose,
            'retention' => $retention,
        ]);
    }
}
