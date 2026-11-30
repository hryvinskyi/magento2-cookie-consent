<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyReason;

/**
 * A declaration whose categories have distinct codes, in the order given
 */
class DeclarationData implements DeclarationDataInterface
{
    /**
     * @param list<DeclarationCategoryInterface> $categories in display order
     * @throws InvalidPolicyException two categories share a code
     */
    public function __construct(private readonly array $categories = [])
    {
        $codes = [];
        foreach ($categories as $category) {
            if (isset($codes[$category->getCode()])) {
                throw new InvalidPolicyException(InvalidPolicyReason::DuplicateCode);
            }
            $codes[$category->getCode()] = true;
        }
    }

    /**
     * @inheritDoc
     */
    public function getCategories(): array
    {
        return $this->categories;
    }
}
