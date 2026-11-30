<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;

/**
 * Whether a save changes something a visitor reads of a tracker
 *
 * A visitor reads the pattern, the category, the provider and its link, the source phrases and every store view's
 * text. A text added, changed or removed in any one store view is a change. Whether a person reviewed the tracker
 * is not: marking it reviewed changes nothing a visitor reads. The storage kind, the origin and the required flag
 * never change once stored.
 */
class VisibleChange
{
    /**
     * Whether the tracker as it will be stored differs from the stored one in anything a visitor reads
     *
     * @param TrackerInterface $stored
     * @param TrackerInterface $saved
     * @return bool
     */
    public function isEdit(TrackerInterface $stored, TrackerInterface $saved): bool
    {
        return $this->fields($stored) !== $this->fields($saved) || $this->texts($stored) !== $this->texts($saved);
    }

    /**
     * The tracker's own fields a visitor reads
     *
     * @param TrackerInterface $tracker
     * @return list<string>
     */
    private function fields(TrackerInterface $tracker): array
    {
        return [
            $tracker->getPattern(),
            $tracker->getCategoryCode(),
            $tracker->getProvider(),
            $tracker->getProviderUrl(),
            $tracker->getPurposePhrase(),
            $tracker->getRetentionPhrase(),
        ];
    }

    /**
     * Each store's text as its purpose and retention, by store id
     *
     * @param TrackerInterface $tracker
     * @return array<int, array{0: string, 1: string}>
     */
    private function texts(TrackerInterface $tracker): array
    {
        $texts = [];
        foreach ($tracker->getTexts() as $text) {
            $texts[$text->getStoreId()] = [$text->getPurpose(), $text->getRetention()];
        }
        ksort($texts);

        return $texts;
    }
}
