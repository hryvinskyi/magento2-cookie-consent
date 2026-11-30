<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Factory;

use Hryvinskyi\CookieConsent\Api\TrackerMatcherFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterfaceFactory;

/**
 * Delegates to the generated factory of the tracker matcher contract
 */
class TrackerMatcherFactoryAdapter implements TrackerMatcherFactoryInterface
{
    /**
     * @param TrackerMatcherInterfaceFactory $generated
     */
    public function __construct(private readonly TrackerMatcherInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $declared): TrackerMatcherInterface
    {
        return $this->generated->create(['declared' => $declared]);
    }
}
