<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker\CollectionFactory;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The trackers in the tracker table, with their texts from the text table
 *
 * Nothing is kept in memory: every read goes to the tables, two queries for a tracker and its texts.
 *
 * Before a write the rules are asked, with the stored row read again, whether another tracker of the kind has the
 * pattern, every category and the stores that exist; the repository itself only persists, translates storage
 * failures and announces. Two saves of one new pattern can pass that check together; the unique key then refuses
 * the second, which is reported as the pattern being taken, not as a storage failure.
 *
 * Every committed save or delete announces a policy change for every store: the declaration is part of what a
 * store shows. The announcement only records; the caches are cleaned once, when the change is flushed. No write
 * raises the policy revision: a tracker does not change what a visitor is asked to choose between.
 *
 * Every write is journaled inside its own transaction, after the row and before the commit: an insert as added, a
 * delete as removed, an update as edited when it changes something a visitor reads. A failed journal write fails
 * the tracker write, and a rolled-back write leaves no journal row.
 */
class TrackerRepository implements TrackerRepositoryInterface
{
    /**
     * @param TrackerResource $resource
     * @param CollectionFactory $collectionFactory
     * @param TrackerRules $rules
     * @param CategoryRepositoryInterface $categories
     * @param StoreManagerInterface $storeManager
     * @param PolicyChangeInterface $policyChange
     * @param ChangeJournal $journal
     */
    public function __construct(
        private readonly TrackerResource $resource,
        private readonly CollectionFactory $collectionFactory,
        private readonly TrackerRules $rules,
        private readonly CategoryRepositoryInterface $categories,
        private readonly StoreManagerInterface $storeManager,
        private readonly PolicyChangeInterface $policyChange,
        private readonly ChangeJournal $journal
    ) {
    }

    /**
     * @inheritDoc
     */
    public function save(TrackerInterface $tracker): TrackerInterface
    {
        $pattern = $tracker->getPattern();
        if (!$tracker instanceof AbstractModel) {
            throw new CouldNotSaveException(
                __('The tracker "%1" could not be saved: it was not created by the tracker factory.', $pattern)
            );
        }

        $id = $tracker->getId();
        $stored = $id === null ? null : $this->findOne(Tracker::ID, (string) $id);
        if ($id !== null && $stored === null) {
            throw new CouldNotSaveException(
                __('The tracker "%1" could not be saved: it no longer exists.', $pattern)
            );
        }

        $this->rules->assertSavable(
            $tracker,
            $stored,
            $this->resource->isPatternTaken($tracker->getStorageKind(), $pattern, $id),
            $this->categories->getList(),
            $this->storeIds()
        );

        $this->resource->beginTransaction();
        try {
            $this->resource->save($tracker);
            $this->journal->recordSave($stored, $tracker);
            $this->resource->commit();
        } catch (AlreadyExistsException $e) {
            $this->undoSave($tracker, $id);
            throw new TrackerRuleException(TrackerRuleReason::PatternTaken, null, $e);
        } catch (\Exception $e) {
            $this->undoSave($tracker, $id);
            throw new CouldNotSaveException(__('The tracker "%1" could not be saved.', $pattern), $e);
        }
        $this->policyChange->announce();

        $saved = $tracker->getId() === null ? null : $this->findOne(Tracker::ID, (string) $tracker->getId());

        return $saved ?? throw new CouldNotSaveException(__('The tracker "%1" could not be saved.', $pattern));
    }

    /**
     * @inheritDoc
     */
    public function getById(int $id): TrackerInterface
    {
        return $this->findOne(Tracker::ID, (string) $id)
            ?? throw new NoSuchEntityException(__('The tracker with ID "%1" does not exist.', $id));
    }

    /**
     * @inheritDoc
     */
    public function find(StorageKind $kind, string $pattern): ?TrackerInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter(Tracker::STORAGE_KIND, $kind->value);
        $collection->addFieldToFilter(Tracker::PATTERN, $pattern);
        $collection->setPageSize(1);

        return $this->withTexts($collection->getItems())[0] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function deleteById(int $id): void
    {
        $tracker = $this->getById($id);
        $this->rules->assertDeletable($tracker);
        if (!$tracker instanceof AbstractModel) {
            throw new CouldNotDeleteException(
                __('The tracker "%1" could not be deleted.', $tracker->getPattern())
            );
        }

        $this->resource->beginTransaction();
        try {
            $this->resource->delete($tracker);
            $this->journal->recordRemoval($tracker);
            $this->resource->commit();
        } catch (\Exception $e) {
            $this->resource->rollBack();
            throw new CouldNotDeleteException(
                __('The tracker "%1" could not be deleted.', $tracker->getPattern()),
                $e
            );
        }
        $this->policyChange->announce();
    }

    /**
     * Roll the save back, and leave the tracker as unsaved as it was before
     *
     * A new tracker loses the id the rolled-back insert gave it, so saving it again inserts it again.
     *
     * @param AbstractModel $tracker
     * @param int|null $id the tracker's id before the save; null for a new one
     * @return void
     */
    private function undoSave(AbstractModel $tracker, ?int $id): void
    {
        $this->resource->rollBack();
        if ($id === null) {
            $tracker->setId(null);
        }
        $tracker->setHasDataChanges(true);
    }

    /**
     * The one tracker whose column has this value, with its texts
     *
     * @param string $field
     * @param string $value
     * @return TrackerInterface|null
     */
    private function findOne(string $field, string $value): ?TrackerInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter($field, $value);
        $collection->setPageSize(1);

        return $this->withTexts($collection->getItems())[0] ?? null;
    }

    /**
     * The trackers among the items, each with its texts, read in one query
     *
     * @param array<array-key,DataObject> $items
     * @return list<TrackerInterface>
     */
    private function withTexts(array $items): array
    {
        $trackers = [];
        foreach ($items as $item) {
            $id = $item instanceof TrackerInterface ? $item->getId() : null;
            if ($item instanceof TrackerInterface && $id !== null) {
                $trackers[$id] = $item;
            }
        }

        foreach ($this->resource->loadTexts(array_keys($trackers)) as $text) {
            ($trackers[$text['tracker_id']] ?? null)?->setText(
                $text['store_id'],
                $text['purpose'],
                $text['retention']
            );
        }
        foreach ($trackers as $tracker) {
            if ($tracker instanceof AbstractModel) {
                $tracker->setHasDataChanges(false);
            }
        }

        return array_values($trackers);
    }

    /**
     * The ids of every store, the admin store's 0 included
     *
     * @return list<int>
     */
    private function storeIds(): array
    {
        $ids = [];
        foreach ($this->storeManager->getStores(true) as $store) {
            $ids[] = (int) $store->getId();
        }

        return $ids;
    }
}
