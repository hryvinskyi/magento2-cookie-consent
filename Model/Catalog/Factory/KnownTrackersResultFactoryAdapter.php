<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog\Factory;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackersResultFactoryInterface;

/**
 * Delegates to the generated factory of the result contract
 */
class KnownTrackersResultFactoryAdapter implements KnownTrackersResultFactoryInterface
{
    /**
     * @param KnownTrackersResultInterfaceFactory $generated
     */
    public function __construct(private readonly KnownTrackersResultInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $declared, array $skipped): KnownTrackersResultInterface
    {
        return $this->generated->create([
            'declared' => $declared,
            'skipped' => $skipped,
        ]);
    }
}
