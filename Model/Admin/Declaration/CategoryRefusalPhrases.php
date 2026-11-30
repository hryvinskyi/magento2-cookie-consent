<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\Exception\CategoryOrderReason;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Magento\Framework\Phrase;

/**
 * The words for every reason a category write of the Declaration page can be refused for, by the reason's value
 *
 * One phrase per case of the category rules' reasons, the order's reasons and the revision's reasons, and one for a
 * category that is not stored: a reason the server can answer is never left without words. The island reads each as
 * `declaration.refused.<reason>`. The in-use refusal of a delete that trackers or rules hold up is worded by the page
 * with its counts; this phrase is for one that something else holds up.
 */
class CategoryRefusalPhrases
{
    /** The prefix of each refusal's phrase key in the page's wording */
    public const KEY_PREFIX = 'declaration.refused.';

    /**
     * The refusals' words, keyed by the reason's value
     *
     * @return array<string, Phrase>
     */
    public function phrases(): array
    {
        return $this->ruleReasons() + $this->orderReasons() + $this->revisionReasons() + [
            CategoryWrites::UNKNOWN_CATEGORY => __('The category no longer exists. Reload the page to see the list.'),
        ];
    }

    /**
     * The words of the category rules' reasons
     *
     * @return array<string, Phrase>
     */
    private function ruleReasons(): array
    {
        return [
            CategoryRuleReason::CodeInvalid->value => __(
                'The code made from this name cannot be used. Try another name.'
            ),
            CategoryRuleReason::EssentialNew->value => __('A new category cannot be the one that is always on.'),
            CategoryRuleReason::CodeTaken->value => __('Another category has the same code. Try another name.'),
            CategoryRuleReason::CodeChanged->value => __('The code of a category cannot change.'),
            CategoryRuleReason::EssentialChanged->value => __('Which category is always on cannot change.'),
            CategoryRuleReason::EssentialInactive->value => __('This category is always on, so it is always offered.'),
            CategoryRuleReason::TextStore->value => __('This store view no longer exists. Reload the page.'),
            CategoryRuleReason::NameInvalid->value => __(
                'Keep the name to 100 characters, without line breaks or control characters.'
            ),
            CategoryRuleReason::DescriptionInvalid->value => __(
                'Keep the description to 1000 characters, without control characters.'
            ),
            CategoryRuleReason::NameRequired->value => __('Enter a name. Visitors see it in the cookie settings.'),
            CategoryRuleReason::DescriptionRequired->value => __(
                'Enter a description. Visitors read it in the cookie settings.'
            ),
            CategoryRuleReason::SortOrder->value => __('The categories could not be put in this order.'),
            CategoryRuleReason::TooManyActive->value => __(
                'At most 32 categories can be offered. Stop offering another one first.'
            ),
            CategoryRuleReason::EssentialDeleted->value => __('The category that is always on cannot be deleted.'),
            CategoryRuleReason::InUse->value => __('Something still uses this category, so it cannot be deleted.'),
        ];
    }

    /**
     * The words of the order's reasons
     *
     * @return array<string, Phrase>
     */
    private function orderReasons(): array
    {
        return [
            CategoryOrderReason::Duplicate->value => __('The new order names a category twice. Reload the page.'),
            CategoryOrderReason::Unknown->value => __(
                'The new order names a category that no longer exists. Reload the page.'
            ),
            CategoryOrderReason::Missing->value => __(
                'The new order leaves out a category that was added meanwhile. Reload the page.'
            ),
            CategoryOrderReason::EssentialNotFirst->value => __('The category that is always on stays first.'),
        ];
    }

    /**
     * The words of the revision's reasons
     *
     * @return array<string, Phrase>
     */
    private function revisionReasons(): array
    {
        return [
            InvalidRevisionReason::Cause->value => __('Visitors could not be asked again.'),
            InvalidRevisionReason::Detail->value => __('Visitors could not be asked again.'),
            InvalidRevisionReason::Exhausted->value => __(
                'Visitors cannot be asked again: the revision has reached its highest number.'
            ),
            InvalidRevisionReason::UnknownRevision->value => __(
                'The revision changed meanwhile. Reload the page to see the current one.'
            ),
        ];
    }
}
