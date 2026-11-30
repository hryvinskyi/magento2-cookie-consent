<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel;

use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Hands the template of a held-back embed's placeholder the current store's categories, whose names its buttons and
 * sentences are worded with
 *
 * What it answers depends on the store alone, never on the visitor: the template it serves is printed into pages
 * the page cache shares. Every value it returns is plain text, escaped by the template for the context it prints it in.
 */
class EmbedPlaceholder implements ArgumentInterface
{
    /**
     * @param StorefrontPolicyInterface $policies
     * @param CurrentStoreInterface $currentStore
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly StorefrontPolicyInterface $policies,
        private readonly CurrentStoreInterface $currentStore,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * The escaper the template prints every value through
     *
     * @return Escaper
     */
    public function escaper(): Escaper
    {
        return $this->escaper;
    }

    /**
     * The current store's active categories in display order, named as the store names them
     *
     * @return list<PolicyCategoryInterface>
     * @throws PolicyUnavailableException
     */
    public function categories(): array
    {
        return $this->policies->forStore($this->currentStore->id())->getCategories();
    }
}
