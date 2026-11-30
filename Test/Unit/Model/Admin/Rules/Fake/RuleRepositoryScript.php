<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Stored blocking rules in memory that give a new rule the next id, and refuse a save the way a test scripts it
 */
class RuleRepositoryScript implements BlockingRuleRepositoryInterface
{
    /**
     * The exception the next save throws, once
     *
     * @var \Throwable|null
     */
    public ?\Throwable $refuseNext = null;

    /**
     * Every rule saved, in order
     *
     * @var list<BlockingRuleInterface>
     */
    public array $saved = [];

    /**
     * @param list<BlockingRuleFake> $rules
     */
    public function __construct(public array $rules = [])
    {
    }

    public function save(BlockingRuleInterface $rule): BlockingRuleInterface
    {
        if ($this->refuseNext !== null) {
            $refusal = $this->refuseNext;
            $this->refuseNext = null;

            throw $refusal;
        }
        $this->saved[] = $rule;
        if ($rule->getId() === null && $rule instanceof BlockingRuleFake) {
            $stored = new BlockingRuleFake(
                $rule->getTarget(),
                $rule->getPattern(),
                $rule->getCategoryCode(),
                $rule->getLabel(),
                $rule->isActive(),
                count($this->rules) + 100,
                $rule->getOrigin()
            );
            $stored->withPatterns($rule->getPatterns());
            $stored->setPlaceholder($rule->hasPlaceholder());
            $stored->setPlaceholderTitle($rule->getPlaceholderTitle());
            $this->rules[] = $stored;

            return $stored;
        }

        return $rule;
    }

    public function getById(int $id): BlockingRuleInterface
    {
        foreach ($this->rules as $rule) {
            if ($rule->getId() === $id) {
                return $rule;
            }
        }

        throw new NoSuchEntityException();
    }

    public function getList(): array
    {
        return $this->rules;
    }

    public function deleteById(int $id): void
    {
        $this->getById($id);
        $this->rules = array_values(array_filter(
            $this->rules,
            static fn (BlockingRuleFake $rule): bool => $rule->getId() !== $id
        ));
    }
}
