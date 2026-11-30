<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule as RuleResource;
use Magento\Framework\Model\AbstractModel;

/**
 * A blocking rule as a row of the rule table, with its patterns, which are rows of the pattern table
 *
 * The target and the origin are stored as their values and the flags as 0 or 1. The patterns are kept under a key
 * that is no column of the rule table: the repository reads and writes them. Nothing is checked here: the blocking
 * rule rules check a rule when the repository saves it.
 */
class BlockingRule extends AbstractModel implements BlockingRuleInterface
{
    public const ID = 'rule_id';
    public const TARGET = 'target';
    public const PATTERNS = 'patterns';
    public const CATEGORY_CODE = 'category_code';
    public const LABEL = 'label';
    public const IS_ACTIVE = 'is_active';
    public const HAS_PLACEHOLDER = 'has_placeholder';
    public const PLACEHOLDER_TITLE = 'placeholder_title';
    public const PROVIDER = 'provider';
    public const ORIGIN = 'origin';
    public const CREATED_AT = 'created_at';

    /**
     * Bind the model to its resource
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(RuleResource::class);
    }

    /**
     * @inheritDoc
     */
    public function getId(): ?int
    {
        $id = $this->_getData(self::ID);

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * @inheritDoc
     *
     * @throws \UnexpectedValueException the row holds no rule target, which only a hand-edited table can cause
     */
    public function getTarget(): RuleTarget
    {
        return RuleTarget::tryFrom($this->stringField(self::TARGET))
            ?? throw new \UnexpectedValueException('The blocking rule holds no rule target.');
    }

    /**
     * @inheritDoc
     */
    public function getPattern(): string
    {
        return $this->getPatterns()[0] ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setPattern(string $pattern): BlockingRuleInterface
    {
        return $this->setPatterns([$pattern]);
    }

    /**
     * @inheritDoc
     */
    public function getPatterns(): array
    {
        $patterns = $this->_getData(self::PATTERNS);
        if (!is_array($patterns)) {
            return [];
        }

        return array_values(array_filter($patterns, 'is_string'));
    }

    /**
     * @inheritDoc
     */
    public function setPatterns(array $patterns): BlockingRuleInterface
    {
        return $this->setData(self::PATTERNS, $patterns);
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCode(): string
    {
        return $this->stringField(self::CATEGORY_CODE);
    }

    /**
     * @inheritDoc
     */
    public function setCategoryCode(string $categoryCode): BlockingRuleInterface
    {
        return $this->setData(self::CATEGORY_CODE, $categoryCode);
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->stringField(self::LABEL);
    }

    /**
     * @inheritDoc
     */
    public function setLabel(string $label): BlockingRuleInterface
    {
        return $this->setData(self::LABEL, $label);
    }

    /**
     * @inheritDoc
     */
    public function isActive(): bool
    {
        return (bool) $this->_getData(self::IS_ACTIVE);
    }

    /**
     * @inheritDoc
     */
    public function setActive(bool $active): BlockingRuleInterface
    {
        return $this->setData(self::IS_ACTIVE, (int) $active);
    }

    /**
     * @inheritDoc
     */
    public function hasPlaceholder(): bool
    {
        return (bool) ($this->_getData(self::HAS_PLACEHOLDER) ?? true);
    }

    /**
     * @inheritDoc
     */
    public function setPlaceholder(bool $placeholder): BlockingRuleInterface
    {
        return $this->setData(self::HAS_PLACEHOLDER, (int) $placeholder);
    }

    /**
     * @inheritDoc
     */
    public function getPlaceholderTitle(): string
    {
        return $this->stringField(self::PLACEHOLDER_TITLE);
    }

    /**
     * @inheritDoc
     */
    public function setPlaceholderTitle(string $title): BlockingRuleInterface
    {
        return $this->setData(self::PLACEHOLDER_TITLE, $title);
    }

    /**
     * @inheritDoc
     */
    public function getProvider(): string
    {
        return $this->stringField(self::PROVIDER);
    }

    /**
     * @inheritDoc
     */
    public function setProvider(string $provider): BlockingRuleInterface
    {
        return $this->setData(self::PROVIDER, $provider);
    }

    /**
     * @inheritDoc
     *
     * @throws \UnexpectedValueException the row holds no rule origin, which only a hand-edited table can cause
     */
    public function getOrigin(): RuleOrigin
    {
        return RuleOrigin::tryFrom($this->stringField(self::ORIGIN))
            ?? throw new \UnexpectedValueException('The blocking rule holds no rule origin.');
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): ?int
    {
        $createdAt = $this->stringField(self::CREATED_AT);
        if ($createdAt === '') {
            return null;
        }
        // The database connection runs in UTC, so a stored timestamp is a UTC time.
        $timestamp = strtotime($createdAt . ' UTC');

        return $timestamp === false ? null : $timestamp;
    }

    /**
     * A text column read as a string; a null column reads as empty
     *
     * @param string $field
     * @return string
     */
    private function stringField(string $field): string
    {
        $value = $this->_getData($field);

        return is_string($value) ? $value : '';
    }
}
