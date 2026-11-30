<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyReason;

/**
 * A category of a declaration whose code is in the grammar, with its trackers in the order given
 */
class DeclarationCategory implements DeclarationCategoryInterface
{
    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param string $code
     * @param bool $essential
     * @param string $name
     * @param string $description
     * @param list<DeclarationTrackerInterface> $trackers in display order
     * @throws InvalidPolicyException the code is outside the grammar
     */
    public function __construct(
        CategoryCodeGrammarInterface $grammar,
        private readonly string $code,
        private readonly bool $essential,
        private readonly string $name,
        private readonly string $description,
        private readonly array $trackers = []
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
    public function getTrackers(): array
    {
        return $this->trackers;
    }
}
