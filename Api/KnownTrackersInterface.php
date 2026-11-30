<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * The known trackers a store has not declared yet, and declaring the ones a person chose
 *
 * Runs outside a storefront or web API request only — an admin action, a console command: every tracker it saves
 * announces a policy change, which cleans every cached storefront page once the change is flushed.
 *
 * @api
 */
interface KnownTrackersInterface
{
    /**
     * Every entry of every catalogue for which no tracker of the same storage kind and pattern exists
     *
     * In the order of the catalogue pool, and within a catalogue in its own order. A catalogue that fails is left
     * out and logged; the others still answer.
     *
     * @return list<KnownTrackerInterface>
     */
    public function undeclared(): array;

    /**
     * Declare each entry as a tracker a person chose: origin "catalog", reviewed, with its required flag and phrases
     *
     * Each entry is saved on its own through the tracker repository, so every tracker rule applies. An entry the
     * rules refuse — its category was removed, its pattern was declared meanwhile — is skipped with the rule's
     * reason, and the others are still declared. A storage failure is not a rule's refusal: it stops the call, and
     * the entries declared before it stay declared.
     *
     * @param list<KnownTrackerInterface> $entries
     * @return KnownTrackersResultInterface
     * @throws CouldNotSaveException
     * @see TrackerRuleReason
     */
    public function declare(array $entries): KnownTrackersResultInterface;
}
