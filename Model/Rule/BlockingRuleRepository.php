<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule as RuleResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule\CollectionFactory;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\AbstractModel;

/**
 * The blocking rules in the rule table, each with its patterns in the pattern table
 *
 * Nothing is kept in memory: every read goes to the tables, one query for the rules and one for their patterns,
 * for any number of rules.
 *
 * Before a save the rules are asked, with the stored row read again, which other rules of the target have one of
 * the normalised patterns and whether the category exists. The rule and its patterns are written in one
 * transaction: a pattern that cannot be stored leaves the rule as it was. Two saves of one pattern can pass the
 * check together; the unique key then refuses the second, which is reported as the pattern being taken, not as a
 * storage failure.
 *
 * Every committed save or delete announces a policy change for every store: what a store holds back is part of
 * what its cached pages and its cached rule set say. The announcement only records; the caches are cleaned once,
 * when the change is flushed.
 */
class BlockingRuleRepository implements BlockingRuleRepositoryInterface
{
    /**
     * @param RuleResource $resource
     * @param CollectionFactory $collectionFactory
     * @param RulePatternRowsInterface $patternRows
     * @param BlockingRuleRules $rules
     * @param CategoryRepositoryInterface $categories
     * @param PolicyChangeInterface $policyChange
     */
    public function __construct(
        private readonly RuleResource $resource,
        private readonly CollectionFactory $collectionFactory,
        private readonly RulePatternRowsInterface $patternRows,
        private readonly BlockingRuleRules $rules,
        private readonly CategoryRepositoryInterface $categories,
        private readonly PolicyChangeInterface $policyChange
    ) {
    }

    /**
     * @inheritDoc
     */
    public function save(BlockingRuleInterface $rule): BlockingRuleInterface
    {
        if (!$rule instanceof AbstractModel) {
            throw new CouldNotSaveException(
                __('The blocking rule could not be saved: it was not created by the blocking rule factory.')
            );
        }

        $id = $rule->getId();
        $stored = $id === null ? null : $this->findOne($id);
        if ($id !== null && $stored === null) {
            throw new CouldNotSaveException(__('The blocking rule %1 could not be saved: it no longer exists.', $id));
        }

        $patterns = $this->rules->normalisedPatterns($rule);
        $this->rules->assertSavable(
            $rule,
            $stored,
            $this->patternRows->takenBy($rule->getTarget(), $patterns, $id),
            $this->categoryExists($rule->getCategoryCode())
        );

        $rule->setPatterns($patterns);
        if ($id === null) {
            // A rule the factory created holds its data from construction, which the model does not count as a
            // change: without this the resource would skip the insert of a new rule as unmodified.
            $rule->setHasDataChanges(true);
        }
        $this->write($rule, $patterns, $id === null);
        $this->policyChange->announce();

        $savedId = $rule->getId();
        $saved = $savedId === null ? null : $this->findOne($savedId);
        if ($saved === null) {
            throw new CouldNotSaveException(__('The blocking rule could not be saved.'));
        }

        return $saved;
    }

    /**
     * @inheritDoc
     */
    public function getById(int $id): BlockingRuleInterface
    {
        return $this->findOne($id)
            ?? throw new NoSuchEntityException(__('The blocking rule %1 does not exist.', $id));
    }

    /**
     * @inheritDoc
     */
    public function getList(): array
    {
        $collection = $this->collectionFactory->create();
        $collection->setOrder(BlockingRule::ID, 'ASC');

        return $this->withPatterns($this->rulesOf($collection->getItems()));
    }

    /**
     * @inheritDoc
     */
    public function deleteById(int $id): void
    {
        $rule = $this->getById($id);
        if (!$rule instanceof AbstractModel) {
            throw new CouldNotDeleteException(__('The blocking rule %1 could not be deleted.', $id));
        }

        try {
            $this->resource->delete($rule);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('The blocking rule %1 could not be deleted.', $id), $e);
        }
        $this->policyChange->announce();
    }

    /**
     * Write the rule's row and its patterns in one transaction
     *
     * @param AbstractModel&BlockingRuleInterface $rule
     * @param list<string> $patterns normalised
     * @param bool $isNew
     * @return void
     * @throws BlockingRuleException another rule took one of the patterns meanwhile
     * @throws CouldNotSaveException
     */
    private function write(AbstractModel&BlockingRuleInterface $rule, array $patterns, bool $isNew): void
    {
        $connection = $this->resource->getConnection()
            ?: throw new CouldNotSaveException(__('The blocking rule could not be saved.'));
        $connection->beginTransaction();
        try {
            $this->resource->save($rule);
            $savedId = $rule->getId()
                ?? throw new CouldNotSaveException(__('The blocking rule could not be saved.'));
            $this->patternRows->replace($savedId, $rule->getTarget(), $patterns);
            $connection->commit();
        } catch (AlreadyExistsException) {
            $this->undo($connection, $rule, $isNew);
            throw new BlockingRuleException(BlockingRuleReason::PatternTaken);
        } catch (\Exception $e) {
            $this->undo($connection, $rule, $isNew);
            throw new CouldNotSaveException(__('The blocking rule could not be saved.'), $e);
        }
    }

    /**
     * Roll the transaction back and forget the id a new rule was given inside it
     *
     * @param AdapterInterface $connection
     * @param AbstractModel&BlockingRuleInterface $rule
     * @param bool $isNew
     * @return void
     */
    private function undo(AdapterInterface $connection, AbstractModel&BlockingRuleInterface $rule, bool $isNew): void
    {
        $connection->rollBack();
        if ($isNew) {
            $rule->unsetData(BlockingRule::ID);
        }
    }

    /**
     * Whether a category has the code, active or not
     *
     * @param string $code
     * @return bool
     */
    private function categoryExists(string $code): bool
    {
        try {
            $this->categories->getByCode($code);

            return true;
        } catch (NoSuchEntityException) {
            return false;
        }
    }

    /**
     * The rule with this id
     *
     * @param int $id
     * @return BlockingRuleInterface|null
     */
    private function findOne(int $id): ?BlockingRuleInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter(BlockingRule::ID, (string) $id);
        $collection->setPageSize(1);

        return $this->withPatterns($this->rulesOf($collection->getItems()))[0] ?? null;
    }

    /**
     * The rules, each given its stored patterns, read in one query
     *
     * @param list<BlockingRuleInterface> $rules
     * @return list<BlockingRuleInterface>
     */
    private function withPatterns(array $rules): array
    {
        $ids = [];
        foreach ($rules as $rule) {
            $id = $rule->getId();
            if ($id !== null) {
                $ids[] = $id;
            }
        }
        $patterns = $this->patternRows->forRules($ids);
        foreach ($rules as $rule) {
            $rule->setPatterns($patterns[(int) $rule->getId()] ?? []);
            if ($rule instanceof AbstractModel) {
                // The patterns are what was stored, not a change.
                $rule->setHasDataChanges(false);
            }
        }

        return $rules;
    }

    /**
     * The blocking rules among the items, in their order
     *
     * @param array<array-key,mixed> $items
     * @return list<BlockingRuleInterface>
     */
    private function rulesOf(array $items): array
    {
        $rules = [];
        foreach ($items as $item) {
            if ($item instanceof BlockingRuleInterface) {
                $rules[] = $item;
            }
        }

        return $rules;
    }
}
