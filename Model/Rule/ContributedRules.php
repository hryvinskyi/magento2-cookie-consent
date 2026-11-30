<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\ContributedRulesInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Psr\Log\LoggerInterface;

/**
 * Describes every contributed source of the rule source pool on every storefront store view and merges the rows
 * that are the same
 *
 * The sources are those the rule set counts: a source whose code cannot be read, is outside the category-code
 * grammar or is taken by an earlier source is left out and logged as critical, as the rule set leaves it out. The
 * merchant's stored rules are not contributed and are not described here. A source that fails on any store view is
 * left out as a whole and logged as critical with its code.
 */
class ContributedRules implements ContributedRulesInterface
{
    /**
     * @param RuleCollector $collector
     * @param StorefrontStoresInterface $stores
     * @param SourceDescriber $describer
     * @param ManagedRowsInterface $managedRows
     * @param ContributedRuleRowFactoryInterface $rows
     * @param CategoryCodeGrammarInterface $grammar
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly RuleCollector $collector,
        private readonly StorefrontStoresInterface $stores,
        private readonly SourceDescriber $describer,
        private readonly ManagedRowsInterface $managedRows,
        private readonly ContributedRuleRowFactoryInterface $rows,
        private readonly CategoryCodeGrammarInterface $grammar,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function describeAll(): array
    {
        $storeIds = $this->stores->ids();
        $rows = [];
        $codes = [];
        foreach ($this->collector->sources() as $name => $source) {
            $code = $this->contributedCode($name, $source, $codes);
            if ($code === null) {
                continue;
            }
            try {
                $groups = $this->grouped($source, $storeIds);
            } catch (\Throwable $e) {
                $this->skip($code, 'it failed to describe itself', $e);
                continue;
            }
            foreach ($groups as $group) {
                $rows[] = $this->rows->create(
                    $code,
                    $group['description'],
                    $group['stores'],
                    count($group['stores']) === count($storeIds),
                    $group['management']
                );
            }
        }

        return $rows;
    }

    /**
     * The code of a contributed source the rule set counts; null for the stored rules or an item left out
     *
     * @param string $name the item's name in the pool
     * @param BlockingRuleSourceInterface $source
     * @param array<string,true> $codes the codes met so far; this source's is added
     * @return string|null
     */
    private function contributedCode(string $name, BlockingRuleSourceInterface $source, array &$codes): ?string
    {
        try {
            $code = $source->getCode();
        } catch (\Throwable $e) {
            $this->skip($name, 'its code cannot be read', $e);

            return null;
        }
        if (!$this->grammar->isValid($code) || isset($codes[$code])) {
            $this->skip($code, 'its code is outside the grammar or already taken by another source');

            return null;
        }
        $codes[$code] = true;

        return $code === StoredRuleSource::CODE ? null : $code;
    }

    /**
     * The source's description on each store view, the same ones together, in the order of their first store view
     *
     * @param BlockingRuleSourceInterface $source
     * @param list<int> $storeIds
     * @return list<array{description: RuleSourceDescriptionInterface, management: TagManagementInterface|null,
     *     stores: list<int>}>
     * @throws \Throwable the source fails on a store view
     */
    private function grouped(BlockingRuleSourceInterface $source, array $storeIds): array
    {
        $groups = [];
        foreach ($storeIds as $storeId) {
            $description = $this->describer->describe($source, $storeId);
            $management = $this->managedRows->managementFor($description->getAddresses(), $storeId);
            $key = $this->key($description, $management);
            if (isset($groups[$key])) {
                $groups[$key]['stores'][] = $storeId;
                continue;
            }
            $groups[$key] = ['description' => $description, 'management' => $management, 'stores' => [$storeId]];
        }

        return array_values($groups);
    }

    /**
     * What makes two store views' rows the same
     *
     * Every text, the status, the category, the addresses and the managing module's label and note.
     *
     * @param RuleSourceDescriptionInterface $description
     * @param TagManagementInterface|null $management
     * @return string
     */
    private function key(RuleSourceDescriptionInterface $description, ?TagManagementInterface $management): string
    {
        return (string) json_encode(
            [
                $description->getLabel(),
                $description->getStatus()->value,
                $description->getCategoryCode(),
                $description->getReason(),
                $description->getAddresses(),
                $description->getHowItWorks(),
                $management?->getManagedBy() ?? '',
                $management?->getNote() ?? '',
            ],
            JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    /**
     * Log a source that is left out
     *
     * @param string $code
     * @param string $why
     * @param \Throwable|null $exception
     * @return void
     */
    private function skip(string $code, string $why, ?\Throwable $exception = null): void
    {
        $context = ['source' => $code];
        if ($exception !== null) {
            $context['exception'] = $exception;
        }
        $this->logger->critical(
            'A blocking rule source is left out of the contributed rules because ' . $why . ': ' . $code,
            $context
        );
    }
}
