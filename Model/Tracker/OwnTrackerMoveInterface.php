<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * Moves the declared tracker of the module's own consent cookie to the cookie's new name
 *
 * Only for the cookie name setting: no merchant-facing change may move a required tracker.
 */
interface OwnTrackerMoveInterface
{
    /**
     * Move the module's own consent cookie tracker declared under one name to another
     *
     * Nothing happens when the names are the same, or when no cookie tracker is declared under the old name.
     *
     * @param string $from the consent cookie's name before the change
     * @param string $to the consent cookie's name after the change
     * @return bool whether a tracker was moved
     * @throws TrackerRuleException the tracker under the old name is not the module's own consent cookie
     *     (TrackerRuleReason::RequiredLocked), or any other tracker rule refuses the move — a tracker of the new
     *     name already declared is TrackerRuleReason::PatternTaken
     * @throws CouldNotSaveException
     */
    public function moveTo(string $from, string $to): bool;
}
