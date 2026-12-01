<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerEditingInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProviderInterface;

/**
 * The declaration editor's changes to the trackers, each one write of the repository
 *
 * The repository's rules decide what may be stored; this class adds only what the editor promises: a tracker added
 * here is of source "hand" and its texts go to the scope being edited; a stored tracker keeps its storage kind and,
 * when the platform cannot work without it, its provider too; a default text typed exactly as the tracker's source
 * phrase stays the phrase, so the storefronts keep translating it; and a provider typed as the name the store goes
 * by in the scope being edited is the store itself, so the declaration follows the store's name. The editor shows a
 * tracker the store sets under that name, so a person who leaves the field as shown keeps the store as provider.
 */
class TrackerEditing implements TrackerEditingInterface
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param TrackerRepositoryInterface $trackerRepository
     * @param TrackerFactoryInterface $trackerFactory
     * @param StoreProviderInterface $storeProvider
     */
    public function __construct(
        private readonly TrackerRepositoryInterface $trackerRepository,
        private readonly TrackerFactoryInterface $trackerFactory,
        private readonly StoreProviderInterface $storeProvider
    ) {
    }

    /**
     * @inheritDoc
     */
    public function add(TrackerDraftInterface $draft, int $storeId): TrackerInterface
    {
        $isDefault = $storeId === self::DEFAULT_STORE_ID;
        $tracker = $this->trackerFactory->manual(
            trim($draft->getPattern()),
            $draft->getStorageKind(),
            trim($draft->getCategoryCode()),
            $this->storeProvider->stored(trim($draft->getProvider()), $storeId),
            trim($draft->getProviderUrl()),
            $isDefault ? trim($draft->getPurpose()) : '',
            $isDefault ? trim($draft->getRetention()) : ''
        );
        if (!$isDefault) {
            $tracker->setText($storeId, trim($draft->getPurpose()), trim($draft->getRetention()));
        }

        return $this->trackerRepository->save($tracker);
    }

    /**
     * @inheritDoc
     */
    public function update(int $id, TrackerDraftInterface $draft, int $storeId): TrackerInterface
    {
        $tracker = $this->trackerRepository->getById($id);
        if ($tracker->getStorageKind() !== $draft->getStorageKind()) {
            throw new TrackerRuleException(TrackerRuleReason::KindChanged);
        }
        $provider = $this->storeProvider->stored(trim($draft->getProvider()), $storeId);
        $providerUrl = trim($draft->getProviderUrl());
        $providerMoved = $provider !== $tracker->getProvider() || $providerUrl !== $tracker->getProviderUrl();
        if ($tracker->isRequired() && $providerMoved) {
            throw new TrackerRuleException(TrackerRuleReason::RequiredLocked);
        }
        $tracker->setPattern(trim($draft->getPattern()))
            ->setCategoryCode(trim($draft->getCategoryCode()))
            ->setProvider($provider, $providerUrl);

        $purpose = trim($draft->getPurpose());
        $retention = trim($draft->getRetention());
        if ($storeId === self::DEFAULT_STORE_ID) {
            $purpose = $purpose === $tracker->getPurposePhrase() ? '' : $purpose;
            $retention = $retention === $tracker->getRetentionPhrase() ? '' : $retention;
        }
        $tracker->setText($storeId, $purpose, $retention);

        return $this->trackerRepository->save($tracker);
    }

    /**
     * @inheritDoc
     */
    public function remove(int $id): void
    {
        $this->trackerRepository->deleteById($id);
    }
}
