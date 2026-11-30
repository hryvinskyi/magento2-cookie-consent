<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationChangesInterface as ChangesInterface;

/**
 * What changed in the declared trackers since the policy revision was last raised
 *
 * The tracker repository journals every committed save that changes what a visitor reads, and every delete, under
 * the revision current at the time. The changes of one tracker are netted: added then edited is added, added then
 * removed is nothing, edited then removed is removed. Marking a tracker reviewed is not a change.
 *
 * @api
 */
interface DeclarationChangesInterface
{
    /**
     * The net changes made under the current revision
     *
     * @return ChangesInterface
     */
    public function sinceCurrentRevision(): ChangesInterface;
}
