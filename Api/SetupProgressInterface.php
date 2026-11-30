<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Whether the consent setup has been finished
 *
 * Setup is finished by the first complete save of the setup wizard, whatever it decided about the banner: a save
 * that leaves the banner off finishes setup as much as one that switches it on. An installation whose banner was
 * switched on by any other way counts as set up as well.
 *
 * @api
 */
interface SetupProgressInterface
{
    /**
     * Mark setup finished now; once it is, the first moment is kept and a later call changes nothing
     *
     * @return void
     */
    public function markSetupFinished(): void;

    /**
     * When setup was first finished, in unix seconds; null when it never was
     *
     * @return int|null
     */
    public function getSetupFinishedAt(): ?int;

    /**
     * Whether setup was finished, or the banner was ever switched on
     *
     * @return bool
     */
    public function isSetUp(): bool;
}
