<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Runs the Blocking rules page's writes and answers each the same way
 *
 * The answer is the listing as it stands after the write (see RulesListing), the id of the rule written (null after a
 * refusal and for a delete), and the refusal, if any: `{"rules", "contributed", "uncovered", "categories",
 * "howItWorks", "days", "staleDays", "id", "refused"}`. A write the rules refuse is part of the answer, not a
 * failure: `refused` is `{"reason", "pattern", "patternReason", "holder"}`: the reason one of the blocking rule
 * rules' reasons or `unknown_rule`; the pattern the refusal is about as it was given, empty when it is about none;
 * the grammar's reason for a pattern refused as invalid, else null; and, for an address another rule has, that rule
 * as `{"id", "name"}`, else null. A body of the wrong shape is refused whole and answers 400.
 *
 * A save changes the name, the addresses, the category and, for an embed, the placeholder; the kind, the origin and
 * the provider of a stored rule are never changed, and a save that names another kind than the stored one is refused
 * as a target change.
 *
 * @phpstan-import-type Submission from RulesRequest
 * @phpstan-import-type RuleRow from RuleRowsPresenter
 * @phpstan-import-type ContributedRow from ContributedRowsPresenter
 * @phpstan-import-type UncoveredRow from UncoveredHostsPresenter
 * @phpstan-import-type CategoryOption from RuleCategories
 * @phpstan-type Refusal array{reason: string, pattern: string, patternReason: string|null,
 *     holder: array{id: int, name: string}|null}
 * @phpstan-type Answer array{rules: list<RuleRow>, contributed: list<ContributedRow>, uncovered: list<UncoveredRow>,
 *     categories: list<CategoryOption>, howItWorks: list<string>, days: int, staleDays: int, id: int|null,
 *     refused: Refusal|null}
 */
class RuleWrites
{
    /** The reason a write names a rule that is not stored */
    public const UNKNOWN_RULE = 'unknown_rule';

    /**
     * @param BlockingRuleRepositoryInterface $rules
     * @param BlockingRuleFactoryInterface $factory
     * @param RulesRequest $request
     * @param RulesListing $listing
     * @param RuleNaming $naming
     * @param RuleKinds $kinds
     */
    public function __construct(
        private readonly BlockingRuleRepositoryInterface $rules,
        private readonly BlockingRuleFactoryInterface $factory,
        private readonly RulesRequest $request,
        private readonly RulesListing $listing,
        private readonly RuleNaming $naming,
        private readonly RuleKinds $kinds
    ) {
    }

    /**
     * Add a rule, or change a stored one
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function save(array $body): array
    {
        $submission = $this->request->save($body);

        return $this->answer(fn (): ?int => $this->rules->save(
            $submission['id'] === null ? $this->created($submission) : $this->changed($submission, $submission['id'])
        )->getId());
    }

    /**
     * Switch a rule on or off
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function toggle(array $body): array
    {
        $toggle = $this->request->toggle($body);

        return $this->answer(fn (): ?int => $this->rules->save(
            $this->rules->getById($toggle['id'])->setActive($toggle['on'])
        )->getId());
    }

    /**
     * Hold back what a rule recognises behind another category
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function category(array $body): array
    {
        $change = $this->request->category($body);

        return $this->answer(fn (): ?int => $this->rules->save(
            $this->rules->getById($change['id'])->setCategoryCode($change['category'])
        )->getId());
    }

    /**
     * Delete a rule
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function delete(array $body): array
    {
        $id = $this->request->id($body);

        return $this->answer(function () use ($id): ?int {
            $this->rules->deleteById($id);

            return null;
        });
    }

    /**
     * The rule a save adds
     *
     * @param Submission $submission
     * @return BlockingRuleInterface
     */
    private function created(array $submission): BlockingRuleInterface
    {
        $rule = $this->factory->create(
            $submission['kind']->target(),
            $submission['patterns'][0] ?? '',
            $submission['category'],
            $submission['label'],
            true,
            $submission['origin']
        );

        return $this->edited($rule, $submission);
    }

    /**
     * The stored rule a save changes
     *
     * @param Submission $submission
     * @param int $id
     * @return BlockingRuleInterface
     * @throws NoSuchEntityException
     * @throws BlockingRuleException the submission names another kind than the stored rule has
     */
    private function changed(array $submission, int $id): BlockingRuleInterface
    {
        $rule = $this->rules->getById($id);
        if ($this->kinds->of($rule) !== $submission['kind']) {
            throw new BlockingRuleException(BlockingRuleReason::TargetChanged);
        }

        return $this->edited($rule->setLabel($submission['label']), $submission);
    }

    /**
     * The rule with the addresses, category and placeholder of the submission
     *
     * @param BlockingRuleInterface $rule
     * @param Submission $submission
     * @return BlockingRuleInterface
     */
    private function edited(BlockingRuleInterface $rule, array $submission): BlockingRuleInterface
    {
        $rule->setPatterns($submission['patterns'])->setCategoryCode($submission['category']);
        if ($submission['kind'] === RuleKind::Embed) {
            $rule->setPlaceholder($submission['placeholder'])->setPlaceholderTitle($submission['title']);
        }

        return $rule;
    }

    /**
     * Run a write and answer the listing after it, with its refusal if it was refused
     *
     * @param callable():(int|null) $write returns the id of the rule written
     * @return Answer
     */
    private function answer(callable $write): array
    {
        $id = null;
        $refused = null;
        try {
            $id = $write();
        } catch (BlockingRuleException $refusal) {
            $refused = $this->refusal($refusal);
        } catch (NoSuchEntityException) {
            $refused = ['reason' => self::UNKNOWN_RULE, 'pattern' => '', 'patternReason' => null, 'holder' => null];
        }

        return $this->listing->of() + ['id' => $id, 'refused' => $refused];
    }

    /**
     * A refusal as the answer names it
     *
     * @param BlockingRuleException $refusal
     * @return Refusal
     */
    private function refusal(BlockingRuleException $refusal): array
    {
        return [
            'reason' => $refusal->getReason()->value,
            'pattern' => $refusal->getPattern(),
            'patternReason' => $refusal->getPatternReason()?->value,
            'holder' => $this->holder($refusal->getHolderRuleId()),
        ];
    }

    /**
     * The rule that already has an address
     *
     * @param int|null $id
     * @return array{id: int, name: string}|null null when it is not known, or the rule is gone
     */
    private function holder(?int $id): ?array
    {
        if ($id === null) {
            return null;
        }
        try {
            return ['id' => $id, 'name' => $this->naming->nameOf($this->rules->getById($id))];
        } catch (NoSuchEntityException) {
            return null;
        }
    }
}
