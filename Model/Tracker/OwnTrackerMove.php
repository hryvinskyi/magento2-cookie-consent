<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSourcesInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnTrackers;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Moves the module's own consent cookie tracker through the tracker rules, the pattern lock alone set aside
 *
 * The tracker under the old name must be the one the module's own catalogue declared: a cookie, from the catalogue,
 * required, with the store as its provider, and no cookie another catalogue declares: the platform's catalogue, and
 * any other, may give the store as provider too. Any other tracker is refused as locked, so the move can never reach
 * a tracker a merchant or another catalogue declared. The new pattern goes through every other rule — the grammar,
 * uniqueness per storage kind, the essential category, the fixed kind, origin and required flag — and is written in
 * one transaction; a tracker of the new name declared between the check and the write is refused as taken. The
 * move is journaled as an edit inside that transaction, and a committed move announces a policy change for every
 * store, as any tracker save does.
 */
class OwnTrackerMove implements OwnTrackerMoveInterface
{
    /**
     * @param TrackerRepositoryInterface $trackers
     * @param TrackerResource $resource
     * @param TrackerRules $rules
     * @param CategoryRepositoryInterface $categories
     * @param StoreManagerInterface $storeManager
     * @param PolicyChangeInterface $policyChange
     * @param ChangeJournal $journal
     * @param KnownTrackerSourcesInterface $catalogues every catalogue of known trackers, read as one list
     * @param KnownTrackerSourceInterface $ownCatalogue this module's catalogue of its own trackers
     */
    public function __construct(
        private readonly TrackerRepositoryInterface $trackers,
        private readonly TrackerResource $resource,
        private readonly TrackerRules $rules,
        private readonly CategoryRepositoryInterface $categories,
        private readonly StoreManagerInterface $storeManager,
        private readonly PolicyChangeInterface $policyChange,
        private readonly ChangeJournal $journal,
        private readonly KnownTrackerSourcesInterface $catalogues,
        private readonly KnownTrackerSourceInterface $ownCatalogue
    ) {
    }

    /**
     * @inheritDoc
     */
    public function moveTo(string $from, string $to): bool
    {
        if ($from === $to) {
            return false;
        }
        $stored = $this->trackers->find(StorageKind::Cookie, $from);
        $id = $stored?->getId();
        if ($stored === null || $id === null) {
            return false;
        }
        if (!$this->isOwn($stored)) {
            throw new TrackerRuleException(TrackerRuleReason::RequiredLocked);
        }

        $tracker = $this->trackers->getById($id);
        if (!$tracker instanceof AbstractModel) {
            throw new CouldNotSaveException(
                __('The tracker "%1" could not be saved: it was not created by the tracker factory.', $from)
            );
        }
        $tracker->setPattern($to);
        $this->rules->assertMovable(
            $tracker,
            $stored,
            $this->resource->isPatternTaken(StorageKind::Cookie, $to, $id),
            $this->categories->getList(),
            $this->storeIds()
        );

        $this->resource->beginTransaction();
        try {
            $this->resource->save($tracker);
            $this->journal->recordSave($stored, $tracker);
            $this->resource->commit();
        } catch (AlreadyExistsException $e) {
            $this->resource->rollBack();
            throw new TrackerRuleException(TrackerRuleReason::PatternTaken, null, $e);
        } catch (\Exception $e) {
            $this->resource->rollBack();
            throw new CouldNotSaveException(__('The tracker "%1" could not be saved.', $to), $e);
        }
        $this->policyChange->announce();

        return true;
    }

    /**
     * Whether the tracker is the module's own consent cookie, as its catalogue declares it
     *
     * @param TrackerInterface $tracker
     * @return bool
     */
    private function isOwn(TrackerInterface $tracker): bool
    {
        return $tracker->getStorageKind() === StorageKind::Cookie
            && $tracker->getOrigin() === TrackerInterface::ORIGIN_CATALOG
            && $tracker->isRequired()
            && $tracker->getProvider() === OwnTrackers::PROVIDER
            && !$this->isAnotherCataloguesTracker($tracker);
    }

    /**
     * Whether a catalogue declares the tracker and this module's own catalogue does not
     *
     * @param TrackerInterface $tracker
     * @return bool
     */
    private function isAnotherCataloguesTracker(TrackerInterface $tracker): bool
    {
        return $this->declares($this->catalogues->entries(), $tracker)
            && !$this->declares($this->ownCatalogue->trackers(), $tracker);
    }

    /**
     * Whether one of the entries is of the tracker's storage kind and pattern
     *
     * @param list<KnownTrackerInterface> $entries
     * @param TrackerInterface $tracker
     * @return bool
     */
    private function declares(array $entries, TrackerInterface $tracker): bool
    {
        foreach ($entries as $entry) {
            if ($entry->getStorageKind() === $tracker->getStorageKind()
                && $entry->getPattern() === $tracker->getPattern()
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * The ids of every store, the admin store's included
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
