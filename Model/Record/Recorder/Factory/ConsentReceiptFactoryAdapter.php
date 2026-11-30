<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Recorder\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ConsentReceiptInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentReceiptInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ConsentReceiptFactoryInterface;

/**
 * Delegates to the generated factory of the receipt contract
 */
class ConsentReceiptFactoryAdapter implements ConsentReceiptFactoryInterface
{
    /**
     * @param ConsentReceiptInterfaceFactory $generated
     */
    public function __construct(private readonly ConsentReceiptInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $consentId, int $recordedAt): ConsentReceiptInterface
    {
        return $this->generated->create(['consentId' => $consentId, 'recordedAt' => $recordedAt]);
    }
}
