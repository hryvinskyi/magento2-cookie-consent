<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\History\Factory;

use Hryvinskyi\CookieConsent\Model\Record\History\RecordChain;
use Hryvinskyi\CookieConsent\Model\Record\History\RecordChainFactory;
use Hryvinskyi\CookieConsent\Model\Record\History\RecordChainFactoryInterface;

/**
 * Delegates to the generated factory of the record chain
 */
class RecordChainFactoryAdapter implements RecordChainFactoryInterface
{
    /**
     * @param RecordChainFactory $generated
     */
    public function __construct(private readonly RecordChainFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $recordIds, bool $cut): RecordChain
    {
        return $this->generated->create(['recordIds' => $recordIds, 'cut' => $cut]);
    }
}
