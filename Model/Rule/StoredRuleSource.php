<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Psr\Log\LoggerInterface;

/**
 * The rules a merchant stored: the active ones, in id order, the same for every store
 *
 * The module's own item of the source pool, first in it. A rule with several patterns is one entry per pattern, in
 * the rule's order, each carrying the rule's id, name, category, placeholder switch and title, and provider. A rule
 * that no longer makes entries — one changed in the table by hand, or one a stricter grammar would refuse today —
 * is left out as a whole and logged as critical with its id, so one bad row does not take the merchant's other
 * rules with it.
 */
class StoredRuleSource implements BlockingRuleSourceInterface
{
    public const CODE = 'stored';

    /**
     * @param BlockingRuleRepositoryInterface $repository
     * @param RulePatternFactoryInterface $patterns
     * @param RuleEntryFactoryInterface $entries
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly BlockingRuleRepositoryInterface $repository,
        private readonly RulePatternFactoryInterface $patterns,
        private readonly RuleEntryFactoryInterface $entries,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function rules(int $storeId): array
    {
        $rules = [];
        foreach ($this->repository->getList() as $stored) {
            if (!$stored->isActive()) {
                continue;
            }
            try {
                array_push($rules, ...$this->entriesOf($stored));
            } catch (\Exception $e) {
                $this->logger->critical(
                    'A stored blocking rule does not make a rule and is left out: ' . $stored->getId(),
                    ['exception' => $e, 'rule_id' => $stored->getId()]
                );
            }
        }

        return $rules;
    }

    /**
     * One entry per pattern of a stored rule
     *
     * @param BlockingRuleInterface $stored
     * @return list<BlockingRuleDataInterface>
     * @throws \Exception the rule makes no entry: no pattern, or a field its grammar refuses
     */
    private function entriesOf(BlockingRuleInterface $stored): array
    {
        $patterns = $stored->getPatterns();
        if ($patterns === []) {
            throw new \UnexpectedValueException('The blocking rule has no pattern.');
        }

        $entries = [];
        foreach ($patterns as $pattern) {
            $entries[] = $this->entries->create(
                $this->patterns->create($stored->getTarget(), $pattern),
                $stored->getCategoryCode(),
                $stored->getLabel(),
                $stored->getId(),
                $stored->hasPlaceholder(),
                $stored->getPlaceholderTitle(),
                $stored->getProvider()
            );
        }

        return $entries;
    }
}
