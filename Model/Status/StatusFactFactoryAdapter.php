<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;
use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\StatusFactFactoryInterface;

/**
 * Delegates to the generated factory of the fact's contract
 */
class StatusFactFactoryAdapter implements StatusFactFactoryInterface
{
    /**
     * @param StatusFactInterfaceFactory $generated
     */
    public function __construct(private readonly StatusFactInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $code, string $label, string $value): StatusFactInterface
    {
        return $this->generated->create(['code' => $code, 'label' => $label, 'value' => $value]);
    }
}
