<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationTableFake;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Stored blocking rules in memory: a save stores a copy with an id, as the repository reads a rule back
 *
 * A test can make every save refused with a reason, or fail with an error, and sees whether the observation table
 * had a transaction open at each save.
 */
class RuleStoreFake implements BlockingRuleRepositoryInterface
{
    /**
     * @var list<BlockingRuleInterface>
     */
    public array $rules = [];

    /**
     * @var list<BlockingRuleInterface>
     */
    public array $saved = [];

    /**
     * @var list<bool>
     */
    public array $savedInTransaction = [];

    /**
     * @var BlockingRuleReason|null
     */
    public ?BlockingRuleReason $refusal = null;

    /**
     * @var \Throwable|null
     */
    public ?\Throwable $failure = null;

    /**
     * @var int
     */
    public int $reads = 0;

    /**
     * @var int
     */
    private int $nextId = 500;

    public function __construct(private readonly ?ObservationTableFake $table = null)
    {
    }

    public function save(BlockingRuleInterface $rule): BlockingRuleInterface
    {
        $this->savedInTransaction[] = $this->table !== null && end($this->table->transactions) === 'open';
        if ($this->refusal !== null) {
            throw new BlockingRuleException($this->refusal);
        }
        if ($this->failure !== null) {
            throw $this->failure;
        }
        $stored = (new BlockingRuleFake(
            $rule->getTarget(),
            $rule->getPattern(),
            $rule->getCategoryCode(),
            $rule->getLabel(),
            $rule->isActive(),
            $this->nextId++,
            $rule->getOrigin()
        ))->withPatterns($rule->getPatterns());
        $stored->setProvider($rule->getProvider());
        $this->rules[] = $stored;
        $this->saved[] = $stored;

        return $stored;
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
        ++$this->reads;

        return $this->rules;
    }

    public function deleteById(int $id): void
    {
        $this->rules = array_values(array_filter(
            $this->rules,
            static fn (BlockingRuleInterface $rule): bool => $rule->getId() !== $id
        ));
    }
}
