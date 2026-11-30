<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A save of several categories that the category rules refuse, naming the category refused
 *
 * One refused category refuses the whole save. It is a category-rule refusal like any other, so a caller that
 * catches those catches this one too; it adds the code of the category the reason is about. Carries no text meant
 * for a person: the delivery layer words it.
 *
 * @api
 */
class CategoryBatchException extends CategoryRuleException
{
    /**
     * @param string $categoryCode the code of the category refused, as the caller sent it
     * @param CategoryRuleReason $reason
     */
    public function __construct(private readonly string $categoryCode, CategoryRuleReason $reason)
    {
        parent::__construct($reason);
    }

    /**
     * The code of the category refused, as the caller sent it
     *
     * @return string
     */
    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }
}
