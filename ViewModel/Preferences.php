<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel;

use Hryvinskyi\CookieConsent\Api\BannerTextsInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface as BannerTextsData;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\DeclarationInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddressesInterface;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Hands the cookie settings template the current store's categories, how many trackers each declares, the banner's
 * wording for the two buttons it shares, and the address the dialog fetches the declaration from
 *
 * What it answers depends on the store alone, never on the visitor: the template it serves is printed into pages
 * the page cache shares. Every value it returns is plain text, escaped by the template for the context it prints it in.
 */
class Preferences implements ArgumentInterface
{
    /**
     * @param StorefrontPolicyInterface $policies
     * @param DeclarationInterface $declaration
     * @param BannerTextsInterface $bannerTexts
     * @param RuntimeAddressesInterface $addresses
     * @param CurrentStoreInterface $currentStore
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly StorefrontPolicyInterface $policies,
        private readonly DeclarationInterface $declaration,
        private readonly BannerTextsInterface $bannerTexts,
        private readonly RuntimeAddressesInterface $addresses,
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
     * The current store's active categories in display order
     *
     * @return list<PolicyCategoryInterface>
     * @throws PolicyUnavailableException
     */
    public function categories(): array
    {
        return $this->policies->forStore($this->currentStore->id())->getCategories();
    }

    /**
     * How many trackers the current store declares under each category, by category code
     *
     * A category the declaration does not list is not in the answer: it has none.
     *
     * @return array<string, int>
     * @throws PolicyUnavailableException
     */
    public function trackerCounts(): array
    {
        $counts = [];
        foreach ($this->declaration->forStore($this->currentStore->id())->getCategories() as $category) {
            $counts[$category->getCode()] = count($category->getTrackers());
        }

        return $counts;
    }

    /**
     * The label of a category's list: "1 cookie", or "N cookies" for any other number
     *
     * @param int $count
     * @return string
     */
    public function countLabel(int $count): string
    {
        return (string) ($count === 1 ? __('1 cookie') : __('%1 cookies', $count));
    }

    /**
     * The current store's banner wording, whose accept and refuse labels the dialog's buttons repeat
     *
     * @return BannerTextsData
     * @throws \RuntimeException the store view's language could not be entered for a built-in phrase
     */
    public function texts(): BannerTextsData
    {
        return $this->bannerTexts->forStore($this->currentStore->id());
    }

    /**
     * The absolute address of the current store's declaration fragment
     *
     * @return string
     * @throws \LogicException the store cannot be resolved
     */
    public function declarationAddress(): string
    {
        return $this->addresses->endpoints($this->currentStore->id())['declaration'];
    }
}
