<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Api\RuleSourceDescriptionFactoryInterface;

/**
 * What a blocking rule source does on a store view: in its own words when it describes itself, otherwise from its
 * rules
 *
 * A source without a description is called by its code; it holds back, in its first rule's category, the addresses
 * of its rules while it has any, and is off while it has none, with no reason and no "How it works" sentence.
 */
class SourceDescriber
{
    /**
     * @param RuleSourceDescriptionFactoryInterface $descriptions
     */
    public function __construct(private readonly RuleSourceDescriptionFactoryInterface $descriptions)
    {
    }

    /**
     * The source on a storefront store view
     *
     * @param BlockingRuleSourceInterface $source
     * @param int $storeId
     * @return RuleSourceDescriptionInterface
     * @throws \Throwable the source fails, or returns something that is not a list of blocking rules
     */
    public function describe(BlockingRuleSourceInterface $source, int $storeId): RuleSourceDescriptionInterface
    {
        if ($source instanceof BlockingRuleSourceDescriptionInterface) {
            return $source->describe($storeId);
        }

        $rules = $this->rulesOnly($source->rules($storeId));
        $first = $rules[0] ?? null;
        if ($first === null) {
            return $this->descriptions->create($source->getCode(), RuleSourceStatus::Off, '', '', []);
        }

        return $this->descriptions->create(
            $source->getCode(),
            RuleSourceStatus::HeldBack,
            $first->getCategoryCode(),
            '',
            array_map(
                static fn (BlockingRuleDataInterface $rule): string => $rule->getPattern()->getValue(),
                $rules
            )
        );
    }

    /**
     * The value as a list of blocking rules
     *
     * @param mixed $rules what a source returned
     * @return list<BlockingRuleDataInterface>
     * @throws \UnexpectedValueException it is anything else, or holds anything else
     */
    private function rulesOnly(mixed $rules): array
    {
        if (!is_array($rules) || !array_is_list($rules)) {
            throw new \UnexpectedValueException('The blocking rule source returned something that is not a list.');
        }
        $checked = [];
        foreach ($rules as $rule) {
            if (!$rule instanceof BlockingRuleDataInterface) {
                throw new \UnexpectedValueException('The blocking rule source returned something that is no rule.');
            }
            $checked[] = $rule;
        }

        return $checked;
    }
}
