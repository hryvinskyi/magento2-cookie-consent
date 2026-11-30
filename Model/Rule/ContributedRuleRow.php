<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;

/**
 * A source's description on the store views it applies to, with the module that manages its tags, if one does
 *
 * The store views are kept in ascending order, each once.
 */
class ContributedRuleRow implements ContributedRuleRowInterface
{
    /**
     * @var list<int>
     */
    private readonly array $storeIds;

    /**
     * @param string $sourceCode
     * @param RuleSourceDescriptionInterface $description
     * @param list<int> $storeIds
     * @param bool $everyStoreView
     * @param TagManagementInterface|null $management
     */
    public function __construct(
        private readonly string $sourceCode,
        private readonly RuleSourceDescriptionInterface $description,
        array $storeIds,
        private readonly bool $everyStoreView,
        private readonly ?TagManagementInterface $management = null
    ) {
        $storeIds = array_values(array_unique($storeIds));
        sort($storeIds);
        $this->storeIds = $storeIds;
    }

    /**
     * @inheritDoc
     */
    public function getSourceCode(): string
    {
        return $this->sourceCode;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->description->getLabel();
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): RuleSourceStatus
    {
        return $this->description->getStatus();
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCode(): string
    {
        return $this->description->getCategoryCode();
    }

    /**
     * @inheritDoc
     */
    public function getReason(): string
    {
        return $this->description->getReason();
    }

    /**
     * @inheritDoc
     */
    public function getAddresses(): array
    {
        return $this->description->getAddresses();
    }

    /**
     * @inheritDoc
     */
    public function getHowItWorks(): string
    {
        return $this->description->getHowItWorks();
    }

    /**
     * @inheritDoc
     */
    public function getStoreIds(): array
    {
        return $this->storeIds;
    }

    /**
     * @inheritDoc
     */
    public function appliesToEveryStoreView(): bool
    {
        return $this->everyStoreView;
    }

    /**
     * @inheritDoc
     */
    public function getManagedBy(): string
    {
        return $this->management?->getManagedBy() ?? '';
    }

    /**
     * @inheritDoc
     */
    public function getManagedNote(): string
    {
        return $this->management?->getNote() ?? '';
    }
}
