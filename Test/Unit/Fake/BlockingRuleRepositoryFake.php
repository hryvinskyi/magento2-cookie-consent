<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Stored blocking rules in memory, listed in the order they were given; counts the list reads
 */
class BlockingRuleRepositoryFake implements BlockingRuleRepositoryInterface
{
    /**
     * @var int
     */
    public int $reads = 0;

    /**
     * @param list<BlockingRuleInterface> $rules
     */
    public function __construct(public array $rules = [])
    {
    }

    public function save(BlockingRuleInterface $rule): BlockingRuleInterface
    {
        $this->rules[] = $rule;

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
