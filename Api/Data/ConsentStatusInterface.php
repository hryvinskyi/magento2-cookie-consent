<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Whether the banner is live, whether setup is done, which revision is in force, and the facts the status card shows
 *
 * Times are unix seconds. A time is null when it is not known: the banner was switched on, or setup finished, by a
 * value written past the configuration's save (a deployment file, a direct database write), or before the moment
 * was first kept.
 *
 * @api
 */
interface ConsentStatusInterface
{
    /**
     * Whether visitors are asked
     *
     * The banner is on for the store view, or, for every store view, on for at least one store view.
     *
     * @return bool
     */
    public function isLive(): bool;

    /**
     * On how many store views visitors are asked
     *
     * One or none for a store view, or the count among every storefront store view.
     *
     * @return int
     */
    public function getLiveStoreViews(): int;

    /**
     * When the banner last went on for the store view
     *
     * For every store view, the earliest among the store views where it is on now; null while it is off or the moment
     * is unknown.
     *
     * @return int|null
     */
    public function getSwitchedOnAt(): ?int;

    /**
     * Whether setup is finished, or the banner was ever switched on
     *
     * @return bool
     */
    public function isSetUp(): bool;

    /**
     * When setup was first finished; null when it never was or the moment is unknown
     *
     * @return int|null
     */
    public function getSetupFinishedAt(): ?int;

    /**
     * The policy revision every consent is checked against
     *
     * @return int
     */
    public function getRevision(): int;

    /**
     * When the current revision was raised; null when its history holds no date for it
     *
     * @return int|null
     */
    public function getRevisionSince(): ?int;

    /**
     * The status card's facts, in the order their contributors are sorted in
     *
     * @return list<StatusFactInterface>
     */
    public function getFacts(): array;
}
