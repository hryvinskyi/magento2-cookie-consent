<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Magento\Framework\Exception\AlreadyExistsException;

/**
 * The stored patterns of the blocking rules, one row each
 *
 * A pattern belongs to one rule of its target, compared as the table's collation compares text: without regard to
 * letter case. A row carries its rule's target, which the repository keeps equal to the rule's.
 */
interface RulePatternRowsInterface
{
    /**
     * The patterns of these rules, each rule's in the order they were stored, in one read
     *
     * @param list<int> $ruleIds
     * @return array<int, list<string>> rule id to its patterns; a rule without a stored pattern is left out
     */
    public function forRules(array $ruleIds): array;

    /**
     * Which of these patterns another rule of the target has, and which rule
     *
     * @param RuleTarget $target
     * @param list<string> $patterns
     * @param int|null $exceptRuleId the rule being saved, whose own patterns do not count; null for a new rule
     * @return array<string, int> each given pattern another rule has, as given, to that rule's id
     */
    public function takenBy(RuleTarget $target, array $patterns, ?int $exceptRuleId): array;

    /**
     * Make these the rule's patterns, in this order, in place of the ones it had
     *
     * @param int $ruleId
     * @param RuleTarget $target the rule's target
     * @param list<string> $patterns
     * @return void
     * @throws AlreadyExistsException another rule of the target has one of the patterns
     */
    public function replace(int $ruleId, RuleTarget $target, array $patterns): void;
}
