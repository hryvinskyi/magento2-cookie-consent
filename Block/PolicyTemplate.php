<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Block;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * A template block whose output depends on the store's consent policy or declaration
 *
 * Its identity is the store's policy tag, which the page cache stores the page by: the one clean that follows a
 * policy change then reaches every cached page that printed it. The page cache collects identities from blocks
 * only, which is why this is a block and the work is the view model's.
 */
class PolicyTemplate extends Template implements IdentityInterface
{
    /**
     * @param Context $context
     * @param PolicyCacheTagInterface $policyCacheTag
     * @param CurrentStoreInterface $currentStore
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly PolicyCacheTagInterface $policyCacheTag,
        private readonly CurrentStoreInterface $currentStore,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @inheritDoc
     *
     * @return list<string>
     */
    public function getIdentities(): array
    {
        return [$this->policyCacheTag->forStore($this->currentStore->id())];
    }
}
