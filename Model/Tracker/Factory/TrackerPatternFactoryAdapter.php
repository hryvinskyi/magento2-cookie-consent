<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Factory;

use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;

/**
 * Delegates to the generated factory of the tracker pattern contract
 */
class TrackerPatternFactoryAdapter implements TrackerPatternFactoryInterface
{
    /**
     * @param TrackerPatternInterfaceFactory $generated
     */
    public function __construct(private readonly TrackerPatternInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $value): TrackerPatternInterface
    {
        return $this->generated->create(['value' => $value]);
    }
}
