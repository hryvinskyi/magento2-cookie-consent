<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The stored blocking rules, kept in memory under three rules of the repository: a rule has an address and no empty
 * one, its category exists, and an address belongs to one rule of a target, compared without letter case
 */
class RuleStoreFake implements BlockingRuleRepositoryInterface, BlockingRuleFactoryInterface
{
    /**
     * @var array<int, BlockingRuleInterface>
     */
    private array $rules = [];

    /**
     * @var int
     */
    private int $nextId = 5;

    /**
     * @var int
     */
    public int $saves = 0;

    /**
     * @param list<string> $categories the codes of the categories that exist
     */
    public function __construct(private readonly array $categories)
    {
    }

    /**
     * Hold a stored rule
     */
    public function hold(BlockingRuleInterface $rule): BlockingRuleInterface
    {
        $id = $rule->getId() ?? throw new \LogicException('A held rule has an id.');
        $this->rules[$id] = $rule;
        ksort($this->rules);

        return $rule;
    }

    public function create(
        RuleTarget $target,
        string $pattern,
        string $categoryCode,
        string $label = '',
        bool $active = true,
        RuleOrigin $origin = RuleOrigin::Hand
    ): BlockingRuleInterface {
        return new BlockingRuleFake($target, $pattern, $categoryCode, $label, $active, null, $origin);
    }

    public function save(BlockingRuleInterface $rule): BlockingRuleInterface
    {
        $this->check($rule);
        ++$this->saves;
        $id = $rule->getId();
        if ($id !== null) {
            return $this->hold($rule);
        }

        $stored = (new BlockingRuleFake(
            $rule->getTarget(),
            $rule->getPattern(),
            $rule->getCategoryCode(),
            $rule->getLabel(),
            $rule->isActive(),
            $this->nextId++,
            $rule->getOrigin(),
            1794744000
        ))->withPatterns($rule->getPatterns());
        $stored->setPlaceholder($rule->hasPlaceholder())
            ->setPlaceholderTitle($rule->getPlaceholderTitle())
            ->setProvider($rule->getProvider());

        return $this->hold($stored);
    }

    public function getById(int $id): BlockingRuleInterface
    {
        if (!isset($this->rules[$id])) {
            throw new NoSuchEntityException(__('No rule %1.', $id));
        }

        return clone $this->rules[$id];
    }

    public function getList(): array
    {
        return array_values($this->rules);
    }

    public function deleteById(int $id): void
    {
        unset($this->rules[$id]);
    }

    /**
     * @throws BlockingRuleException
     */
    private function check(BlockingRuleInterface $rule): void
    {
        $patterns = $rule->getPatterns();
        if ($patterns === [] || in_array('', $patterns, true)) {
            throw new BlockingRuleException(BlockingRuleReason::PatternsEmpty);
        }
        if (!in_array($rule->getCategoryCode(), $this->categories, true)) {
            throw new BlockingRuleException(BlockingRuleReason::CategoryUnknown);
        }
        foreach ($this->rules as $id => $stored) {
            if ($id === $rule->getId() || $stored->getTarget() !== $rule->getTarget()) {
                continue;
            }
            $taken = array_map('mb_strtolower', $stored->getPatterns());
            foreach ($patterns as $pattern) {
                if (in_array(mb_strtolower($pattern), $taken, true)) {
                    throw new BlockingRuleException(BlockingRuleReason::PatternTaken);
                }
            }
        }
    }
}
