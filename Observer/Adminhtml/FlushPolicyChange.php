<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Observer\Adminhtml;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Acts on the policy changes an admin request announced, once, when its response is about to be sent
 *
 * By then every transaction of the request has committed, so the caches are rebuilt from what was saved.
 */
class FlushPolicyChange implements ObserverInterface
{
    /**
     * @param PolicyChangeInterface $policyChange
     */
    public function __construct(private readonly PolicyChangeInterface $policyChange)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $this->policyChange->flush();
    }
}
