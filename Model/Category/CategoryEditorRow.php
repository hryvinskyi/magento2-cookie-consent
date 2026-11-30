<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;

/**
 * One category as the declaration editor lists it
 *
 * The counts are never negative.
 */
class CategoryEditorRow implements CategoryEditorRowInterface
{
    /**
     * @param string $code
     * @param bool $essential
     * @param bool $offered
     * @param int $sortOrder
     * @param string $namePhrase
     * @param string $descriptionPhrase
     * @param bool $ownText
     * @param string $fallbackName
     * @param string $fallbackDescription
     * @param int $trackerCount
     * @param int $ruleCount
     * @param CategoryTextInterface|null $defaultText
     * @param CategoryTextInterface|null $storeText
     * @throws \InvalidArgumentException a count below zero
     */
    public function __construct(
        private readonly string $code,
        private readonly bool $essential,
        private readonly bool $offered,
        private readonly int $sortOrder,
        private readonly string $namePhrase,
        private readonly string $descriptionPhrase,
        private readonly bool $ownText,
        private readonly string $fallbackName,
        private readonly string $fallbackDescription,
        private readonly int $trackerCount,
        private readonly int $ruleCount,
        private readonly ?CategoryTextInterface $defaultText = null,
        private readonly ?CategoryTextInterface $storeText = null
    ) {
        if ($trackerCount < 0 || $ruleCount < 0) {
            throw new \InvalidArgumentException('A category is named by no fewer than zero trackers or rules.');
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
    public function isOffered(): bool
    {
        return $this->offered;
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    /**
     * @inheritDoc
     */
    public function getNamePhrase(): string
    {
        return $this->namePhrase;
    }

    /**
     * @inheritDoc
     */
    public function getDescriptionPhrase(): string
    {
        return $this->descriptionPhrase;
    }

    /**
     * @inheritDoc
     */
    public function getDefaultText(): ?CategoryTextInterface
    {
        return $this->defaultText;
    }

    /**
     * @inheritDoc
     */
    public function getStoreText(): ?CategoryTextInterface
    {
        return $this->storeText;
    }

    /**
     * @inheritDoc
     */
    public function hasOwnText(): bool
    {
        return $this->ownText;
    }

    /**
     * @inheritDoc
     */
    public function getFallbackName(): string
    {
        return $this->fallbackName;
    }

    /**
     * @inheritDoc
     */
    public function getFallbackDescription(): string
    {
        return $this->fallbackDescription;
    }

    /**
     * @inheritDoc
     */
    public function getTrackerCount(): int
    {
        return $this->trackerCount;
    }

    /**
     * @inheritDoc
     */
    public function getRuleCount(): int
    {
        return $this->ruleCount;
    }
}
