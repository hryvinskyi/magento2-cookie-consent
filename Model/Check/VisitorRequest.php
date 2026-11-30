<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;

/**
 * The request of an ordinary visitor: it neither asks for test mode nor carries the test marker
 *
 * The check's fingerprint builds the settings document through it, so the document is the one a visitor gets
 * whatever the admin's own browser carries.
 */
class VisitorRequest implements TestModeRequestInterface
{
    /**
     * @inheritDoc
     */
    public function asksToEnter(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function asksToLeave(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function carriesMarker(): bool
    {
        return false;
    }
}
