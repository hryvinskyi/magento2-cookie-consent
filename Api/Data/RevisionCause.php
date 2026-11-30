<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Why the policy revision was raised, as the revision history stores it
 *
 * A cause and not a sentence: whoever shows the history words and translates it. The values are stored, so they
 * never change.
 *
 * @api
 */
enum RevisionCause: string
{
    /** The first revision, written when the module is installed */
    case Installed = 'installed';

    /** A person asked every visitor again */
    case Manual = 'manual';

    /** An active category was created */
    case CategoryAdded = 'category_added';

    /** An active category was deleted */
    case CategoryRemoved = 'category_removed';

    /** An inactive category became active */
    case CategoryActivated = 'category_activated';

    /** An active category became inactive */
    case CategoryDeactivated = 'category_deactivated';

    /**
     * One save changed the set of active categories in more than one place; the detail is the codes that entered or
     * left the set, sorted and joined by commas
     */
    case CategoriesChanged = 'categories_changed';

    /**
     * Whether a raise may name this cause; the first revision is written by the installation alone
     *
     * @return bool
     */
    public function canBeRaised(): bool
    {
        return $this !== self::Installed;
    }
}
