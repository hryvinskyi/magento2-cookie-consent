<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyReason;

/**
 * A policy category whose code is in the grammar
 */
class PolicyCategory implements PolicyCategoryInterface
{
    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param string $code
     * @param bool $essential
     * @param string $name
     * @param string $description
     * @throws InvalidPolicyException
     */
    public function __construct(
        CategoryCodeGrammarInterface $grammar,
        private readonly string $code,
        private readonly bool $essential,
        private readonly string $name,
        private readonly string $description
    ) {
        if (!$grammar->isValid($code)) {
            throw new InvalidPolicyException(InvalidPolicyReason::InvalidCode);
        }
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function isEssential(): bool
    {
        return $this->essential;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return $this->description;
    }
}
