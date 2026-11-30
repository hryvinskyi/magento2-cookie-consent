<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;
use Hryvinskyi\CookieConsent\Api\DeclarationChangesInterface;
use Hryvinskyi\CookieConsent\Api\TrackerEditorListInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNamesInterface;
use Hryvinskyi\CookieConsent\Model\Text\OwnTexts;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;

/**
 * Lists every tracker for the declaration editor in a fixed number of queries
 *
 * One query reads the trackers with their texts, two read the changes since the revision, and the phrases whose
 * translation decides a store view's own text are translated in one call; nothing is read per row.
 *
 * The shop's own consent cookie is the cookie declared under the configured consent cookie name, from the module's
 * catalogue and required; how long it is kept is the consent lifetime setting, not a text.
 */
class TrackerEditorList implements TrackerEditorListInterface
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param TrackerEditorRowsInterface $rows
     * @param DeclarationChangesInterface $changes
     * @param OwnTexts $ownTexts
     * @param ConsentCookieNamesInterface $cookieNames
     * @param TrackerEditorRowFactoryInterface $rowFactory
     * @param TrackerTextFactoryInterface $textFactory
     * @param \DateTimeImmutableFactory $dates
     */
    public function __construct(
        private readonly TrackerEditorRowsInterface $rows,
        private readonly DeclarationChangesInterface $changes,
        private readonly OwnTexts $ownTexts,
        private readonly ConsentCookieNamesInterface $cookieNames,
        private readonly TrackerEditorRowFactoryInterface $rowFactory,
        private readonly TrackerTextFactoryInterface $textFactory,
        private readonly \DateTimeImmutableFactory $dates
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws StoreEnvironmentException the store view's storefront could not be entered to translate a phrase
     * @throws \UnexpectedValueException a stored tracker holds no storage kind
     */
    public function forStore(int $storeId): array
    {
        $rows = $this->rows->forStore($storeId);
        $changes = $this->changes->sinceCurrentRevision();
        $consentCookie = $this->cookieNames->configured();
        $own = $this->ownTexts->of($storeId, array_map(
            static fn (array $row): array => [
                'store' => $row['store_purpose'],
                'default' => $row['default_purpose'],
                'phrase' => $row['purpose_phrase'],
            ],
            $rows
        ));

        $list = [];
        foreach ($rows as $index => $row) {
            $kind = StorageKind::tryFrom($row['storage_kind'])
                ?? throw new \UnexpectedValueException(
                    'The tracker "' . $row['pattern'] . '" holds no valid storage kind.'
                );
            $list[] = $this->rowFactory->create(
                $row['tracker_id'],
                $row['pattern'],
                $kind,
                $row['category_code'],
                $row['provider'],
                $row['provider_url'],
                $row['is_required'],
                $row['origin'],
                $row['confidence'],
                $row['is_reviewed'],
                $row['source'],
                $this->dates->create(['datetime' => '@' . $row['created_at']]),
                $row['purpose_phrase'],
                $row['retention_phrase'],
                $own[$index],
                $kind === StorageKind::Cookie
                    && $row['pattern'] === $consentCookie
                    && $row['is_required']
                    && $row['origin'] === TrackerInterface::ORIGIN_CATALOG,
                $this->text(
                    $row['has_default_text'],
                    self::DEFAULT_STORE_ID,
                    $row['default_purpose'],
                    $row['default_retention']
                ),
                $this->text($row['has_store_text'], $storeId, $row['store_purpose'], $row['store_retention']),
                $changes->changeOf($row['tracker_id'])
            );
        }

        return $list;
    }

    /**
     * A stored text as a value; null when none is stored
     *
     * @param bool $stored
     * @param int $storeId
     * @param string $purpose
     * @param string $retention
     * @return TrackerTextInterface|null
     */
    private function text(bool $stored, int $storeId, string $purpose, string $retention): ?TrackerTextInterface
    {
        return $stored ? $this->textFactory->create($storeId, $purpose, $retention) : null;
    }
}
