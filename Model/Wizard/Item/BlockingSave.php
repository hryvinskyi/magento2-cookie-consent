<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Saves the blocking item: changes the stored rules the body names by id and creates the new ones it names by key,
 * each through the blocking rule repository, and answers one outcome per rule with the item's new slice
 *
 * - A stored rule takes the body's name, addresses, category, switch and placeholder switch (and who serves it, when
 *   the body says); one that already holds them all is answered "already", one that no longer exists is refused as
 *   `unknown_rule`. Its kind never changes, whatever the body says.
 * - A new rule is recognised by its key — its kind and first address — among the stored rules' addresses of the same
 *   kind, compared without regard to letter case: a rule there already is answered "already" with its id, so a body
 *   sent again creates nothing twice. Otherwise it is created with origin `setup`.
 * - Every rule of a blocking rule — an empty address, an unknown category, a taken address — is the repository's,
 *   and a refusal carries its reason. The repository announces every save, which cleans the stores' cached rule sets.
 *
 * The answer is the slice with `outcomes`: `{"rules": [{"id", "key", "outcome", "reason"}]}`, in the order of the
 * body's rules; `id` is the rule's id when one is stored, `key` the body's key of a new rule.
 *
 * @phpstan-import-type RuleEdit from BlockingEdits
 * @phpstan-import-type OwnRule from BlockingSlice
 * @phpstan-import-type SuggestedRule from RuleSuggestions
 * @phpstan-type RuleOutcome array{id: int|null, key: string|null, outcome: string, reason: string|null}
 */
class BlockingSave
{
    /**
     * The reason of a row naming a stored rule that does not exist
     */
    public const REASON_UNKNOWN_RULE = 'unknown_rule';

    /**
     * @param BlockingEdits $edits
     * @param BlockingRuleRepositoryInterface $ruleRepository
     * @param BlockingRuleFactoryInterface $ruleFactory
     * @param BlockingSlice $slice
     */
    public function __construct(
        private readonly BlockingEdits $edits,
        private readonly BlockingRuleRepositoryInterface $ruleRepository,
        private readonly BlockingRuleFactoryInterface $ruleFactory,
        private readonly BlockingSlice $slice
    ) {
    }

    /**
     * Store the rules the body names and answer the new slice with an outcome per rule
     *
     * @param array<mixed> $body the decoded request body
     * @return array{own: list<OwnRule>, suggested: list<SuggestedRule>, outcomes: array{rules: list<RuleOutcome>}}
     * @throws InvalidWizardRequestException the body is not of the item's shape
     * @throws CouldNotSaveException a rule could not be stored; the request is safe to send again
     */
    public function save(array $body): array
    {
        $edits = $this->edits->rules($body);
        $byKey = $this->storedByKey();

        $outcomes = [];
        foreach ($edits as $edit) {
            $outcomes[] = $edit['id'] !== null
                ? $this->change($edit['id'], $edit)
                : $this->create($edit, $byKey);
        }

        return $this->slice->state() + ['outcomes' => ['rules' => $outcomes]];
    }

    /**
     * Change one stored rule
     *
     * @param int $id
     * @param RuleEdit $edit
     * @return RuleOutcome
     * @throws CouldNotSaveException
     */
    private function change(int $id, array $edit): array
    {
        try {
            $rule = $this->ruleRepository->getById($id);
        } catch (NoSuchEntityException) {
            return $this->outcome($id, null, RowOutcome::Refused, self::REASON_UNKNOWN_RULE);
        }
        if ($this->holds($rule, $edit)) {
            return $this->outcome($id, null, RowOutcome::Already);
        }

        try {
            $rule->setLabel($edit['title'])
                ->setPatterns($edit['addresses'])
                ->setCategoryCode($edit['category'])
                ->setActive($edit['active'])
                ->setPlaceholder($edit['placeholder']);
            if ($edit['provider'] !== null) {
                $rule->setProvider($edit['provider']);
            }
            $this->ruleRepository->save($rule);
        } catch (BlockingRuleException $refusal) {
            return $this->outcome($id, null, RowOutcome::Refused, $refusal->getReason()->value);
        }

        return $this->outcome($id, null, RowOutcome::Saved);
    }

    /**
     * Create one new rule, unless a stored one has its key already
     *
     * @param RuleEdit $edit
     * @param array<string,int> $byKey the stored rules' ids by the key of each address; a created rule is added
     * @return RuleOutcome
     * @throws CouldNotSaveException
     */
    private function create(array $edit, array &$byKey): array
    {
        $sentKey = $edit['key'];
        $key = $this->edits->keyFor($edit['target'], $edit['addresses']);
        if (isset($byKey[$key])) {
            return $this->outcome($byKey[$key], $sentKey, RowOutcome::Already);
        }

        $rule = $this->ruleFactory->create(
            $edit['target'],
            $edit['addresses'][0] ?? '',
            $edit['category'],
            $edit['title'],
            $edit['active'],
            RuleOrigin::Setup
        );
        try {
            if (count($edit['addresses']) > 1) {
                $rule->setPatterns($edit['addresses']);
            }
            $rule->setPlaceholder($edit['placeholder'])->setProvider($edit['provider'] ?? '');
            $stored = $this->ruleRepository->save($rule);
        } catch (BlockingRuleException $refusal) {
            return $this->outcome(null, $sentKey, RowOutcome::Refused, $refusal->getReason()->value);
        }

        $id = $stored->getId();
        if ($id !== null) {
            $byKey += $this->keysOf($stored, $id);
        }

        return $this->outcome($id, $sentKey, RowOutcome::Saved);
    }

    /**
     * Whether the stored rule holds every value the body sends for it
     *
     * @param BlockingRuleInterface $rule
     * @param RuleEdit $edit
     * @return bool
     */
    private function holds(BlockingRuleInterface $rule, array $edit): bool
    {
        return $rule->getLabel() === $edit['title']
            && $rule->getPatterns() === $edit['addresses']
            && $rule->getCategoryCode() === $edit['category']
            && $rule->isActive() === $edit['active']
            && $rule->hasPlaceholder() === $edit['placeholder']
            && ($edit['provider'] === null || $rule->getProvider() === $edit['provider']);
    }

    /**
     * The stored rules' ids by the key of each of their addresses
     *
     * @return array<string, int>
     */
    private function storedByKey(): array
    {
        $byKey = [];
        foreach ($this->ruleRepository->getList() as $rule) {
            $id = $rule->getId();
            if ($id !== null) {
                $byKey += $this->keysOf($rule, $id);
            }
        }

        return $byKey;
    }

    /**
     * The key of each address of a rule, to its id
     *
     * @param BlockingRuleInterface $rule
     * @param int $id
     * @return array<string, int>
     */
    private function keysOf(BlockingRuleInterface $rule, int $id): array
    {
        $keys = [];
        foreach ($rule->getPatterns() as $pattern) {
            $keys[$this->edits->keyFor($rule->getTarget(), [$pattern])] = $id;
        }

        return $keys;
    }

    /**
     * One rule's outcome
     *
     * @param int|null $id
     * @param string|null $key
     * @param RowOutcome $outcome
     * @param string|null $reason
     * @return RuleOutcome
     */
    private function outcome(?int $id, ?string $key, RowOutcome $outcome, ?string $reason = null): array
    {
        return ['id' => $id, 'key' => $key, 'outcome' => $outcome->value, 'reason' => $reason];
    }
}
